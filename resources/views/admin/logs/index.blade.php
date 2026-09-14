@extends('layouts.app')

@section('title', 'Activity Audit Logs — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Audit Logs & Aktivitas Sistem</h1>
        <p class="text-xs text-slate-500 mt-1">Pencatatan riwayat aksi administratif dan customer secara transparan dan tidak dapat diedit</p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 uppercase text-[10px]">
                    <th class="p-4 font-bold">Waktu</th>
                    <th class="p-4 font-bold">Pengguna</th>
                    <th class="p-4 font-bold">Aktivitas</th>
                    <th class="p-4 font-bold">Modul</th>
                    <th class="p-4 font-bold font-mono">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/60">
                        <td class="p-4 font-mono text-slate-500">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="p-4 font-bold text-slate-900">{{ $log->user ? $log->user->name : 'Sistem / Anonim' }}</td>
                        <td class="p-4">{{ $log->aktivitas }}</td>
                        <td class="p-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800">
                                {{ $log->modul }}
                            </span>
                        </td>
                        <td class="p-4 font-mono text-slate-400">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-400">Belum ada aktivitas tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($logs->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection