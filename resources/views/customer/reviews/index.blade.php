@extends('layouts.app')

@section('title', 'Ulasan & Testimoni — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
            Kepuasan Pemain
        </span>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Beri Ulasan & Rating</h1>
        <p class="text-xs text-slate-500 mt-1">Bagikan pengalaman bermain Anda setelah sesi booking selesai.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- BOOKINGS AWAITING REVIEW -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-6">Booking Menunggu Ulasan Anda</h3>

            <div class="space-y-6">
                @forelse($completedBookingsWithoutReview as $b)
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono text-xs font-bold text-slate-800">{{ $b->nomor_booking }}</span>
                            <span class="text-xs text-slate-400">{{ $b->tanggal_main->format('d M Y') }}</span>
                        </div>
                        <h4 class="font-bold text-slate-900 text-sm mb-4">{{ $b->court->nama_lapangan }} ({{ $b->court->jenis }})</h4>

                        <form action="{{ route('customer.reviews.store', $b->id) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Rating Bintang (1-5)</label>
                                <select name="rating" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-amber-500">
                                    <option value="5">★★★★★ (5 Bintang - Sangat Puas)</option>
                                    <option value="4">★★★★☆ (4 Bintang - Puas)</option>
                                    <option value="3">★★★☆☆ (3 Bintang - Cukup)</option>
                                    <option value="2">★★☆☆☆ (2 Bintang - Kurang)</option>
                                    <option value="1">★☆☆☆☆ (1 Bintang - Mengecewakan)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Ulasan Anda</label>
                                <textarea name="comment" required rows="3" placeholder="Ceritakan kondisi lapangan, kenyamanan AC, fasilitas, dll..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs"></textarea>
                            </div>
                            <button type="submit" class="w-full py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition">
                                Kirim Ulasan
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-8">Tidak ada sesi bermain selesai yang menunggu ulasan.</p>
                @endforelse
            </div>
        </div>

        <!-- SUBMITTED REVIEWS -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-6">Ulasan yang Telah Anda Berikan</h3>

            <div class="space-y-4">
                @forelse($submittedReviews as $sr)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-slate-900">{{ $sr->court->nama_lapangan }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sr->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $sr->status === 'approved' ? 'Tayang di Web' : 'Menunggu Moderasi' }}
                            </span>
                        </div>
                        <div class="text-amber-400 font-bold mb-1">
                            @for($i = 1; $i <= 5; $i++)
                                <span>{{ $i <= $sr->rating ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <p class="text-slate-600 leading-relaxed italic">&ldquo;{{ $sr->comment }}&rdquo;</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-8">Anda belum pernah memberikan ulasan.</p>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection