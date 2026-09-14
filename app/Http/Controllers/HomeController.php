<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\AdditionalService;
use App\Models\Promo;
use App\Models\Gallery;
use App\Models\Review;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $courts = Court::where('status', 'aktif')->orderBy('kode_lapangan')->get();
        $services = AdditionalService::where('status', 'aktif')->get();
        $promos = Promo::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString());
            })->take(3)->get();
            
        $galleries = Gallery::where('is_active', true)->get();
        $reviews = Review::where('status', 'approved')
            ->with(['customer', 'court'])
            ->latest()
            ->take(6)
            ->get();

        $facilities = [
            ['icon' => 'car', 'title' => 'Secure Parking', 'desc' => 'Area parkir mobil & motor luas dengan pengawasan CCTV 24 jam.'],
            ['icon' => 'lock', 'title' => 'Digital Locker', 'desc' => 'Loker elektronik berkeamanan tinggi untuk barang bawaan Anda.'],
            ['icon' => 'shower', 'title' => 'Hot Shower', 'desc' => 'Kamar bilas eksekutif dengan air panas bertekanan dan handuk higienis.'],
            ['icon' => 'coffee', 'title' => 'Lounge & Café', 'desc' => 'Area santai dengan kopi artisan, matcha, snack sehat, dan elektrolit.'],
            ['icon' => 'wifi', 'title' => 'High-Speed Wi-Fi', 'desc' => 'Koneksi internet serat optik 200 Mbps gratis di seluruh area venue.'],
            ['icon' => 'shopping-bag', 'title' => 'Pro Shop & Rental', 'desc' => 'Penyewaan raket Bullpadel/Nox, bola baru WPT, dan perlengkapan padel.'],
        ];

        $faqs = [
            ['q' => 'Apakah harus booking terlebih dahulu sebelum datang?', 'a' => 'Sangat disarankan melakukan booking melalui website resmi ini untuk menjamin ketersediaan lapangan, terutama pada jam peak hours (15:00 - 21:00 WIB).'],
            ['q' => 'Berapa tarif sewa lapangan di PadelFit Arena?', 'a' => 'Tarif lapangan Indoor AC mulai dari Rp 150.000/jam (pagi-siang) hingga Rp 220.000/jam (malam). Lapangan Outdoor Panoramic Glass mulai dari Rp 120.000/jam hingga Rp 180.000/jam.'],
            ['q' => 'Apakah tersedia penyewaan raket dan bola?', 'a' => 'Ya, kami menyediakan raket padel berkualitas (Rp 50.000/raket) dan bola padel turnamen standar WPT (Rp 80.000/kaleng) yang dapat ditambahkan saat booking.'],
            ['q' => 'Berapa persen DP yang harus dibayarkan untuk konfirmasi booking?', 'a' => 'Down Payment (DP) adalah 50% dari Grand Total transaksi. Setelah booking dibuat, Anda memiliki waktu untuk mentransfer dan mengunggah bukti pembayaran.'],
            ['q' => 'Bagaimana prosedur pelunasan sisa tagihan?', 'a' => 'Pelunasan sisa 50% dapat dilakukan sebelum jadwal main melalui menu My Bookings di dashboard atau langsung di kasir sebelum masuk ke lapangan.'],
            ['q' => 'Apakah jadwal yang sudah dibooking bisa dibatalkan atau di-reschedule?', 'a' => 'Bisa. Permintaan reschedule atau pembatalan dapat diajukan melalui dashboard customer minimal 24 jam sebelum jadwal main dan akan diverifikasi oleh Admin operasional.'],
            ['q' => 'Apakah tersedia pelatih (coach) privat untuk pemula?', 'a' => 'Tentu! Anda dapat memilih layanan Coach Privat bersertifikat internasional saat melakukan booking untuk sesi latihan teknik maupun strategi bermain.'],
            ['q' => 'Jam berapa jam operasional PadelFit Arena?', 'a' => 'PadelFit Arena buka setiap hari mulai pukul 07:00 hingga 21:00 WIB tanpa jeda hari libur nasional.'],
        ];

        return view('welcome', compact('courts', 'services', 'promos', 'galleries', 'reviews', 'facilities', 'faqs'));
    }
}