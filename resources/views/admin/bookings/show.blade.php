@extends('layouts.app')

@section('title', 'Detail Booking Operasional #' . $booking->nomor_booking . ' — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">&larr; Kembali ke Daftar Booking</a>
        <span class="text-xs text-slate-400 font-mono">QR: {{ $booking->qr_code_token }}</span>
    </div>

    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">{{ $booking->nomor_booking }}</h1>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase 
                    @if($booking->status_booking === 'Dikonfirmasi') bg-emerald-100 text-emerald-800
                    @elseif($booking->status_booking === 'Check-in') bg-blue-100 text-blue-800
                    @elseif($booking->status_booking === 'Selesai') bg-purple-100 text-purple-800
                    @elseif($booking->status_booking === 'Batal') bg-rose-100 text-rose-800
                    @else bg-amber-100 text-amber-800 @endif">
                    {{ $booking->status_booking }}
                </span>
            </div>
            <p class="text-xs text-slate-500">Customer: <span class="font-bold text-slate-900">{{ $booking->customer->nama_pelanggan }}</span> ({{ $booking->customer->no_hp }}) &bull; Email: {{ $booking->customer->email }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if($booking->status_booking === 'Dikonfirmasi')
                <form action="{{ route('admin.checkin.process') }}" method="POST">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                    <button type="submit" class="px-4 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs">Check-In</button>
                </form>
            @endif

            @if($booking->status_booking === 'Check-in')
                <form action="{{ route('admin.bookings.complete', $booking->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs">Tandai Selesai</button>
                </form>
            @endif

            @if($booking->invoice)
                <a href="{{ route('customer.invoices.show', $booking->invoice->id) }}" target="_blank" class="px-4 py-2 rounded-full border border-slate-200 hover:bg-slate-50 text-slate-800 font-semibold text-xs">Cetak Invoice</a>
            @endif
        </div>
    </div>

    <!-- Booking Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-4">Informasi Lapangan & Slot</h3>
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-50">
                        <span class="text-slate-400 block mb-1">Lapangan</span>
                        <span class="font-bold text-slate-900 text-sm block">{{ $booking->court->nama_lapangan }}</span>
                        <span class="text-emerald-600 font-semibold uppercase">{{ $booking->court->jenis }}</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50">
                        <span class="text-slate-400 block mb-1">Jadwal Bermain</span>
                        <span class="font-bold text-slate-900 text-sm block">{{ $booking->tanggal_main->format('d F Y') }}</span>
                        <span class="text-slate-500">{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB ({{ $booking->durasi }} Jam)</span>
                    </div>
                </div>
            </div>

            <!-- Price Breakdown -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs text-xs">
                <h3 class="text-base font-bold text-slate-900 mb-4">Rincian Keuangan</h3>
                <div class="divide-y divide-slate-100">
                    <div class="py-2.5 flex justify-between">
                        <span>Biaya Lapangan</span>
                        <span class="font-bold">Rp {{ number_format($booking->total_biaya_lapangan, 0, ',', '.') }}</span>
                    </div>
                    @foreach($booking->additionalServices as $svc)
                        <div class="py-2.5 flex justify-between">
                            <span>{{ $svc->additionalService->nama_layanan }} ({{ $svc->qty }}x)</span>
                            <span class="font-bold">Rp {{ number_format($svc->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    @if($booking->discount_amount > 0)
                        <div class="py-2.5 flex justify-between text-emerald-600 font-bold">
                            <span>Diskon Promo</span>
                            <span>-Rp {{ number_format($booking->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="py-3 flex justify-between text-sm font-black text-slate-900 border-t border-slate-200">
                        <span>Grand Total</span>
                        <span>Rp {{ number_format($booking->grand_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="py-2.5 flex justify-between text-emerald-700 font-bold">
                        <span>Total Terbayar</span>
                        <span>Rp {{ number_format($booking->total_paid, 0, ',', '.') }}</span>
                    </div>
                    <div class="py-2.5 flex justify-between {{ $booking->outstanding > 0 ? 'text-amber-600' : 'text-slate-500' }} font-bold">
                        <span>Sisa Tagihan</span>
                        <span>Rp {{ number_format($booking->outstanding, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <!-- Payment Proofs -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Bukti Pembayaran</h4>
                @forelse($booking->payments as $p)
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 mb-3 text-xs">
                        <div class="flex justify-between items-center mb-1">
                            <span class="font-bold uppercase">{{ $p->jenis_pembayaran }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $p->isValid() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $p->status_pembayaran }}</span>
                        </div>
                        <div class="font-mono font-bold text-slate-900">Rp {{ number_format($p->jumlah_bayar, 0, ',', '.') }}</div>
                        @if($p->bukti_pembayaran)
                            <a href="{{ Storage::url($p->bukti_pembayaran) }}" target="_blank" class="text-indigo-600 font-semibold hover:underline block mt-2">Buka Berkas Bukti &rarr;</a>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada bukti pembayaran diunggah.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection