@extends('layouts.app')

@section('title', 'Daftar Invoice — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
            Faktur Resmi
        </span>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Invoice Saya</h1>
        <p class="text-xs text-slate-500 mt-1">Daftar tanda bukti pembayaran resmi untuk setiap transaksi terverifikasi.</p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($invoices as $inv)
                <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="font-mono font-bold text-sm text-slate-900">{{ $inv->nomor_invoice }}</span>
                            <span class="text-xs text-slate-400">Ref: {{ $inv->booking->nomor_booking }}</span>
                        </div>
                        <p class="text-xs text-slate-500">
                            {{ $inv->booking->court->nama_lapangan }} &bull; Main: {{ $inv->booking->tanggal_main->format('d M Y') }} ({{ substr($inv->booking->jam_mulai, 0, 5) }} WIB)
                        </p>
                    </div>

                    <div class="flex items-center gap-6">
                        <div class="text-right">
                            <span class="text-xs text-slate-400 block">Total Faktur</span>
                            <span class="text-base font-extrabold text-slate-900">Rp {{ number_format($inv->total_bayar, 0, ',', '.') }}</span>
                        </div>
                        <a href="{{ route('customer.invoices.show', $inv->id) }}" target="_blank" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition">
                            Buka Faktur &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-xs text-slate-400">
                    Belum ada invoice yang diterbitkan. Invoice akan terbit otomatis saat pembayaran Anda diverifikasi Admin.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection