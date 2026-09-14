@extends('layouts.app')

@section('title', 'Laporan Laba / Rugi & Finansial — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 no-print">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Laporan Finansial Laba / Rugi</h1>
            <p class="text-xs text-slate-500 mt-1">Laporan resmi arus kas masuk, pengeluaran operasional, dan hasil bersih</p>
        </div>

        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="px-5 py-2 rounded-full bg-emerald-600 text-white text-xs font-semibold">
                🖨️ Cetak / Unduh PDF
            </button>
            <a href="{{ route('owner.dashboard') }}" class="px-4 py-2 rounded-full border border-slate-200 text-xs font-semibold hover:bg-slate-50">
                Dashboard BI
            </a>
        </div>
    </div>

    <!-- Date Filter (Hidden on print) -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-xs mb-8 no-print">
        <form method="GET" action="{{ route('owner.reports.index') }}" class="flex flex-wrap items-center gap-4 text-xs font-semibold">
            <span>Filter Tanggal:</span>
            <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            <span>sampai</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-white">Tampilkan Laporan</button>
        </form>
    </div>

    <!-- Financial Statement Document Container -->
    <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-200 shadow-sm print:border-none print:shadow-none print:p-0">
        
        <!-- Header -->
        <div class="border-b border-slate-200 pb-6 mb-8 flex justify-between items-start">
            <div>
                <h2 class="text-2xl font-black text-slate-900">PADELFIT ARENA INDONESIA</h2>
                <p class="text-xs text-slate-500 mt-1">{{ config('padelfit.address') }}</p>
                <p class="text-xs text-slate-500">Periode Laporan: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} — {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
            </div>
            <div class="text-right">
                <span class="text-xs uppercase font-bold text-slate-400 block">Laporan Eksekutif</span>
                <span class="text-sm font-bold text-slate-900 block font-mono">Diterbitkan: {{ now()->translatedFormat('d/m/Y H:i') }} WIB</span>
            </div>
        </div>

        <!-- Profit/Loss Financial Breakdown -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-10 text-center">
            <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Total Pendapatan (Gross)</span>
                <span class="text-2xl font-black font-mono text-slate-900">Rp {{ number_format($grossRevenue, 0, ',', '.') }}</span>
            </div>
            <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block mb-1">Total Beban Operasional</span>
                <span class="text-2xl font-black font-mono text-slate-900">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</span>
            </div>
            <div class="p-6 rounded-2xl border {{ $netProfit >= 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                <span class="text-xs font-bold uppercase tracking-wider block mb-1">Laba / Rugi Bersih (Net Profit)</span>
                <span class="text-2xl font-black font-mono">
                    {{ $netProfit >= 0 ? '+ Rp ' . number_format($netProfit, 0, ',', '.') : '- Rp ' . number_format(abs($netProfit), 0, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- Details Tables -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 text-xs">
            <div>
                <h4 class="font-bold text-slate-900 mb-3 uppercase tracking-wider text-[11px]">Rincian Transaksi Pembayaran Masuk</h4>
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto pr-2">
                    @forelse($payments as $pm)
                        <div class="py-2.5 flex justify-between">
                            <div>
                                <span class="font-bold text-slate-800 block">{{ $pm->nomor_pembayaran }} ({{ $pm->jenis_pembayaran }})</span>
                                <span class="text-slate-400">{{ $pm->booking->customer->nama_pelanggan }} &bull; {{ $pm->booking->court->nama_lapangan }}</span>
                            </div>
                            <span class="font-mono font-bold text-slate-900">Rp {{ number_format($pm->jumlah_bayar, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-slate-400 text-center">Tidak ada transaksi pada periode ini.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <h4 class="font-bold text-slate-900 mb-3 uppercase tracking-wider text-[11px]">Rincian Pengeluaran Operasional</h4>
                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto pr-2">
                    @forelse($expenses as $ex)
                        <div class="py-2.5 flex justify-between">
                            <div>
                                <span class="font-bold text-slate-800 block">{{ $ex->category }}</span>
                                <span class="text-slate-400">{{ $ex->description }} ({{ $ex->date->format('d/m/Y') }})</span>
                            </div>
                            <span class="font-mono font-bold text-slate-900">Rp {{ number_format($ex->amount, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-slate-400 text-center">Tidak ada pengeluaran pada periode ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>
</div>
@endsection