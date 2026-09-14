@extends('layouts.app')

@section('title', 'Moderasi Ulasan — PadelFit Arena')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Moderasi Ulasan Customer</h1>
        <p class="text-xs text-slate-500 mt-1">Tinjau ulasan dan rating sebelum ditampilkan di landing page</p>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($reviews as $rev)
                <div class="p-6 flex flex-col sm:flex-row sm:items-start justify-between gap-4 text-xs">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="font-bold text-slate-900 text-sm">{{ $rev->customer->nama_pelanggan }}</span>
                            <span class="text-slate-400 font-mono">({{ $rev->court->nama_lapangan }})</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $rev->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $rev->status }}
                            </span>
                        </div>
                        <div class="text-amber-400 font-bold mb-2">
                            @for($i = 1; $i <= 5; $i++)
                                <span>{{ $i <= $rev->rating ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <p class="text-slate-700 italic leading-relaxed">&ldquo;{{ $rev->comment }}&rdquo;</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if($rev->status !== 'approved')
                            <form action="{{ route('admin.reviews.moderate', $rev->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Tayangkan</button>
                            </form>
                        @endif
                        @if($rev->status !== 'rejected')
                            <form action="{{ route('admin.reviews.moderate', $rev->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 font-semibold hover:bg-rose-100">Sembunyikan</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-xs text-slate-400">Belum ada ulasan customer masuk.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection