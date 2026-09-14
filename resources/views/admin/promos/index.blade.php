@extends('layouts.app')

@section('title', 'Manajemen Promo — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Manajemen Kupon & Diskon</h1>
            <p class="text-xs text-slate-500 mt-1">Buat kode promo persentase atau potongan nominal tetap</p>
        </div>
        <button onclick="document.getElementById('modal-promo').classList.remove('hidden')" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
            + Buat Promo Baru
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($promos as $promo)
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="font-mono text-sm font-black px-3 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ $promo->code }}
                        </span>
                        <span class="text-xs font-bold {{ $promo->status === 'active' ? 'text-emerald-600' : 'text-slate-400' }}">
                            {{ strtoupper($promo->status) }}
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-1">{{ $promo->name }}</h3>
                    <p class="text-xs text-slate-500 mb-4">
                        Tipe: <span class="font-bold">{{ ucfirst($promo->type) }}</span> ({{ $promo->type === 'percentage' ? $promo->value . '%' : 'Rp ' . number_format($promo->value, 0, ',', '.') }})<br>
                        Min. Transaksi: Rp {{ number_format($promo->minimum_transaction, 0, ',', '.') }}<br>
                        Dipakai: <span class="font-bold text-slate-900">{{ $promo->usage_count }} kali</span> (Limit: {{ $promo->usage_limit ?? 'Unlimited' }})
                    </p>
                </div>

                <form action="{{ route('admin.promos.toggle', $promo->id) }}" method="POST" class="pt-4 border-t border-slate-100">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-xl text-xs font-semibold {{ $promo->status === 'active' ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                        {{ $promo->status === 'active' ? 'Nonaktifkan Promo' : 'Aktifkan Promo' }}
                    </button>
                </form>
            </div>
        @endforeach
    </div>
</div>

<!-- Modal Buat Promo -->
<div id="modal-promo" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white max-w-md w-full rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900 mb-4">Tambah Kode Promo Baru</h3>
        <form action="{{ route('admin.promos.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold mb-1">Kode Kupon *</label>
                <input type="text" name="code" required placeholder="Contoh: MERDEKA50" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono uppercase">
            </div>
            <div>
                <label class="block font-semibold mb-1">Nama Promo *</label>
                <input type="text" name="name" required placeholder="Diskon Spesial Liburan" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold mb-1">Jenis Diskon</label>
                    <select name="type" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                        <option value="percentage">Persentase (%)</option>
                        <option value="fixed">Nominal Tetap (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Nilai *</label>
                    <input type="number" name="value" required placeholder="10 atau 50000" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold mb-1">Minimal Transaksi (Rp)</label>
                <input type="number" name="minimum_transaction" value="100000" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono">
            </div>
            <div>
                <label class="block font-semibold mb-1">Maksimal Diskon (Opsional untuk %)</label>
                <input type="number" name="maximum_discount" placeholder="100000" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono">
            </div>
            <div class="flex justify-end gap-2 pt-4">
                <button type="button" onclick="document.getElementById('modal-promo').classList.add('hidden')" class="px-4 py-2 rounded-full border border-slate-200 font-semibold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-full bg-emerald-600 text-white font-semibold">Simpan Promo</button>
            </div>
        </form>
    </div>
</div>
@endsection