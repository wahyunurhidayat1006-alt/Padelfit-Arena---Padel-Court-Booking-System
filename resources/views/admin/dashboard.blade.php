@extends('layouts.app')

@section('title', 'Admin Operasional — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-200/60">
                Pusat Operasional Venue
            </span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Dashboard Operasional</h1>
            <p class="text-xs text-slate-500 mt-1">Hari ini: {{ now()->translatedFormat('l, d F Y') }} &bull; 8 Padel Courts Terintegrasi</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.checkin.index') }}" class="px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition flex items-center gap-2">
                <span>📷 Scan QR Check-in</span>
            </a>
            <a href="{{ route('admin.calendar') }}" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition flex items-center gap-2 shadow-xs">
                <span>📅 Kalender 8 Lapangan</span>
            </a>
        </div>
    </div>

    <!-- Operational KPI Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Booking Hari Ini</span>
            <span class="text-2xl font-extrabold text-slate-900">{{ $todaysBookings->count() }}</span>
            <span class="text-[11px] text-slate-500 block mt-1">{{ $confirmedTodayCount }} Dikonfirmasi</span>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Verifikasi Pending</span>
            <span class="text-2xl font-extrabold {{ $pendingPayments->count() > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $pendingPayments->count() }}</span>
            <span class="text-[11px] text-slate-500 block mt-1"><a href="{{ route('admin.payments.index') }}" class="text-indigo-600 hover:underline">Periksa bukti &rarr;</a></span>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Pendapatan Hari Ini</span>
            <span class="text-2xl font-extrabold text-emerald-600">Rp {{ number_format($revenueToday, 0, ',', '.') }}</span>
            <span class="text-[11px] text-slate-500 block mt-1">Pembayaran Valid</span>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Sisa Tagihan Outstanding</span>
            <span class="text-2xl font-extrabold text-slate-800">Rp {{ number_format($outstandingTotal, 0, ',', '.') }}</span>
            <span class="text-[11px] text-slate-500 block mt-1">Pelunasan customer</span>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-xs col-span-2 lg:col-span-1">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Status 8 Courts</span>
            <span class="text-2xl font-extrabold text-emerald-600">{{ $courts->where('status', 'aktif')->count() }} / 8</span>
            <span class="text-[11px] text-slate-500 block mt-1">{{ $courts->where('status', 'maintenance')->count() }} Maintenance</span>
        </div>
    </div>

    <!-- Admin Navigation Toolbar -->
    <div class="flex items-center gap-2 overflow-x-auto pb-4 mb-8 border-b border-slate-200 text-xs font-semibold">
        <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-full bg-slate-900 text-white">Dashboard</a>
        <a href="{{ route('admin.bookings.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Daftar Booking</a>
        <a href="{{ route('admin.calendar') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Kalender Timeline</a>
        <a href="{{ route('admin.payments.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Verifikasi Pembayaran</a>
        <a href="{{ route('admin.checkin.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Scan QR Check-In</a>
        <a href="{{ route('admin.customers.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Customer</a>
        <a href="{{ route('admin.courts.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Kelola 8 Lapangan</a>
        <a href="{{ route('admin.services.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Layanan Master</a>
        <a href="{{ route('admin.promos.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Promo</a>
        <a href="{{ route('admin.reviews.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Moderasi Ulasan</a>
        <a href="{{ route('admin.gallery.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Galeri</a>
        <a href="{{ route('admin.logs.index') }}" class="px-4 py-2 rounded-full text-slate-600 hover:bg-slate-100">Activity Logs</a>
    </div>

    <!-- Main Operational Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- PENDING PAYMENT VERIFICATIONS (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Menunggu Verifikasi Pembayaran</h3>
                        <p class="text-xs text-slate-500">Periksa bukti transfer dan konfirmasi booking</p>
                    </div>
                    <a href="{{ route('admin.payments.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat Semua</a>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($pendingPayments as $p)
                        <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="font-bold text-slate-900">{{ $p->booking->customer->nama_pelanggan }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 uppercase">{{ $p->jenis_pembayaran }}</span>
                                    <span class="font-mono text-slate-400">{{ $p->booking->nomor_booking }}</span>
                                </div>
                                <p class="text-slate-500">
                                    {{ $p->booking->court->nama_lapangan }} &bull; Tanggal: {{ $p->booking->tanggal_main->format('d/m/Y') }} ({{ substr($p->booking->jam_mulai, 0, 5) }} WIB)
                                </p>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="text-right">
                                    <span class="font-extrabold text-slate-900 block text-sm">Rp {{ number_format($p->jumlah_bayar, 0, ',', '.') }}</span>
                                    @if($p->bukti_pembayaran)
                                        <a href="{{ Storage::url($p->bukti_pembayaran) }}" target="_blank" class="text-[11px] text-indigo-600 hover:underline">Lihat Bukti &rarr;</a>
                                    @endif
                                </div>

                                <form action="{{ route('admin.payments.verify', $p->id) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition">
                                        Approve
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400">
                            Semua bukti pembayaran telah terverifikasi. Tidak ada antrean.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- TODAY'S SESSIONS -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-6">Jadwal Main Hari Ini</h3>

                <div class="divide-y divide-slate-100">
                    @forelse($todaysBookings as $tb)
                        <div class="py-3.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="font-mono font-bold text-slate-900">{{ substr($tb->jam_mulai, 0, 5) }} - {{ substr($tb->jam_selesai, 0, 5) }}</span>
                                <span class="mx-2 text-slate-300">|</span>
                                <span class="font-bold text-slate-800">{{ $tb->court->nama_lapangan }}</span>
                                <span class="text-slate-500">({{ $tb->customer->nama_pelanggan }})</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold 
                                    @if($tb->status_booking === 'Dikonfirmasi') bg-emerald-100 text-emerald-800
                                    @elseif($tb->status_booking === 'Check-in') bg-blue-100 text-blue-800
                                    @elseif($tb->status_booking === 'Selesai') bg-purple-100 text-purple-800
                                    @else bg-slate-100 text-slate-700 @endif">
                                    {{ $tb->status_booking }}
                                </span>
                                <a href="{{ route('admin.bookings.show', $tb->id) }}" class="text-slate-500 hover:text-slate-900 font-semibold">Detail</a>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada booking untuk hari ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- RIGHT SIDEBAR: Court Status & Activity Logs -->
        <div class="space-y-6">
            
            <!-- 8 COURTS LIVE STATUS -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Status 8 Lapangan</h4>
                    <a href="{{ route('admin.courts.index') }}" class="text-xs text-emerald-600 hover:underline">Kelola</a>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    @foreach($courts as $c)
                        <div class="p-3 rounded-2xl border {{ $c->isMaintenance() ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-slate-50 border-slate-200/80 text-slate-800' }}">
                            <div class="font-bold">{{ $c->nama_lapangan }}</div>
                            <div class="text-[10px] text-slate-400">{{ $c->jenis }}</div>
                            <div class="text-[10px] font-bold mt-1 {{ $c->isMaintenance() ? 'text-amber-600' : 'text-emerald-600' }}">
                                {{ strtoupper($c->status) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- RECENT AUDIT LOGS -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Activity Logs</h4>
                    <a href="{{ route('admin.logs.index') }}" class="text-xs text-indigo-600 hover:underline">Semua Log</a>
                </div>

                <div class="space-y-3 text-xs">
                    @forelse($recentLogs as $log)
                        <div class="border-b border-slate-100 pb-2.5">
                            <p class="text-slate-800 font-medium">{{ $log->aktivitas }}</p>
                            <span class="text-[10px] text-slate-400 font-mono">{{ $log->created_at->diffForHumans() }} &bull; {{ $log->user ? $log->user->name : 'System' }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada riwayat aktivitas.</p>
                    @endforelse
                </div>
            </div>

        </div>

    </div>
</div>
@endsection