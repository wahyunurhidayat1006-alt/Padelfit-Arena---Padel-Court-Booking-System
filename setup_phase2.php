<?php

echo "🎨 Memperbaiki Tampilan Landing Page...\n";

$landingPage = '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PadelFit Arena - Premium Padel Club</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 font-sans antialiased selection:bg-emerald-500 selection:text-white">

    <!-- Navbar -->
    <nav class="sticky top-0 z-50 bg-slate-950/90 border-b border-slate-800 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500 flex items-center justify-center text-slate-950 font-black text-xl">P</div>
                <span class="text-xl font-bold tracking-tight text-white">PadelFit <span class="text-emerald-400">Arena</span></span>
            </div>
            <div class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-400">
                <a href="#about" class="hover:text-emerald-400 transition">Tentang Kami</a>
                <a href="#courts" class="hover:text-emerald-400 transition">Lapangan</a>
                <a href="#pricing" class="hover:text-emerald-400 transition">Harga</a>
            </div>
            <div class="flex items-center gap-4">
                <a href="/login" class="text-sm font-semibold text-slate-300 hover:text-white px-4 py-2">Masuk</a>
                <a href="#courts" class="text-sm font-semibold bg-emerald-500 hover:bg-emerald-400 text-slate-950 px-5 py-2.5 rounded-full shadow-lg shadow-emerald-500/20 transition">Booking Sekarang</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="pt-20 pb-16 text-center px-6 max-w-5xl mx-auto">
        <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-semibold uppercase tracking-wider mb-6">
            Lapangan Buka Hari Ini
        </span>
        <h1 class="text-4xl md:text-6xl font-extrabold text-white tracking-tight leading-tight mb-6">
            Main Padel Lebih Mudah & Transparan di <span class="text-emerald-400">PadelFit Arena</span>
        </h1>
        <p class="text-slate-400 text-base md:text-lg max-w-2xl mx-auto mb-8">
            Fasilitas standar internasional, penyewaan raket, bola, hingga coach privat. Pilih slot jam bermain tanpa antre.
        </p>
        <div class="flex justify-center gap-4">
            <a href="#courts" class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold px-8 py-3.5 rounded-full transition">Pilih Lapangan</a>
        </div>
    </section>

    <!-- Lapangan Section -->
    <section id="courts" class="py-16 border-t border-slate-900 bg-slate-900/40">
        <div class="max-w-7xl mx-auto px-6">
            <h2 class="text-2xl md:text-3xl font-bold text-center mb-10 text-white">Daftar Lapangan</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800">
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400">INDOOR</span>
                    <h3 class="text-xl font-bold mt-4 mb-1 text-white">Court 1</h3>
                    <p class="text-slate-400 text-sm mb-4">CRT001 - Karpet sintetis standar pro.</p>
                    <div class="text-lg font-bold text-emerald-400 mb-4">Rp 250.000 <span class="text-xs text-slate-500">/ jam</span></div>
                    <a href="/login" class="block text-center w-full py-2.5 rounded-xl bg-slate-800 hover:bg-emerald-500 hover:text-slate-950 font-semibold text-sm transition">Booking Slot</a>
                </div>
                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800">
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400">INDOOR</span>
                    <h3 class="text-xl font-bold mt-4 mb-1 text-white">Court 2</h3>
                    <p class="text-slate-400 text-sm mb-4">CRT002 - Karpet sintetis standar pro.</p>
                    <div class="text-lg font-bold text-emerald-400 mb-4">Rp 250.000 <span class="text-xs text-slate-500">/ jam</span></div>
                    <a href="/login" class="block text-center w-full py-2.5 rounded-xl bg-slate-800 hover:bg-emerald-500 hover:text-slate-950 font-semibold text-sm transition">Booking Slot</a>
                </div>
                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800">
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-cyan-500/10 text-cyan-400">OUTDOOR</span>
                    <h3 class="text-xl font-bold mt-4 mb-1 text-white">Court 3</h3>
                    <p class="text-slate-400 text-sm mb-4">CRT003 - Pemandangan outdoor segar.</p>
                    <div class="text-lg font-bold text-emerald-400 mb-4">Rp 200.000 <span class="text-xs text-slate-500">/ jam</span></div>
                    <a href="/login" class="block text-center w-full py-2.5 rounded-xl bg-slate-800 hover:bg-emerald-500 hover:text-slate-950 font-semibold text-sm transition">Booking Slot</a>
                </div>
                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800">
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-cyan-500/10 text-cyan-400">OUTDOOR</span>
                    <h3 class="text-xl font-bold mt-4 mb-1 text-white">Court 4</h3>
                    <p class="text-slate-400 text-sm mb-4">CRT004 - Pemandangan outdoor segar.</p>
                    <div class="text-lg font-bold text-emerald-400 mb-4">Rp 200.000 <span class="text-xs text-slate-500">/ jam</span></div>
                    <a href="/login" class="block text-center w-full py-2.5 rounded-xl bg-slate-800 hover:bg-emerald-500 hover:text-slate-950 font-semibold text-sm transition">Booking Slot</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-8 border-t border-slate-900 text-center text-slate-500 text-xs">
        © 2026 PadelFit Arena. All rights reserved.
    </footer>

</body>
</html>';

file_put_contents(__DIR__ . '/resources/views/welcome.blade.php', $landingPage);
echo "✅ File welcome.blade.php berhasil diperbaiki!\n";
