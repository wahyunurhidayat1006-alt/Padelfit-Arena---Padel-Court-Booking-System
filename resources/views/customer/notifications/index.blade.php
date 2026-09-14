@extends('layouts.app')

@section('title', 'Notifikasi — PadelFit Arena')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
            Pusat Pesan
        </span>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Notifikasi Akun</h1>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($notifications as $notif)
                <div class="p-6 flex items-start gap-4 {{ $notif->is_read ? 'bg-white' : 'bg-emerald-50/30' }}">
                    <div class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base shrink-0 font-bold">
                        🔔
                    </div>
                    <div class="flex-grow">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <h4 class="text-sm font-bold text-slate-900">{{ $notif->title }}</h4>
                            <span class="text-[11px] text-slate-400">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $notif->message }}</p>
                        @if($notif->link)
                            <a href="{{ $notif->link }}" class="inline-block mt-2 text-xs font-bold text-emerald-600 hover:underline">
                                Buka Tautan &rarr;
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-xs text-slate-400">
                    Belum ada notifikasi untuk Anda.
                </div>
            @endforelse
        </div>

        @if($notifications->hasPages())
            <div class="p-6 border-t border-slate-100">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection