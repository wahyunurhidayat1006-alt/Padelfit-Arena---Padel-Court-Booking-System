@extends('layouts.app')

@section('title', 'Pencatatan Biaya Operasional — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Biaya Operasional Venue</h1>
            <p class="text-xs text-slate-500 mt-1">Pencatatan beban listrik, AC, gaji, sanitasi, dan pemeliharaan untuk kalkulasi laba bersih riil</p>
        </div>
        <button onclick="document.getElementById('modal-expense').classList.remove('hidden')" class="px-5 py-2.5 rounded-full bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold transition">
            + Catat Pengeluaran Baru
        </button>
    </div>

    <!-- Monthly Summary -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs mb-8 flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Pengeluaran Bulan Ini</span>
            <div class="text-2xl sm:text-3xl font-black font-mono text-slate-900 mt-1">Rp {{ number_format($totalThisMonth, 0, ',', '.') }}</div>
        </div>
        <a href="{{ route('owner.reports.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold hover:bg-slate-50">Laporan Laba/Rugi &rarr;</a>
    </div>

    <!-- Expenses Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 uppercase text-[10px]">
                    <th class="p-4 font-bold">Tanggal</th>
                    <th class="p-4 font-bold">Kategori Beban</th>
                    <th class="p-4 font-bold">Deskripsi</th>
                    <th class="p-4 font-bold text-right">Nominal (Rp)</th>
                    <th class="p-4 font-bold text-center">Lampiran</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($expenses as $e)
                    <tr class="hover:bg-slate-50/60">
                        <td class="p-4 font-mono font-bold">{{ $e->date->format('d/m/Y') }}</td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700">
                                {{ $e->category }}
                            </span>
                        </td>
                        <td class="p-4">{{ $e->description }}</td>
                        <td class="p-4 text-right font-mono font-extrabold text-slate-900">Rp {{ number_format($e->amount, 0, ',', '.') }}</td>
                        <td class="p-4 text-center">
                            @if($e->attachment)
                                <a href="{{ Storage::url($e->attachment) }}" target="_blank" class="text-indigo-600 hover:underline font-semibold">Bukti Struk</a>
                            @else
                                <span class="text-slate-300">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-400">Belum ada pengeluaran dicatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($expenses->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Catat Biaya -->
<div id="modal-expense" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white max-w-md w-full rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900 mb-4">Catat Beban Operasional Baru</h3>
        <form action="{{ route('owner.expenses.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold mb-1">Kategori Beban *</label>
                <select name="category" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold mb-1">Tanggal Pengeluaran *</label>
                <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block font-semibold mb-1">Nominal (Rp) *</label>
                <input type="number" name="amount" required placeholder="Contoh: 1500000" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono">
            </div>
            <div>
                <label class="block font-semibold mb-1">Deskripsi Pengeluaran *</label>
                <textarea name="description" required rows="2" placeholder="Jelaskan kebutuhan pengeluaran..." class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
            </div>
            <div>
                <label class="block font-semibold mb-1">Foto Struk / Kwitansi (Opsional)</label>
                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs">
            </div>
            <div class="flex justify-end gap-2 pt-4">
                <button type="button" onclick="document.getElementById('modal-expense').classList.add('hidden')" class="px-4 py-2 rounded-full border border-slate-200 font-semibold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-full bg-purple-600 text-white font-semibold">Simpan Biaya</button>
            </div>
        </form>
    </div>
</div>
@endsection