@extends('layouts.app')

@section('title', 'Owner Business Intelligence & Financials — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-purple-600 bg-purple-50 px-3 py-1 rounded-full border border-purple-200/60">
                Executive Portal
            </span>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Financial & Business Analytics</h1>
            <p class="text-xs text-slate-500 mt-1">Evaluasi performa finansial, laba/rugi riil, utilisasi 8 lapangan, dan laporan komprehensif</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('owner.reports.index') }}" class="px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition flex items-center gap-2">
                <span>📄 Cetak Laporan Finansial</span>
            </a>
            <a href="{{ route('owner.expenses.index') }}" class="px-5 py-2.5 rounded-full bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold transition flex items-center gap-2 shadow-xs">
                <span>+ Catat Biaya Operasional</span>
            </a>
        </div>
    </div>

    <!-- Period Filter Buttons -->
    <div class="flex items-center gap-2 overflow-x-auto pb-4 mb-8 border-b border-slate-200 text-xs font-semibold">
        <span class="text-slate-400 font-bold uppercase mr-2">Filter Periode:</span>
        <a href="{{ route('owner.dashboard', ['period' => '7days']) }}" class="px-4 py-2 rounded-full {{ $period === '7days' ? 'bg-purple-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">7 Hari Terakhir</a>
        <a href="{{ route('owner.dashboard', ['period' => '30days']) }}" class="px-4 py-2 rounded-full {{ $period === '30days' ? 'bg-purple-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">30 Hari Terakhir</a>
        <a href="{{ route('owner.dashboard', ['period' => '3months']) }}" class="px-4 py-2 rounded-full {{ $period === '3months' ? 'bg-purple-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">3 Bulan</a>
        <a href="{{ route('owner.dashboard', ['period' => '6months']) }}" class="px-4 py-2 rounded-full {{ $period === '6months' ? 'bg-purple-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">6 Bulan</a>
        <a href="{{ route('owner.dashboard', ['period' => '1year']) }}" class="px-4 py-2 rounded-full {{ $period === '1year' ? 'bg-purple-600 text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">1 Tahun</a>
    </div>

    <!-- Executive KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        
        <!-- REVENUE CARD -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Pendapatan Periode Ini</span>
            <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 block font-mono">Rp {{ number_format($revenueThisPeriod, 0, ',', '.') }}</span>
            <div class="flex items-center gap-1.5 mt-2 text-xs font-semibold {{ $revenueGrowth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                <span>{{ $revenueGrowth >= 0 ? '▲ +' . $revenueGrowth . '%' : '▼ ' . $revenueGrowth . '%' }}</span>
                <span class="text-slate-400 font-normal">vs periode sebelumnya (Rp {{ number_format($revenuePrevPeriod, 0, ',', '.') }})</span>
            </div>
        </div>

        <!-- GROSS VS NET -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Gross vs Net Revenue</span>
            <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 block font-mono">Rp {{ number_format($netRevenue, 0, ',', '.') }}</span>
            <span class="text-xs text-slate-500 block mt-1">
                Gross: Rp {{ number_format($grossRevenue, 0, ',', '.') }} &bull; Diskon: -Rp {{ number_format($totalDiscounts, 0, ',', '.') }}
            </span>
        </div>

        <!-- OPERATING EXPENSES -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Total Biaya Operasional</span>
            <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 block font-mono">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</span>
            <a href="{{ route('owner.expenses.index') }}" class="text-xs text-purple-600 font-semibold hover:underline block mt-1">
                Kelola 10 kategori biaya &rarr;
            </a>
        </div>

        <!-- TRUE PROFIT / LOSS -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Net Profit / Loss (Laba Bersih)</span>
            <span class="text-2xl sm:text-3xl font-extrabold block font-mono {{ $profitLoss >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ $profitLoss >= 0 ? '+ Rp ' . number_format($profitLoss, 0, ',', '.') : '- Rp ' . number_format(abs($profitLoss), 0, ',', '.') }}
            </span>
            <span class="text-xs font-semibold block mt-1 {{ $profitLoss >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ $profitLoss >= 0 ? '✓ Kondisi Bisnis Surplus / Laba' : '⚠️ Kondisi Bisnis Defisit / Rugi' }}
            </span>
        </div>

    </div>

    <!-- Revenue Timeline Chart Card -->
    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-xs mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Tren Pendapatan Harian</h3>
                <p class="text-xs text-slate-500">Visualisasi arus kas masuk harian pada periode terpilih</p>
            </div>
            <div class="text-right">
                <span class="text-xs text-slate-400 block">Rata-rata Nilai Reservasi</span>
                <span class="text-sm font-bold text-slate-900 font-mono">
                    Rp {{ $totalBookingsCount > 0 ? number_format(round($netRevenue / $totalBookingsCount), 0, ',', '.') : '0' }}
                </span>
            </div>
        </div>

        <!-- SVG Interactive Line Graph Mockup -->
        <div class="w-full h-56 bg-slate-50 rounded-2xl border border-slate-100 p-4 flex flex-col justify-between">
            <div class="flex-grow flex items-end gap-2 justify-between px-2">
                @php $maxVal = max(1, max($chartData)); @endphp
                @foreach($chartData as $idx => $val)
                    @php $heightPercent = max(5, round(($val / $maxVal) * 100)); @endphp
                    <div class="flex-1 flex flex-col items-center gap-1 group relative">
                        <!-- Tooltip -->
                        <div class="hidden group-hover:block absolute -top-8 bg-slate-900 text-white text-[10px] font-mono px-2 py-1 rounded shadow-md whitespace-nowrap z-10">
                            {{ $chartLabels[$idx] }}: Rp {{ number_format($val, 0, ',', '.') }}
                        </div>
                        <div class="w-full bg-purple-500/80 hover:bg-purple-600 rounded-t-lg transition-all" style="height: {{ $heightPercent }}%;"></div>
                        <span class="text-[9px] text-slate-400 font-mono rotate-45 sm:rotate-0 mt-1">{{ $chartLabels[$idx] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Second Row: Court Utilization & Service Performance -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        
        <!-- COURT UTILIZATION (% Booked Hours / Operating Hours) -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Utilisasi 8 Lapangan Master</h3>
                    <p class="text-xs text-slate-500">Formula: Jam Terpakai / Jam Operasional (14 jam/hari) &times; 100%</p>
                </div>
                <a href="{{ route('owner.utilization') }}" class="text-xs text-purple-600 font-semibold hover:underline">Detail</a>
            </div>

            <div class="space-y-4">
                @foreach($courtUtilization as $item)
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-slate-800">{{ $item['court']->nama_lapangan }} ({{ $item['court']->jenis }})</span>
                            <span class="font-mono text-purple-700">{{ $item['rate'] }}% ({{ $item['booked_hours'] }} Jam)</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $item['rate'] >= 70 ? 'bg-emerald-500' : ($item['rate'] >= 40 ? 'bg-purple-600' : 'bg-slate-300') }}" style="width: {{ $item['rate'] }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- SERVICE & PRODUCT ANALYTICS -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-1">Performa Layanan Tambahan</h3>
            <p class="text-xs text-slate-500 mb-6">Peringkat layanan paling populer berdasarkan volume & kontribusi pendapatan</p>

            <div class="divide-y divide-slate-100 text-xs">
                @forelse($serviceStats as $st)
                    <div class="py-3.5 flex items-center justify-between">
                        <div>
                            <span class="font-bold text-slate-900 block">{{ $st['service']->nama_layanan }}</span>
                            <span class="text-slate-400">Terjual: <b class="text-slate-700">{{ $st['qty'] }} unit</b></span>
                        </div>
                        <div class="text-right">
                            <span class="font-bold font-mono text-slate-900 block">Rp {{ number_format($st['revenue'], 0, ',', '.') }}</span>
                            <span class="text-[10px] text-emerald-600 font-semibold">Pendapatan</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada layanan tambahan terjual pada periode ini.</p>
                @endforelse
            </div>
        </div>

    </div>

    <!-- Third Row: Customer Top Spenders -->
    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-xs">
        <h3 class="text-base font-bold text-slate-900 mb-6">Customer Paling Aktif (Top Spenders)</h3>
        
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-4 text-xs">
            @forelse($topSpenders as $ts)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-bold text-purple-600 uppercase block mb-1">Tier Loyalitas</span>
                    <h4 class="font-bold text-slate-900 text-sm mb-1 truncate">{{ $ts['customer']->nama_pelanggan }}</h4>
                    <p class="text-slate-400 text-[11px] mb-2">{{ $ts['bookings_count'] }} kali booking</p>
                    <div class="text-sm font-extrabold font-mono text-slate-900">
                        Rp {{ number_format($ts['total_spent'], 0, ',', '.') }}
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 col-span-5 text-center py-4">Belum ada data customer belanja.</p>
            @endforelse
        </div>
    </div>

</div>
@endsection