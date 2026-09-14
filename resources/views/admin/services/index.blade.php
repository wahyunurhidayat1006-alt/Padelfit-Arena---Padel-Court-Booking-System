@extends('layouts.app')

@section('title', 'Kelola Layanan Master — PadelFit Arena')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Kelola Layanan & Peralatan</h1>
        <p class="text-xs text-slate-500 mt-1">Kelola harga dan ketersediaan 4 layanan master</p>
    </div>

    <div class="space-y-4">
        @foreach($services as $svc)
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="font-mono text-xs text-slate-400 font-bold uppercase">{{ $svc->kode_layanan }}</span>
                    <h3 class="text-base font-bold text-slate-900">{{ $svc->nama_layanan }}</h3>
                    <span class="text-xs text-slate-400">Kategori: {{ $svc->kategori }}</span>
                </div>

                <form action="{{ route('admin.services.update', $svc->id) }}" method="POST" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="hidden" name="nama_layanan" value="{{ $svc->nama_layanan }}">
                    <div>
                        <label class="block text-[10px] text-slate-400 font-bold mb-0.5">Tarif Satuan (Rp)</label>
                        <input type="number" name="harga" value="{{ $svc->harga }}" class="w-32 px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 font-bold mb-0.5">Status</label>
                        <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                            <option value="aktif" {{ $svc->status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ $svc->status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                    <button type="submit" class="self-end px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition">
                        Update
                    </button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection