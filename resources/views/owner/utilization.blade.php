@extends('layouts.app')

@section('title', 'Tingkat Utilisasi 8 Lapangan — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8 flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Utilisasi 8 Lapangan Master</h1>
            <p class="text-xs text-slate-500 mt-1">Analisis tingkat keterisian lapangan selama 30 hari terakhir (07:00 — 21:00 WIB)</p>
        </div>
        <a href="{{ route('owner.dashboard') }}" class="text-xs font-semibold text-purple-600 hover:underline">&larr; Kembali ke BI Dashboard</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach($courtUtilization as $u)
            <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="font-mono text-xs font-bold text-slate-400">{{ $u['court']->kode_lapangan }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ strtolower($u['court']->jenis) === 'indoor' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ $u['court']->jenis }}
                        </span>
                    </div>

                    <h3 class="text-xl font-bold text-slate-900 mb-1">{{ $u['court']->nama_lapangan }}</h3>
                    <p class="text-xs text-slate-400 mb-6">{{ $u['court']->catatan }}</p>

                    <div class="text-3xl font-black font-mono text-purple-700 mb-2">
                        {{ $u['rate'] }}%
                    </div>
                    <p class="text-xs text-slate-500 mb-4">
                        {{ $u['booked_hours'] }} jam terpakai dari total {{ $u['available_hours'] }} jam kapasitas operasi.
                    </p>
                </div>

                <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-purple-600" style="width: {{ $u['rate'] }}%;"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection