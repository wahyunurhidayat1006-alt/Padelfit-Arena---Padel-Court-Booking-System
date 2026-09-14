@extends('layouts.app')

@section('title', 'Riwayat Booking — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                Riwayat Transaksi
            </span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Daftar Reservasi Saya</h1>
        </div>
        <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-5 py-2.5 rounded-full transition shadow-xs">
            + Pesan Lapangan Baru
        </a>
    </div>

    <!-- Status Tabs Filter -->
    <div class="flex gap-2 overflow-x-auto pb-4 mb-6 text-xs font-semibold">
        <a href="{{ route('customer.bookings.index') }}" class="px-4 py-2 rounded-full {{ $status === 'all' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Semua</a>
        <a href="{{ route('customer.bookings.index', ['status' => 'pending']) }}" class="px-4 py-2 rounded-full {{ $status === 'pending' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Menunggu Verifikasi</a>
        <a href="{{ route('customer.bookings.index', ['status' => 'confirmed']) }}" class="px-4 py-2 rounded-full {{ $status === 'confirmed' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Dikonfirmasi</a>
        <a href="{{ route('customer.bookings.index', ['status' => 'completed']) }}" class="px-4 py-2 rounded-full {{ $status === 'completed' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Selesai</a>
        <a href="{{ route('customer.bookings.index', ['status' => 'cancelled']) }}" class="px-4 py-2 rounded-full {{ $status === 'cancelled' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Dibatalkan</a>
    </div>

    <!-- Bookings List -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($bookings as $booking)
                <div class="p-6 hover:bg-slate-50/60 transition flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-900">{{ $booking->nomor_booking }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase 
                                @if($booking->status_booking === 'Dikonfirmasi') bg-emerald-100 text-emerald-800
                                @elseif($booking->status_booking === 'Selesai') bg-blue-100 text-blue-800
                                @elseif($booking->status_booking === 'Batal') bg-rose-100 text-rose-800
                                @else bg-amber-100 text-amber-800 @endif">
                                {{ $booking->status_booking }}
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">{{ $booking->court->nama_lapangan }} ({{ $booking->court->jenis }})</h3>
                        <p class="text-xs text-slate-500">
                            📅 {{ $booking->tanggal_main->translatedFormat('l, d F Y') }} &bull; ⏰ {{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB ({{ $booking->durasi }} Jam)
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between md:justify-end gap-6 border-t md:border-t-0 pt-4 md:pt-0 border-slate-100">
                        <div class="text-left md:text-right">
                            <span class="text-xs text-slate-400 block">Total Transaksi</span>
                            <span class="text-base font-extrabold text-slate-900">Rp {{ number_format($booking->grand_total, 0, ',', '.') }}</span>
                            <div class="text-[11px] font-medium {{ $booking->outstanding > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                {{ $booking->outstanding > 0 ? 'Sisa: Rp ' . number_format($booking->outstanding, 0, ',', '.') : '✓ Lunas' }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('customer.bookings.show', $booking->id) }}" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition">
                                Buka Detail
                            </a>
                            @if($booking->invoice)
                                <a href="{{ route('customer.invoices.show', $booking->invoice->id) }}" class="px-3 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-100 transition" title="Lihat Invoice">
                                    🧾
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-slate-400 text-xs">
                    Tidak ditemukan data reservasi untuk filter ini.
                </div>
            @endforelse
        </div>

        @if($bookings->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>
</div>
@endsection