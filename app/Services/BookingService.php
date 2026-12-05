<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingAdditionalService;
use App\Models\BookingStatusLog;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Trainer;
use App\Models\TrainerSchedule;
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
    public const HOURLY_RATE = 200000.0;
    public const PACKAGE_PRICE = 500000.0;
    public const PACKAGE_DURATION = 3;
    public const PACKAGE_WINDOW_START = '09:00:00';
    public const PACKAGE_WINDOW_END = '18:00:00';
    public const OPERATING_OPEN = '07:00:00';
    public const OPERATING_CLOSE = '21:00:00';

    /**
     * Check if duration and time slot qualify for the 3-hour package (09:00 - 18:00 WIB)
     */
    public static function isPackageEligible(int $durasi, string $jamMulai): bool
    {
        if ($durasi !== self::PACKAGE_DURATION) {
            return false;
        }

        $start = Carbon::parse($jamMulai)->format('H:i:s');
        $end = Carbon::parse($jamMulai)->addHours($durasi)->format('H:i:s');

        return ($start >= self::PACKAGE_WINDOW_START && $end <= self::PACKAGE_WINDOW_END);
    }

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
     * Supports standard flat rate Rp200.000/hour and 3-hour Package Rp500.000 (09:00 - 18:00 WIB).
     */
    public static function calculateCourtPrice(Court $court, string $date, string $jamMulai, int $durasi): array
    {
        $items = [];
        $startCarbon = Carbon::parse($jamMulai);
        $isPackage = self::isPackageEligible($durasi, $jamMulai);

        if ($isPackage) {
            $totalBiaya = self::PACKAGE_PRICE;
            // 500.000 distributed across 3 slots: 166.667 + 166.667 + 166.666 = 500.000
            $rates = [166667.0, 166667.0, 166666.0];
            for ($i = 0; $i < $durasi; $i++) {
                $slotStart = $startCarbon->copy()->addHours($i);
                $timeString = $slotStart->format('H:i:s');
                $rate = $rates[$i] ?? round($totalBiaya / $durasi);

                $items[] = [
                    'court_id' => $court->id,
                    'jam_slot' => $timeString,
                    'tarif_jam_snapshot' => $rate,
                    'subtotal' => $rate,
                ];
            }
        } else {
            $rate = self::HOURLY_RATE;
            $totalBiaya = $rate * $durasi;
            for ($i = 0; $i < $durasi; $i++) {
                $slotStart = $startCarbon->copy()->addHours($i);
                $timeString = $slotStart->format('H:i:s');

                $items[] = [
                    'court_id' => $court->id,
                    'jam_slot' => $timeString,
                    'tarif_jam_snapshot' => $rate,
                    'subtotal' => $rate,
                ];
            }
        }

        return [
            'items' => $items,
            'total_biaya_lapangan' => $totalBiaya,
            'is_package_applied' => $isPackage,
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
     * Check if a customer is a new customer based on database booking history.
     * Must have ZERO prior non-cancelled/non-rejected bookings.
     */
    public static function isNewCustomer(?int $customerId = null, ?string $email = null, ?string $phone = null): bool
    {
        if ($customerId) {
            $hasBooking = Booking::where('customer_id', $customerId)
                ->whereNotIn('status_booking', ['Dibatalkan', 'Ditolak'])
                ->exists();
            if ($hasBooking) {
                return false;
            }
        }

        if ($email) {
            $customerIds = Customer::where('email', $email)->pluck('id');
            if ($customerIds->isNotEmpty()) {
                $hasBooking = Booking::whereIn('customer_id', $customerIds)
                    ->whereNotIn('status_booking', ['Dibatalkan', 'Ditolak'])
                    ->exists();
                if ($hasBooking) {
                    return false;
                }
            }
        }

        if ($phone) {
            $customerIds = Customer::where('no_hp', $phone)->pluck('id');

            if ($customerIds->isNotEmpty()) {
                $hasBooking = Booking::whereIn('customer_id', $customerIds)
                    ->whereNotIn('status_booking', ['Dibatalkan', 'Ditolak'])
                    ->exists();

                if ($hasBooking) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Validate & apply promo code.
     * Supports:
     * - New Customer Discount (15%, non-stackable, one-time per customer)
     * - Database promos (PADEL10, HEMAT50000)
     */
    public static function applyPromo(
        ?string $promoCode,
        float $subtotal,
        ?int $customerId = null,
        ?string $email = null,
        ?string $phone = null
    ): array {
        if (empty($promoCode)) {
            return [
                'promo' => null,
                'discount_amount' => 0.0,
                'message' => null,
            ];
        }

        $codeUpper = strtoupper(trim($promoCode));

        /*
     * NEW15 / New Customer Discount
     *
     * NEW15 is a real Promo record and is limited to:
     * - registered customers only
     * - one successful usage per customer
     * - first valid booking
     * - non-stackable
     */
        if (in_array($codeUpper, [
            'NEWCUSTOMER',
            'NEW15',
            'BARU15',
            'NEW-CUSTOMER',
            'NEW_CUSTOMER',
        ], true)) {
            $promo = Promo::where('code', 'NEW15')->first();

            if (!$promo) {
                return [
                    'promo' => null,
                    'discount_amount' => 0.0,
                    'message' => 'Promo New Customer belum tersedia.',
                ];
            }

            if ($promo->status !== 'active') {
                return [
                    'promo' => null,
                    'discount_amount' => 0.0,
                    'message' => 'Promo New Customer sedang tidak aktif.',
                ];
            }

            $today = now()->toDateString();

            if ($promo->start_date && $today < $promo->start_date->toDateString()) {
                return [
                    'promo' => null,
                    'discount_amount' => 0.0,
                    'message' => 'Promo New Customer belum mulai berlaku.',
                ];
            }

            if ($promo->end_date && $today > $promo->end_date->toDateString()) {
                return [
                    'promo' => null,
                    'discount_amount' => 0.0,
                    'message' => 'Promo New Customer sudah kadaluarsa.',
                ];
            }

            /*
         * NEW15 requires a registered customer.
         */
            if (!$customerId) {
                return [
                    'promo' => null,
                    'discount_amount' => 0.0,
                    'message' => 'Diskon New Customer 15% hanya berlaku untuk customer yang memiliki akun.',
                ];
            }

            /*
         * NEW15 can only be used once per customer.
         */
            $alreadyUsed = PromoUsage::where('promo_id', $promo->id)
                ->where('customer_id', $customerId)
                ->exists();

            if ($alreadyUsed) {
                return [
                    'promo' => null,
                    'discount_amount' => 0.0,
                    'message' => 'Promo NEW15 hanya dapat digunakan satu kali per customer.',
                ];
            }

            /*
         * Customer must still qualify as a new customer.
         */
            $isNewCustomer = self::isNewCustomer(
                $customerId,
                $email,
                $phone
            );

            if (!$isNewCustomer) {
                return [
                    'promo' => null,
                    'discount_amount' => 0.0,
                    'message' => 'Diskon New Customer 15% hanya berlaku untuk pemesanan pertama kali.',
                ];
            }

            $discount = round($subtotal * 0.15);

            if ($promo->maximum_discount && $discount > $promo->maximum_discount) {
                $discount = (float) $promo->maximum_discount;
            }

            return [
                'promo' => $promo,
                'discount_amount' => (float) $discount,
                'message' => 'Diskon New Customer 15% berhasil digunakan! Hemat Rp ' .
                    number_format($discount, 0, ',', '.'),
            ];
        }

        /*
     * Existing database promos.
     */
        $promo = Promo::where('code', $codeUpper)->first();

        if (!$promo) {
            return [
                'promo' => null,
                'discount_amount' => 0.0,
                'message' => 'Kode promo tidak ditemukan.',
            ];
        }

        /*
     * Only one promo code is accepted by the booking flow.
     * Therefore generic promo stacking is not possible through this endpoint.
     */
        $check = $promo->isValid($subtotal, $customerId);

        if (!$check['valid']) {
            return [
                'promo' => null,
                'discount_amount' => 0.0,
                'message' => $check['message'],
            ];
        }

        $discount = (float) $promo->calculateDiscount($subtotal);

        return [
            'promo' => $promo,
            'discount_amount' => $discount,
            'message' => 'Promo berhasil digunakan! Hemat Rp ' .
                number_format($discount, 0, ',', '.'),
        ];
    }
    public static function generateBookingNumber(): string
    {
        do {
            $nomorBooking = 'PFA-' . now()->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        } while (Booking::where('nomor_booking', $nomorBooking)->exists());

        return $nomorBooking;
    }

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
                throw new Exception("Reservasi hanya dapat dilakukan pada jam operasional: 07:00 â€” 21:00 WIB.");
            }

            // Anti-Double Booking Collision Check
            if (self::checkCollision($courtId, $date, $jamMulai, $jamSelesai)) {
                throw new Exception("Slot yang Anda pilih baru saja dipesan oleh customer lain. Silakan pilih waktu lain.");
            }
            // Validate Trainer
            $trainerId = $data['trainer_id'] ?? null;
            $trainer = null;

            if ($trainerId !== null && $trainerId !== '') {
                $trainerId = (int) $trainerId;

                $trainer = Trainer::lockForUpdate()->find($trainerId);

                if (!$trainer) {
                    throw new Exception("Trainer yang dipilih tidak ditemukan.");
                }

                if (strtolower((string) $trainer->status) !== 'aktif') {
                    throw new Exception("Trainer yang dipilih sedang tidak aktif.");
                }

                $trainerConflict = TrainerSchedule::query()
                    ->where('trainer_id', $trainerId)
                    ->whereDate('tanggal', $date)
                    ->where('status', 'dijadwalkan')
                    ->where('jam_mulai', '<', $jamSelesai)
                    ->where('jam_selesai', '>', $jamMulai)
                    ->lockForUpdate()
                    ->exists();

                if ($trainerConflict) {
                    throw new Exception("Trainer yang Anda pilih sudah memiliki jadwal pada waktu tersebut. Silakan pilih trainer atau waktu lain.");
                }
            }

            // Calculate Court Price
            $courtCalculation = self::calculateCourtPrice($court, $date, $jamMulai, $durasi);
            $totalBiayaLapangan = $courtCalculation['total_biaya_lapangan'];
            $isPackageApplied = $courtCalculation['is_package_applied'] ?? false;

            // Calculate Services
            $servicesData = $data['services'] ?? [];
            $servicesCalculation = self::calculateServices($servicesData);
            $totalBiayaLayanan = $servicesCalculation['total_biaya_layanan'];

            $subtotal = $totalBiayaLapangan + $totalBiayaLayanan;

            // Apply Promo (Checks Database for new customer eligibility)
            $promoCode = $data['promo_code'] ?? null;
            $promoResult = self::applyPromo($promoCode, $subtotal, $customer->id, $customer->email, $customer->no_hp);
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
                'trainer_id' => $trainerId,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'durasi' => $durasi,
                'promo_id' => $promo?->id,
                'is_package_applied' => $isPackageApplied,
                'total_biaya_lapangan' => $totalBiayaLapangan,
                'total_biaya_layanan' => $totalBiayaLayanan,
                'discount_amount' => $discountAmount,
                'total_fnb' => 0,
                'grand_total' => $grandTotal,
                'status_booking' => 'Menunggu Pembayaran',
                'qr_code_token' => $qrToken,
            ]);

            // Create Trainer Schedule
            if ($trainerId !== null) {
                TrainerSchedule::create([
                    'booking_id' => $booking->id,
                    'trainer_id' => $trainerId,
                    'tanggal' => $date,
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'status' => 'dijadwalkan',
                ]);
            }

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
