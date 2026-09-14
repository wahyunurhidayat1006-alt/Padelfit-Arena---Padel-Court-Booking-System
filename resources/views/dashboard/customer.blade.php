@extends('layouts.app')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold tracking-tight">Halo, {{ $user->name }}.</h1>
        <form action="{{ route('logout') }}" method="POST">@csrf <button type="submit" class="text-red-500 font-medium">Keluar</button></form>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-8 rounded-[2rem] shadow-sm border border-gray-100 md:col-span-2">
            <h3 class="text-xl font-semibold mb-4">Jadwal Mendatang</h3>
            <div class="bg-appleGray p-6 rounded-2xl flex items-center justify-between">
                <div><p class="text-gray-500 text-sm">Belum ada booking.</p></div>
                <a href="{{ route('booking.index') }}" class="bg-black text-white px-5 py-2 rounded-full text-sm">Pesan Sekarang</a>
            </div>
        </div>
        <div class="bg-black text-white p-8 rounded-[2rem] shadow-lg">
            <h3 class="text-xl font-semibold mb-2">PadelFit Pro</h3>
            <p class="text-gray-400 text-sm mb-6">Status Member: Aktif</p>
        </div>
    </div>
</div>
@endsection