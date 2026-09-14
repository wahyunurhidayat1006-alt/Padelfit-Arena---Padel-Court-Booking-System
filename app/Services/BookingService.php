<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingAdditionalService;
use App\Models\BookingStatusLog;
use App\Models\Court;
use App\Models\Customer;
use App\Models\AdditionalService;
use App\Models\Promo;
use App\Models\PromoUsage;
use App\Models\Payment;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class BookingService
{
    /**
     * Check if requested slot overlaps with any active bookings on the same court and date.
     * Overlap condition:
     * existing.jam_mulai < requested.jam_selesai AND existing.jam_selesai > requested.jam_mulai
     */
    public static function checkCollision(int $courtId, string $date, string $jamMulai, string $jamSelesai, ?int $excludeBookingId = null): bool
    {
        $jamMulaiFormatted = Carbon::parse($jamMulai)->format('H:i:s');
        $jamSelesaiFormatted = Carbon::parse($jamSelesai)->format('H:i:s');

        $query = Booking::where('court_id', $courtId)
            ->whereDate('tanggal_main', Carbon::parse($date)->format('Y-m-d'))
            ->whereIn('status_booking', [
                'Menunggu Pembayaran',
                'Menunggu Verifikasi',
                'Dikonfirmasi',
                'Check-in',
                'Playing',
                'Selesai'
            ])
            ->where(function ($q) use ($jamMulaiFormatted, $jamSelesaiFormatted) {
                $q->where('jam_mulai', '<', $jamSelesaiFormatted)
                  ->where('jam_selesai', '>', $jamMulaiFormatted);
            });

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return $query->exists();
    }

    /**
     * Calculate court price breakdown across requested duration
     */
    public static function calculateCourtPrice(Court $court, string $date, string $jamMulai, int $durasi): array
    {
        $items = [];
        $totalBiaya = 0.0;
        $startCarbon = Carbon::parse($jamMulai);

        for ($i = 0; $i < $durasi; $i++) {
            $slotStart = $startCarbon->copy()->addHours($i);
            $timeString = $slotStart->format('H:i:s');
            $rate = $court->getHourlyRate($timeString);
            
            $items[] = [
                'court_id' => $court->id,
                'jam_slot' => $timeString,
                'tarif_jam_snapshot' => $rate,
                'subtotal' => $rate,
            ];
            $totalBiaya += $rate;
        }

        return [
            'items' => $items,
            'total_biaya_lapangan' => $totalBiaya,
        ];
    }

    /**
     * Calculate additional services breakdown
     */
    public static function calculateServices(array $selectedServices): array
    {
        $items = [];
        $totalBiaya = 0.0;

        foreach ($selectedServices as $serviceId => $qty) {
            $qty = (int)$qty;
            if ($qty <= 0) continue;

            $service = AdditionalService::where('id', $serviceId)->where('status', 'aktif')->first();
            if ($service) {
                $subtotal = $service->harga * $qty;
                $items[] = [
                    'additional_service_id' => $service->id,
                    'harga_snapshot' => $service->harga,
                    'qty' => $qty,
                    'subtotal' => $subtotal,
                ];
                $totalBiaya += $subtotal;
            }
        }

        return [
            'items' => $items,
            'total_biaya_layanan' => $totalBiaya,
        ];
    }

    /**
     * Validate & apply promo code
     */
    public static function applyPromo(?string $promoCode, float $subtotal, ?int $customerId = null): array
    {
        if (empty($promoCode)) {
            return ['promo' => null, 'discount_amount' => 0.0, 'message' => null];
        }

        $promo = Promo::where('code', strtoupper(trim($promoCode)))->first();
        if (!$promo) {
            return ['promo' => null, 'discount_amount' => 0.0, 'message' => 'Kode promo tidak ditemukan.'];
        }

        $check = $promo->isValid($subtotal, $customerId);
        if (!$check['valid']) {
            return ['promo' => null, 'discount_amount' => 0.0, 'message' => $check['message']];
        }

        $discount = $promo->calculateDiscount($subtotal);
        return [
            'promo' => $promo,
            'discount_amount' => $discount,
            'message' => 'Promo berhasil digunakan! Hemat Rp ' . number_format($discount, 0, ',', '.')
        ];
    }

    /**
     * Generate unique booking code: PFA-YYYYMMDD-XXXX
     */
    public static function generateBookingNumber(): string
    {
        $prefix = 'PFA-' . date('Ymd') . '-';
        $latest = Booking::where('nomor_booking', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latest) {
            $lastNum = (int)substr($latest->nomor_booking, -4);
            $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $nextNum;
    }

    /**
     * Complete Booking Creation Workflow in DB::transaction()
     */
    public static function createBooking(Customer $customer, array $data): array
    {
        return DB::transaction(function () use ($customer, $data) {
            $courtId = (int)$data['court_id'];
            $court = Court::lockForUpdate()->findOrFail($courtId);

            if (!$court->isAvailable()) {
                throw new Exception("Lapangan {$court->nama_lapangan} sedang tidak aktif atau dalam masa pemeliharaan.");
            }

            $date = Carbon::parse($data['tanggal_main'])->format('Y-m-d');
            $jamMulai = Carbon::parse($data['jam_mulai'])->format('H:i:s');
            $durasi = (int)$data['durasi'];

            if ($durasi < 1 || $durasi > 6) {
                throw new Exception("Durasi bermain minimal 1 jam dan maksimal 6 jam.");
            }

            $jamSelesaiCarbon = Carbon::parse($jamMulai)->addHours($durasi);
            $jamSelesai = $jamSelesaiCarbon->format('H:i:s');

            // Operating Hours Validation: 07:00 to 21:00 WIB
            $openTime = Carbon::parse('07:00:00');
            $closeTime = Carbon::parse('21:00:00');
            $requestedStart = Carbon::parse($jamMulai);
            $requestedEnd = $jamSelesaiCarbon;

            if ($requestedStart->lt($openTime) || $requestedEnd->gt($closeTime)) {
                throw new Exception("Reservasi hanya dapat dilakukan pada jam operasional: 07:00 — 21:00 WIB.");
            }

            // Anti-Double Booking Collision Check
            if (self::checkCollision($courtId, $date, $jamMulai, $jamSelesai)) {
                throw new Exception("Slot yang Anda pilih baru saja dipesan oleh customer lain. Silakan pilih waktu lain.");
            }

            // Calculate Court Price
            $courtCalculation = self::calculateCourtPrice($court, $date, $jamMulai, $durasi);
            $totalBiayaLapangan = $courtCalculation['total_biaya_lapangan'];

            // Calculate Services
            $servicesData = $data['services'] ?? [];
            $servicesCalculation = self::calculateServices($servicesData);
            $totalBiayaLayanan = $servicesCalculation['total_biaya_layanan'];

            $subtotal = $totalBiayaLapangan + $totalBiayaLayanan;

            // Apply Promo
            $promoCode = $data['promo_code'] ?? null;
            $promoResult = self::applyPromo($promoCode, $subtotal, $customer->id);
            $promo = $promoResult['promo'];
            $discountAmount = $promoResult['discount_amount'];

            $grandTotal = max(0, $subtotal - $discountAmount);
            $dpAmount = round($grandTotal * 0.5);

            // Generate Booking Code & QR Token
            $nomorBooking = self::generateBookingNumber();
            $qrToken = 'PFAQR-' . strtoupper(bin2hex(random_bytes(6)));

            // Create Booking
            $booking = Booking::create([
                'nomor_booking' => $nomorBooking,
                'customer_id' => $customer->id,
                'court_id' => $court->id,
                'tanggal_main' => $date,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'durasi' => $durasi,
                'promo_id' => $promo?->id,
                'is_package_applied' => false,
                'total_biaya_lapangan' => $totalBiayaLapangan,
                'total_biaya_layanan' => $totalBiayaLayanan,
                'discount_amount' => $discountAmount,
                'total_fnb' => 0,
                'grand_total' => $grandTotal,
                'status_booking' => 'Menunggu Pembayaran',
                'qr_code_token' => $qrToken,
            ]);

            // Save Booking Items
            foreach ($courtCalculation['items'] as $item) {
                BookingItem::create([
                    'booking_id' => $booking->id,
                    'court_id' => $item['court_id'],
                    'jam_slot' => $item['jam_slot'],
                    'tarif_jam_snapshot' => $item['tarif_jam_snapshot'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            // Save Additional Services
            foreach ($servicesCalculation['items'] as $svcItem) {
                BookingAdditionalService::create([
                    'booking_id' => $booking->id,
                    'additional_service_id' => $svcItem['additional_service_id'],
                    'harga_snapshot' => $svcItem['harga_snapshot'],
                    'qty' => $svcItem['qty'],
                    'subtotal' => $svcItem['subtotal'],
                ]);
            }

            // Create Initial DP Payment Record
            $nomorPembayaran = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            Payment::create([
                'nomor_pembayaran' => $nomorPembayaran,
                'booking_id' => $booking->id,
                'jenis_pembayaran' => 'DP',
                'total_tagihan' => $grandTotal,
                'jumlah_bayar' => $dpAmount,
                'metode_pembayaran' => 'Transfer Bank BCA',
                'status_pembayaran' => 'Menunggu',
                'tanggal_pembayaran' => now(),
            ]);

            // Track Promo Usage
            if ($promo) {
                PromoUsage::create([
                    'promo_id' => $promo->id,
                    'customer_id' => $customer->id,
                    'booking_id' => $booking->id,
                    'discount_applied' => $discountAmount,
                ]);
                $promo->increment('usage_count');
            }

            // Record Booking Status Log
            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'user_id' => $customer->user_id,
                'status_lama' => 'Baru',
                'status_baru' => 'Menunggu Pembayaran',
                'keterangan' => 'Booking berhasil dibuat oleh customer. Menunggu pembayaran DP.',
            ]);

            // Audit Log
            AuditLogService::log(
                "Membuat reservasi {$booking->nomor_booking} untuk {$court->nama_lapangan}",
                'Booking',
                $booking->id,
                $customer->user
            );

            // In-app Notification for Customer
            if ($customer->user_id) {
                Notification::create([
                    'user_id' => $customer->user_id,
                    'title' => 'Reservasi Berhasil Dibuat',
                    'message' => "Reservasi {$booking->nomor_booking} di {$court->nama_lapangan} telah dibuat. Silakan transfer DP sebesar Rp " . number_format($dpAmount, 0, ',', '.') . " dan unggah bukti transfer.",
                    'type' => 'booking_created',
                    'link' => route('customer.bookings.show', $booking->id),
                ]);
            }

            // Generate WhatsApp message & URL
            $whatsappUrl = WhatsAppService::generateUrl($booking);

            return [
                'booking' => $booking->fresh(['customer', 'court', 'items', 'additionalServices.additionalService', 'payments']),
                'whatsapp_url' => $whatsappUrl,
                'dp_amount' => $dpAmount,
            ];
        });
    }
}