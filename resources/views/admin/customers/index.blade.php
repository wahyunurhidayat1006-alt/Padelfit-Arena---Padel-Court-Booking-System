@extends('layouts.app')

@section('title', 'Direktori Customer — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Direktori Customer</h1>
            <p class="text-xs text-slate-500 mt-1">Daftar pelanggan terdaftar dan riwayat bermain</p>
        </div>

        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex gap-2 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama/HP/email..." class="px-4 py-2 rounded-2xl border border-slate-200 bg-white">
            <button type="submit" class="px-5 py-2 rounded-2xl bg-slate-900 text-white font-semibold">Cari</button>
        </form>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 uppercase text-[10px]">
                    <th class="p-4 font-bold">Nama Customer</th>
                    <th class="p-4 font-bold">Email</th>
                    <th class="p-4 font-bold">Nomor WhatsApp</th>
                    <th class="p-4 font-bold text-center">Total Reservasi</th>
                    <th class="p-4 font-bold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($customers as $c)
                    <tr class="hover:bg-slate-50/60">
                        <td class="p-4 font-bold text-slate-900">{{ $c->nama_pelanggan }}</td>
                        <td class="p-4 font-mono">{{ $c->email }}</td>
                        <td class="p-4 font-mono">{{ $c->no_hp }}</td>
                        <td class="p-4 text-center font-bold">{{ $c->bookings_count }} sesi</td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                {{ strtoupper($c->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-400">Tidak ada customer ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($customers->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection