@extends('layouts.app')

@section('title', 'Galeri Venue — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Manajemen Galeri Venue</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola koleksi foto dokumentasi fasilitas PadelFit Arena</p>
        </div>
        <button onclick="document.getElementById('modal-gallery').classList.remove('hidden')" class="px-5 py-2.5 rounded-full bg-emerald-600 text-white text-xs font-semibold">
            + Tambah Foto Galeri
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($galleries as $gal)
            <div class="bg-white rounded-3xl overflow-hidden border border-slate-200 shadow-xs">
                <div class="h-48 bg-slate-100 relative">
                    <img src="{{ $gal->image_url }}" alt="{{ $gal->title }}" class="w-full h-full object-cover">
                    <span class="absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-slate-900/80 text-white text-[10px] font-bold">
                        {{ $gal->category }}
                    </span>
                </div>
                <div class="p-5">
                    <h4 class="font-bold text-slate-900 text-sm mb-1">{{ $gal->title }}</h4>
                    <p class="text-xs text-slate-500">{{ $gal->description }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div id="modal-gallery" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white max-w-md w-full rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900 mb-4">Tambah Foto Galeri</h3>
        <form action="{{ route('admin.gallery.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold mb-1">Judul Foto *</label>
                <input type="text" name="title" required placeholder="Contoh: Arena Indoor Court 1" class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block font-semibold mb-1">Kategori *</label>
                <select name="category" class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    <option value="Indoor Court">Indoor Court</option>
                    <option value="Outdoor Court">Outdoor Court</option>
                    <option value="Lobby">Lobby</option>
                    <option value="Equipment">Equipment</option>
                    <option value="Café">Café</option>
                    <option value="Parking">Parking</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold mb-1">URL Gambar (CDN/Unsplash) *</label>
                <input type="url" name="image_url" required placeholder="https://images.unsplash.com/..." class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div>
                <label class="block font-semibold mb-1">Deskripsi Singkat</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-4">
                <button type="button" onclick="document.getElementById('modal-gallery').classList.add('hidden')" class="px-4 py-2 rounded-full border border-slate-200 font-semibold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-full bg-emerald-600 text-white font-semibold">Simpan Foto</button>
            </div>
        </form>
    </div>
</div>
@endsection