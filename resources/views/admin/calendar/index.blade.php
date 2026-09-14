@extends('layouts.app')

@section('title', 'Kalender Timeline 8 Lapangan — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Timeline Kalender 8 Lapangan</h1>
            <p class="text-xs text-slate-500 mt-1">Pantau slot jam bermain 07:00 — 21:00 WIB secara visual</p>
        </div>

        <form method="GET" action="{{ route('admin.calendar') }}" class="flex items-center gap-2">
            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="px-4 py-2 rounded-2xl border border-slate-200 bg-white text-xs font-semibold focus:ring-2 focus:ring-emerald-500">
        </form>
    </div>

    <!-- Visual Legend -->
    <div class="flex items-center gap-6 mb-6 text-xs text-slate-600 bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
        <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-lg bg-slate-100 border border-slate-300 inline-block"></span> Tersedia</span>
        <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-lg bg-emerald-600 inline-block"></span> Dikonfirmasi</span>
        <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-lg bg-amber-500 inline-block"></span> Menunggu Verifikasi</span>
        <span class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-lg bg-blue-600 inline-block"></span> Sedang Bermain (Check-in)</span>
    </div>

    <!-- Timeline Matrix Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-x-auto p-6">
        <div class="min-w-[950px]">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-400 uppercase">
                        <th class="py-3 px-3 w-36">Lapangan</th>
                        @foreach($timeSlots as $slot)
                            <th class="py-3 px-1 text-center font-mono w-14">{{ substr($slot, 0, 5) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($courts as $court)
                        <tr>
                            <td class="py-4 px-3 font-bold text-slate-900 border-r border-slate-100">
                                <div>{{ $court->nama_lapangan }}</div>
                                <span class="text-[10px] font-semibold text-slate-400 uppercase">{{ $court->jenis }}</span>
                            </td>

                            @foreach($timeSlots as $slot)
                                @php
                                    $booked = $matrix[$court->id][$slot] ?? null;
                                @endphp
                                <td class="p-1 text-center">
                                    @if($booked)
                                        <a href="{{ route('admin.bookings.show', $booked->id) }}" 
                                           title="{{ $booked->nomor_booking }} - {{ $booked->customer->nama_pelanggan }}"
                                           class="block w-full h-10 rounded-xl text-[10px] font-bold text-white transition flex flex-col items-center justify-center 
                                           @if($booked->status_booking === 'Dikonfirmasi') bg-emerald-600 hover:bg-emerald-700
                                           @elseif($booked->status_booking === 'Check-in') bg-blue-600 hover:bg-blue-700
                                           @else bg-amber-500 hover:bg-amber-600 @endif">
                                            <span>Booked</span>
                                        </a>
                                    @else
                                        <div class="w-full h-10 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center text-[10px] text-slate-400 font-medium">
                                            -
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection