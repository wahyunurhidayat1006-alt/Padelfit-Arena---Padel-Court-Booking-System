@extends('layouts.app')

@section('title', 'Dashboard Customer — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Welcome Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                Customer Hub
            </span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">
                Halo, {{ $customer->nama_pelanggan }}.
            </h1>
            <p class="text-xs text-slate-500 mt-1">Kelola jadwal bermain, bukti transfer, invoice, dan review Anda.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5 rounded-full shadow-sm shadow-emerald-600/20 transition">
                <span>+ Booking Baru</span>
            </a>
        </div>
    </div>

    <!-- Metrics Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Jadwal Mendatang</div>
            <div class="text-3xl font-extrabold text-slate-900">{{ $upcomingBookings->count() }}</div>
            <p class="text-xs text-slate-500 mt-1">Sesi bermain yang terjadwal</p>
        </div>

        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Total Tagihan Belum Lunas</div>
            <div class="text-3xl font-extrabold {{ $totalOutstanding > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                Rp {{ number_format($totalOutstanding, 0, ',', '.') }}
            </div>
            <p class="text-xs text-slate-500 mt-1">{{ $totalOutstanding > 0 ? 'Perlu pelunasan sebelum main' : 'Seluruh booking Anda telah lunas' }}</p>
        </div>

        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Notifikasi Belum Dibaca</div>
            <div class="text-3xl font-extrabold text-slate-900">{{ $unreadNotificationsCount }}</div>
            <p class="text-xs text-slate-500 mt-1"><a href="{{ route('customer.notifications.index') }}" class="text-emerald-600 hover:underline">Buka pusat notifikasi &rarr;</a></p>
        </div>
    </div>

    <!-- Navigation Sub-Menu (Tabs) -->
    <div class="flex items-center gap-2 overflow-x-auto pb-4 mb-8 border-b border-slate-200 text-sm font-semibold">
        <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-full bg-slate-900 text-white">Ringkasan</a>
        <a href="{{ route('customer.bookings.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Riwayat Booking</a>
        <a href="{{ route('customer.invoices.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Invoice Saya</a>
        <a href="{{ route('customer.reviews.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Beri Ulasan</a>
        <a href="{{ route('customer.notifications.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Notifikasi</a>
        <a href="{{ route('customer.profile') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Profil & Sandi</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- UPCOMING BOOKINGS (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-slate-900">Jadwal Bermain Terdekat</h3>
                    <a href="{{ route('customer.bookings.index') }}" class="text-xs font-semibold text-emerald-600 hover:underline">Lihat Semua</a>
                </div>

                @if($upcomingBookings->count() > 0)
                    <div class="space-y-4">
                        @foreach($upcomingBookings as $b)
                            <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $b->status_booking === 'Dikonfirmasi' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $b->status_booking }}
                                        </span>
                                        <span class="text-xs font-mono text-slate-400">{{ $b->nomor_booking }}</span>
                                    </div>
                                    <h4 class="font-bold text-slate-900 text-base">{{ $b->court->nama_lapangan }} ({{ $b->court->jenis }})</h4>
                                    <p class="text-xs text-slate-500 mt-1">
                                        📅 {{ $b->tanggal_main->translatedFormat('l, d F Y') }} &bull; ⏰ {{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }} WIB ({{ $b->durasi }} Jam)
                                    </p>
                                </div>

                                <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 border-t sm:border-t-0 pt-3 sm:pt-0 border-slate-200">
                                    <div class="text-right">
                                        <span class="text-xs text-slate-400 block">Sisa Bayar</span>
                                        <span class="text-sm font-bold {{ $b->outstanding > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                            {{ $b->outstanding > 0 ? 'Rp ' . number_format($b->outstanding, 0, ',', '.') : 'LUNAS' }}
                                        </span>
                                    </div>
                                    <a href="{{ route('customer.bookings.show', $b->id) }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                                        Detail & Upload
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-12 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        <span class="text-3xl block mb-2">🎾</span>
                        <p class="text-sm font-bold text-slate-700">Belum Ada Jadwal Bermain</p>
                        <p class="text-xs text-slate-400 mt-1 max-w-xs mx-auto mb-4">Pesan lapangan sekarang dan nikmati pengalaman bermain padel standar WPT.</p>
                        <a href="{{ route('booking.index') }}" class="inline-block px-5 py-2 rounded-full bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition">
                            Pilih Lapangan
                        </a>
                    </div>
                @endif
            </div>

            <!-- RECENT TRANSACTIONS -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-xs">
                <h3 class="text-lg font-bold text-slate-900 mb-6">Aktivitas Terakhir</h3>
                <div class="divide-y divide-slate-100">
                    @forelse($recentBookings as $rb)
                        <div class="py-3.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="font-bold text-slate-800 block">{{ $rb->nomor_booking }}</span>
                                <span class="text-slate-400">{{ $rb->court->nama_lapangan }} &bull; {{ $rb->tanggal_main->format('d/m/Y') }}</span>
                            </div>
                            <div class="text-right">
                                <span class="font-bold text-slate-900 block">Rp {{ number_format($rb->grand_total, 0, ',', '.') }}</span>
                                <span class="text-[10px] font-semibold {{ $rb->status_booking === 'Dikonfirmasi' ? 'text-emerald-600' : 'text-slate-500' }}">{{ $rb->status_booking }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada riwayat aktivitas.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- RIGHT SIDEBAR (1 Col) -->
        <div class="space-y-6">
            
            <!-- OFFICIAL BANK REKENING CARD -->
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Rekening Resmi Venue</h4>
                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[10px] font-bold">BCA Utama</span>
                </div>
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80 mb-3">
                    <span class="text-[11px] text-slate-400 block mb-0.5">Nomor Rekening BCA</span>
                    <span class="text-lg font-extrabold font-mono text-slate-900 select-all block">{{ config('padelfit.bank_account.account_number') }}</span>
                    <span class="text-xs font-medium text-slate-500 mt-1 block">a.n. {{ config('padelfit.bank_account.account_name') }}</span>
                </div>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    Pastikan hanya mentransfer ke rekening resmi tertera untuk keamanan transaksi Anda.
                </p>
            </div>

            <!-- PROMO CARD -->
            @if($activePromos->count() > 0)
                <div class="bg-gradient-to-br from-emerald-600 to-teal-700 text-white p-6 rounded-3xl shadow-md">
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-white/20 text-white mb-3 inline-block">
                        Promo Eksklusif
                    </span>
                    <h4 class="text-lg font-bold mb-1">{{ $activePromos->first()->name }}</h4>
                    <p class="text-xs text-emerald-100 mb-4">
                        Gunakan kode <span class="font-mono font-bold text-white bg-black/20 px-2 py-0.5 rounded">{{ $activePromos->first()->code }}</span> saat checkout!
                    </p>
                    <a href="{{ route('booking.index') }}" class="inline-block w-full py-2.5 rounded-xl bg-white text-emerald-900 font-bold text-xs text-center hover:bg-emerald-50 transition">
                        Gunakan Sekarang
                    </a>
                </div>
            @endif

        </div>

    </div>
</div>
@endsection