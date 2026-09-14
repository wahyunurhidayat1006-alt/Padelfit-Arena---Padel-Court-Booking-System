@extends('layouts.app')

@section('title', 'Manajemen Booking — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Manajemen Booking</h1>
            <p class="text-xs text-slate-500 mt-1">Cari, filter, verifikasi, dan kelola seluruh reservasi pelanggan</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.calendar') }}" class="px-4 py-2 rounded-full border border-slate-200 text-xs font-semibold hover:bg-slate-50">Kalender Timeline</a>
            <a href="{{ route('admin.checkin.index') }}" class="px-4 py-2 rounded-full bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">Scan Check-in</a>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-xs mb-8">
        <form method="GET" action="{{ route('admin.bookings.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Main</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Lapangan</label>
                <select name="court_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Semua Lapangan (8 Courts)</option>
                    @foreach($courts as $c)
                        <option value="{{ $c->id }}" {{ request('court_id') == $c->id ? 'selected' : '' }}>{{ $c->nama_lapangan }} ({{ $c->jenis }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Status Booking</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Semua Status</option>
                    <option value="Menunggu Pembayaran" {{ request('status') === 'Menunggu Pembayaran' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                    <option value="Menunggu Verifikasi" {{ request('status') === 'Menunggu Verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="Dikonfirmasi" {{ request('status') === 'Dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
                    <option value="Check-in" {{ request('status') === 'Check-in' ? 'selected' : '' }}>Check-in</option>
                    <option value="Selesai" {{ request('status') === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="Batal" {{ request('status') === 'Batal' ? 'selected' : '' }}>Batal</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode/nama..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-white font-semibold shrink-0">Filter</button>
            </div>
        </form>
    </div>

    <!-- Bookings Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 uppercase text-[10px]">
                        <th class="p-4 font-bold">Kode Booking</th>
                        <th class="p-4 font-bold">Customer</th>
                        <th class="p-4 font-bold">Lapangan & Waktu</th>
                        <th class="p-4 font-bold text-right">Grand Total</th>
                        <th class="p-4 font-bold text-right">Outstanding</th>
                        <th class="p-4 font-bold text-center">Status</th>
                        <th class="p-4 font-bold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($bookings as $b)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-4 font-mono font-bold text-slate-900">{{ $b->nomor_booking }}</td>
                            <td class="p-4">
                                <div class="font-bold text-slate-900">{{ $b->customer->nama_pelanggan }}</div>
                                <div class="text-[11px] text-slate-400">{{ $b->customer->no_hp }}</div>
                            </td>
                            <td class="p-4">
                                <div class="font-semibold text-slate-800">{{ $b->court->nama_lapangan }} ({{ $b->court->jenis }})</div>
                                <div class="text-[11px] text-slate-400">{{ $b->tanggal_main->format('d/m/Y') }} &bull; {{ substr($b->jam_mulai, 0, 5) }}-{{ substr($b->jam_selesai, 0, 5) }} WIB</div>
                            </td>
                            <td class="p-4 text-right font-mono font-bold text-slate-900">
                                Rp {{ number_format($b->grand_total, 0, ',', '.') }}
                            </td>
                            <td class="p-4 text-right font-mono font-bold {{ $b->outstanding > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                                {{ $b->outstanding > 0 ? 'Rp ' . number_format($b->outstanding, 0, ',', '.') : 'LUNAS' }}
                            </td>
                            <td class="p-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold 
                                    @if($b->status_booking === 'Dikonfirmasi') bg-emerald-100 text-emerald-800
                                    @elseif($b->status_booking === 'Check-in') bg-blue-100 text-blue-800
                                    @elseif($b->status_booking === 'Selesai') bg-purple-100 text-purple-800
                                    @elseif($b->status_booking === 'Batal') bg-rose-100 text-rose-800
                                    @else bg-amber-100 text-amber-800 @endif">
                                    {{ $b->status_booking }}
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                <a href="{{ route('admin.bookings.show', $b->id) }}" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-[11px] transition">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-400">Tidak ada data booking ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bookings->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $bookings->links() }}
            </div>
        @endif
    </div>
</div>
@endsection