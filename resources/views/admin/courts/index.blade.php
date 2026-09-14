@extends('layouts.app')

@section('title', 'Kelola 8 Lapangan — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Manajemen 8 Lapangan Master</h1>
        <p class="text-xs text-slate-500 mt-1">Kelola status aktif, pemeliharaan (maintenance), dan spesifikasi lapangan</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach($courts as $court)
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ strtolower($court->jenis) === 'indoor' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ $court->jenis }}
                        </span>
                        <span class="font-mono text-xs text-slate-400 font-bold">{{ $court->kode_lapangan }}</span>
                    </div>

                    <h3 class="text-lg font-bold text-slate-900 mb-1">{{ $court->nama_lapangan }}</h3>
                    <p class="text-xs text-slate-500 leading-relaxed mb-4">{{ $court->catatan }}</p>
                </div>

                <form action="{{ route('admin.courts.update', $court->id) }}" method="POST" class="pt-4 border-t border-slate-100 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Status Lapangan</label>
                        <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
                            <option value="aktif" {{ $court->status === 'aktif' ? 'selected' : '' }}>Aktif (Bisa Dibooking)</option>
                            <option value="maintenance" {{ $court->status === 'maintenance' ? 'selected' : '' }}>Maintenance (Pemeliharaan)</option>
                            <option value="nonaktif" {{ $court->status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection