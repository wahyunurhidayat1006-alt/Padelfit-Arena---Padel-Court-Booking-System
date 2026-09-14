@extends('layouts.app')

@section('title', 'Profil Akun — PadelFit Arena')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-8">
        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
            Pengaturan Akun
        </span>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Profil Saya</h1>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        
        <!-- EDIT PROFILE INFO -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-6">Informasi Pribadi</h3>

            <form action="{{ route('customer.profile.update') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required value="{{ $user->name }}" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email (Akun)</label>
                    <input type="email" disabled value="{{ $user->email }}" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-100 text-slate-500 text-xs cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp Aktif *</label>
                    <input type="text" name="no_hp" required value="{{ $customer->no_hp }}" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap (Tersimpan di Profil)</label>
                    <textarea name="alamat" rows="3" placeholder="Jl. Contoh No. 123, Jakarta..." class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs focus:ring-2 focus:ring-emerald-500">{{ $customer->alamat }}</textarea>
                </div>
                <button type="submit" class="w-full py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition">
                    Simpan Perubahan
                </button>
            </form>
        </div>

        <!-- CHANGE PASSWORD -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
            <h3 class="text-base font-bold text-slate-900 mb-6">Ubah Kata Sandi</h3>

            <form action="{{ route('customer.profile.password') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini *</label>
                    <input type="password" name="current_password" required placeholder="••••••••" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru (Min. 6 Karakter) *</label>
                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru *</label>
                    <input type="password" name="password_confirmation" required placeholder="••••••••" class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs focus:ring-2 focus:ring-emerald-500">
                </div>
                <button type="submit" class="w-full py-3 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition">
                    Perbarui Kata Sandi
                </button>
            </form>
        </div>

    </div>
</div>
@endsection