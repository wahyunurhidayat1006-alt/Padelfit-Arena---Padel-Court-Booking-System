<?php

namespace App\Services;

use App\Models\Booking;

class WhatsAppService
{
    public static function generateBookingMessage(Booking $booking): string
    {
        $venueName = config('padelfit.venue_name', 'PadelFit Arena');
        $customer = $booking->customer;
        $court = $booking->court;
        $bank = config('padelfit.bank_account');

        $lines = [];
        $lines[] = "🎾 *KONFIRMASI RESERVASI {$venueName}*";
        $lines[] = "───────────────────────────";
        $lines[] = "Halo Admin {$venueName}, saya telah membuat reservasi dengan rincian:";
        $lines[] = "";
        $lines[] = "📋 *Kode Booking:* `{$booking->nomor_booking}`";
        $lines[] = "👤 *Nama:* " . ($customer->nama_pelanggan ?? 'Customer');
        $lines[] = "📧 *Email:* " . ($customer->email ?? '-');
        $lines[] = "📱 *WhatsApp:* " . ($customer->no_hp ?? '-');
        $lines[] = "";
        $lines[] = "🏟️ *Lapangan:* " . ($court->nama_lapangan ?? 'Court') . " (" . ($court->jenis ?? 'Indoor') . ")";
        $lines[] = "📅 *Tanggal:* " . ($booking->tanggal_main ? $booking->tanggal_main->translatedFormat('l, d F Y') : '-');
        $lines[] = "⏰ *Jam:* " . substr($booking->jam_mulai, 0, 5) . " - " . substr($booking->jam_selesai, 0, 5) . " WIB ({$booking->durasi} Jam)";
        $lines[] = "";
        $lines[] = "💵 *RINCIAN BIAYA:*";
        $lines[] = "• Biaya Lapangan: Rp " . number_format($booking->total_biaya_lapangan, 0, ',', '.');

        if ($booking->total_biaya_layanan > 0) {
            $lines[] = "• Layanan Tambahan: Rp " . number_format($booking->total_biaya_layanan, 0, ',', '.');
            foreach ($booking->additionalServices as $svc) {
                $serviceName = $svc->additionalService ? $svc->additionalService->nama_layanan : 'Layanan';
                $lines[] = "   - {$serviceName} ({$svc->qty}x): Rp " . number_format($svc->subtotal, 0, ',', '.');
            }
        }

        if ($booking->discount_amount > 0) {
            $promoCode = $booking->promo ? $booking->promo->code : 'PROMO';
            $lines[] = "• Diskon Promo ({$promoCode}): -Rp " . number_format($booking->discount_amount, 0, ',', '.');
        }

        $lines[] = "• *Grand Total:* Rp " . number_format($booking->grand_total, 0, ',', '.');
        $lines[] = "• *Kewajiban DP (50%):* Rp " . number_format($booking->dp_amount, 0, ',', '.');
        $lines[] = "";
        $lines[] = "💳 *REKENING TRANSFER RESMI:*";
        $lines[] = "Bank: " . ($bank['bank'] ?? 'BCA');
        $lines[] = "No. Rek: `" . ($bank['account_number'] ?? '88209981221') . "`";
        $lines[] = "A.n: " . ($bank['account_name'] ?? 'PT PadelFit Arena Indonesia');
        $lines[] = "";
        if ($booking->qr_code_token) {
            $lines[] = "🔗 *Lihat Invoice / Status Reservasi:* " . route('invoices.public-show', $booking->qr_code_token);
            $lines[] = "";
        }
        $lines[] = "Mohon verifikasi status DP saya. Terima kasih! 🙏";

        return implode("\n", $lines);
    }

    public static function generateUrl(Booking $booking): string
    {
        return self::generateWhatsAppUrl($booking);
    }

    public static function generateWhatsAppUrl(Booking $booking): string
    {
        $adminPhone = config('padelfit.whatsapp_admin', '');
        $adminPhone = preg_replace('/[^0-9]/', '', $adminPhone);
        if (str_starts_with($adminPhone, '0')) {
            $adminPhone = '62' . substr($adminPhone, 1);
        }

        $message = self::generateBookingMessage($booking);
        return "https://wa.me/{$adminPhone}?text=" . rawurlencode($message);
    }
}
