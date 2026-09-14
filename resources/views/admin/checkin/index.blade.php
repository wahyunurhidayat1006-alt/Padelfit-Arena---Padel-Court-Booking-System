@extends('layouts.app')

@section('title', 'Frontdesk QR Check-in — PadelFit Arena')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Frontdesk QR Check-in</h1>
        <p class="text-xs text-slate-500 mt-1">Masukkan atau scan QR Token booking customer untuk konfirmasi kedatangan di lokasi venue.</p>
    </div>

    <!-- Search / Scan Box -->
    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-xs mb-8">
        <form method="GET" action="{{ route('admin.checkin.index') }}" class="space-y-4">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Scan QR Code / Masukkan Kode Token / Kode Booking</label>
            <div class="flex gap-3">
                <input type="text" 
                       name="token" 
                       required 
                       autofocus
                       value="{{ request('token') }}"
                       placeholder="Contoh: PFAQR-1A2B3C atau PFA-20260914-0001" 
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 font-mono text-sm uppercase font-bold focus:ring-2 focus:ring-emerald-500">
                <button type="submit" class="px-6 py-3 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shrink-0 transition">
                    Cari Reservasi
                </button>
            </div>
        </form>
    </div>

    @if($booking)
        <!-- Booking Result Card -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-emerald-300 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6 mb-6">
                <div>
                    <span class="text-xs font-mono font-bold text-slate-400">QR TOKEN: {{ $booking->qr_code_token }}</span>
                    <h3 class="text-2xl font-black text-slate-900 font-mono mt-1">{{ $booking->nomor_booking }}</h3>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase 
                    @if($booking->status_booking === 'Check-in') bg-blue-100 text-blue-800
                    @elseif($booking->status_booking === 'Dikonfirmasi') bg-emerald-100 text-emerald-800
                    @else bg-amber-100 text-amber-800 @endif">
                    {{ $booking->status_booking }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs mb-8">
                <div>
                    <span class="text-slate-400 block mb-1">Customer</span>
                    <span class="font-bold text-slate-900 block text-sm">{{ $booking->customer->nama_pelanggan }}</span>
                    <span class="text-slate-500">{{ $booking->customer->no_hp }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block mb-1">Lapangan</span>
                    <span class="font-bold text-slate-900 block text-sm">{{ $booking->court->nama_lapangan }}</span>
                    <span class="text-emerald-600 font-semibold">{{ $booking->court->jenis }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block mb-1">Jadwal Main</span>
                    <span class="font-bold text-slate-900 block text-sm">{{ $booking->tanggal_main->format('d M Y') }}</span>
                    <span class="text-slate-500">{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB</span>
                </div>
                <div>
                    <span class="text-slate-400 block mb-1">Status Keuangan</span>
                    <span class="font-bold block text-sm {{ $booking->outstanding > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                        {{ $booking->outstanding > 0 ? 'Sisa: Rp ' . number_format($booking->outstanding, 0, ',', '.') : 'LUNAS' }}
                    </span>
                    <span class="text-slate-400">Total: Rp {{ number_format($booking->grand_total, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Check-in Actions -->
            <div class="flex items-center gap-4">
                @if($booking->status_booking !== 'Check-in' && $booking->status_booking !== 'Selesai')
                    <form action="{{ route('admin.checkin.process') }}" method="POST">
                        @csrf
                        <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                        <button type="submit" class="px-6 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-sm">
                            ✓ Konfirmasi Check-In Customer
                        </button>
                    </form>
                @endif

                @if($booking->status_booking === 'Check-in')
                    <form action="{{ route('admin.bookings.complete', $booking->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-6 py-3 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition">
                            🏁 Selesaikan Sesi Bermain
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.bookings.show', $booking->id) }}" class="px-5 py-3 rounded-full border border-slate-200 text-slate-700 font-semibold text-xs hover:bg-slate-50">
                    Buka Detail Booking
                </a>
            </div>
        </div>
    @elseif(request('token'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-6 rounded-3xl text-center text-xs">
            Tidak ditemukan reservasi yang cocok dengan token <code class="font-mono font-bold">{{ request('token') }}</code>.
        </div>
    @endif
</div>
@endsection