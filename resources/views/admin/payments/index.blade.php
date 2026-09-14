@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Verifikasi Pembayaran</h1>
        <p class="text-xs text-slate-500 mt-1">Daftar pembayaran transfer DP & Pelunasan yang membutuhkan verifikasi Admin.</p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($payments as $p)
                <div class="p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-1.5 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-slate-900">{{ $p->nomor_pembayaran }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-800">{{ $p->jenis_pembayaran }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase 
                                @if($p->status_pembayaran === 'Valid' || $p->status_pembayaran === 'Berhasil') bg-emerald-100 text-emerald-800
                                @elseif($p->status_pembayaran === 'Ditolak') bg-rose-100 text-rose-800
                                @else bg-amber-100 text-amber-800 @endif">
                                {{ $p->status_pembayaran }}
                            </span>
                        </div>
                        <div class="font-bold text-slate-900 text-sm">
                            {{ $p->booking->customer->nama_pelanggan }} &bull; {{ $p->booking->customer->no_hp }}
                        </div>
                        <p class="text-slate-500">
                            Booking: <a href="{{ route('admin.bookings.show', $p->booking_id) }}" class="font-mono text-emerald-600 hover:underline">{{ $p->booking->nomor_booking }}</a> &bull; Lapangan: {{ $p->booking->court->nama_lapangan }} ({{ $p->booking->tanggal_main->format('d/m/Y') }})
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="text-left sm:text-right">
                            <span class="text-xs text-slate-400 block">Jumlah Transfer</span>
                            <span class="text-lg font-extrabold text-slate-900 font-mono">Rp {{ number_format($p->jumlah_bayar, 0, ',', '.') }}</span>
                        </div>

                        @if($p->bukti_pembayaran)
                            <a href="{{ Storage::url($p->bukti_pembayaran) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-xs transition">
                                🔍 Lihat Bukti Transfer
                            </a>
                        @endif

                        @if($p->status_pembayaran === 'Menunggu' || $p->status_pembayaran === 'Menunggu Verifikasi')
                            <div class="flex items-center gap-2">
                                <form action="{{ route('admin.payments.verify', $p->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition">
                                        Approve
                                    </button>
                                </form>

                                <button type="button" onclick="document.getElementById('reject-form-{{ $p->id }}').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 font-semibold text-xs transition">
                                    Tolak
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Hidden Reject Form -->
                <div id="reject-form-{{ $p->id }}" class="hidden p-4 bg-rose-50/50 border-t border-rose-100 text-xs">
                    <form action="{{ route('admin.payments.verify', $p->id) }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="action" value="reject">
                        <input type="text" name="reason" required placeholder="Alasan penolakan (misal: nominal kurang, bukti buram)..." class="w-full px-3 py-2 rounded-xl border border-rose-200 bg-white text-xs">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white font-semibold shrink-0">Kirim Penolakan</button>
                    </form>
                </div>
            @empty
                <div class="p-12 text-center text-xs text-slate-400">
                    Tidak ada data pembayaran.
                </div>
            @endforelse
        </div>

        @if($payments->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection