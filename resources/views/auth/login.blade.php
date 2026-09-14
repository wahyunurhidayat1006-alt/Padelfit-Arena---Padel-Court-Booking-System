@extends('layouts.app')

@section('title', 'Masuk Akun — PadelFit Arena')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-8 sm:p-10 rounded-3xl shadow-sm border border-slate-200">
        
        <div class="text-center mb-8">
            <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center font-black text-xl mx-auto mb-4 shadow-sm shadow-emerald-600/30">
                P
            </div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Masuk ke PadelFit Arena</h2>
            <p class="text-xs text-slate-500 mt-1">Akses dashboard reservasi, invoice, dan status pembayaran</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                <input type="email" 
                       name="email" 
                       required 
                       value="{{ old('email') }}" 
                       placeholder="nama@email.com"
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
            </div>

            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
                </div>
                <input type="password" 
                       name="password" 
                       required 
                       placeholder="••••••••"
                       class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-3.5 rounded-full text-sm transition shadow-sm">
                Masuk Sekarang
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500">
                Belum memiliki akun? 
                <a href="{{ route('register') }}" class="text-emerald-600 font-semibold hover:underline">Daftar Akun Baru</a>
            </p>
            <div class="mt-4 p-3 rounded-xl bg-slate-50 border border-slate-100 text-[11px] text-slate-500 text-left">
                <p class="font-bold text-slate-700 mb-1">Akun Demonstrasi Default:</p>
                <p>&bull; Admin: <code class="font-mono text-slate-800">admin@padelfit.id</code> (pass: <code class="font-mono">password</code>)</p>
                <p>&bull; Owner: <code class="font-mono text-slate-800">owner@padelfit.id</code> (pass: <code class="font-mono">password</code>)</p>
                <p>&bull; Customer: <code class="font-mono text-slate-800">customer@padelfit.id</code> (pass: <code class="font-mono">password</code>)</p>
            </div>
        </div>

    </div>
</div>
@endsection