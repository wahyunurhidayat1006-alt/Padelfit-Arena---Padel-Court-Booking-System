@extends('layouts.app')

@section('title', 'Daftar Akun — PadelFit Arena')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-8 sm:p-10 rounded-3xl shadow-sm border border-slate-200">
        
        <div class="text-center mb-8">
            <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center font-black text-xl mx-auto mb-4 shadow-sm shadow-emerald-600/30">
                P
            </div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Buat Akun Customer</h2>
            <p class="text-xs text-slate-500 mt-1">Daftar cepat dengan nama, email, dan WhatsApp</p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" 
                       name="name" 
                       required 
                       value="{{ old('name') }}" 
                       placeholder="Contoh: Budi Santoso"
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email *</label>
                <input type="email" 
                       name="email" 
                       required 
                       value="{{ old('email') }}" 
                       placeholder="nama@email.com"
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp Aktif *</label>
                <input type="text" 
                       name="no_hp" 
                       required 
                       value="{{ old('no_hp') }}" 
                       placeholder="081234567890"
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi (Min. 6 Karakter) *</label>
                <input type="password" 
                       name="password" 
                       required 
                       placeholder="••••••••"
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi *</label>
                <input type="password" 
                       name="password_confirmation" 
                       required 
                       placeholder="••••••••"
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
            </div>

            <button type="submit" class="w-full mt-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3.5 rounded-full text-sm transition shadow-sm shadow-emerald-600/20">
                Daftar Sekarang
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500">
                Sudah punya akun? 
                <a href="{{ route('login') }}" class="text-emerald-600 font-semibold hover:underline">Masuk di sini</a>
            </p>
        </div>

    </div>
</div>
@endsection