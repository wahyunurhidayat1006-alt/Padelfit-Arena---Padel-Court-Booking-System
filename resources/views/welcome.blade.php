@extends('layouts.app')

@section('title', 'PadelFit Arena — Modern Padel Club & Academy Jakarta')

@section('content')

    <!-- 1. HERO SECTION -->
    <section class="relative overflow-hidden pt-12 pb-24 lg:pt-20 lg:pb-32">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-4xl mx-auto">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-50 border border-emerald-200/60 text-emerald-800 text-xs font-semibold uppercase tracking-wider mb-8 shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>8 Lapangan Siap Pakai &bull; Buka 07:00 — 21:00 WIB</span>
                </div>

                <h1 class="text-4xl sm:text-6xl lg:text-7xl font-extrabold text-slate-900 tracking-tight leading-[1.1] mb-8">
                    Rasakan Pengalaman Main Padel Kelas Dunia di <span class="text-emerald-600">PadelFit Arena.</span>
                </h1>

                <p class="text-lg sm:text-xl text-slate-600 leading-relaxed max-w-2xl mx-auto mb-10">
                    Klub padel premium dengan 8 lapangan standar turnamen internasional (Indoor AC & Outdoor Panoramic Glass), sistem booking real-time tanpa antre, dan fasilitas terpadu.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('booking.index') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-base px-8 py-4 rounded-full shadow-lg shadow-emerald-600/25 transition-all hover:scale-[1.02]">
                        <span>Booking Jadwal Sekarang</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                    <a href="#courts" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-base px-8 py-4 rounded-full border border-slate-200 transition">
                        <span>Lihat 8 Lapangan</span>
                    </a>
                </div>

                <!-- Trust Badges -->
                <div class="mt-14 pt-10 border-t border-slate-200/80 grid grid-cols-2 sm:grid-cols-4 gap-6 text-left">
                    <div class="p-4 rounded-2xl bg-white border border-slate-100 shadow-xs">
                        <div class="text-2xl font-bold text-slate-900">8 Courts</div>
                        <div class="text-xs text-slate-500 mt-0.5">4 Indoor AC & 4 Outdoor Glass</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-100 shadow-xs">
                        <div class="text-2xl font-bold text-slate-900">50% DP</div>
                        <div class="text-xs text-slate-500 mt-0.5">Fleksibel & Otomatis Terverifikasi</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-100 shadow-xs">
                        <div class="text-2xl font-bold text-slate-900">100% Anti Collision</div>
                        <div class="text-xs text-slate-500 mt-0.5">Sistem Anti-Double Booking</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-white border border-slate-100 shadow-xs">
                        <div class="text-2xl font-bold text-slate-900">WPT Standard</div>
                        <div class="text-xs text-slate-500 mt-0.5">Karpet & Kaca Monofilamen Pro</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. ALL 8 COURTS SECTION -->
    <section id="courts" class="py-20 bg-white border-y border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                    Master Lapangan
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-4">
                    8 Padel Courts Berstandar Internasional
                </h2>
                <p class="text-slate-600 text-base">
                    Pilih lapangan Indoor dengan Full AC dingin atau Outdoor Panoramic Glass dengan pemandangan terbuka.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($courts as $court)
                    @php
                        $isIndoor = strtolower($court->jenis) === 'indoor';
                        $basePrice = $isIndoor ? 150000 : 120000;
                        $peakPrice = $isIndoor ? 220000 : 180000;
                        $typeLabel = $isIndoor ? 'Indoor AC' : 'Outdoor Panoramic Glass';
                    @endphp
                    <div class="bg-slate-50 rounded-3xl p-6 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all flex flex-col justify-between group">
                        <div>
                            <!-- Type & Code Badge -->
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold tracking-wider uppercase {{ $isIndoor ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/60' : 'bg-amber-50 text-amber-700 border border-amber-200/60' }}">
                                    {{ $court->jenis }}
                                </span>
                                <span class="text-xs font-semibold text-slate-400 font-mono">
                                    {{ $court->kode_lapangan }}
                                </span>
                            </div>

                            <!-- Court Image Thumbnail -->
                            <div class="w-full h-44 rounded-2xl overflow-hidden mb-5 bg-slate-200 relative">
                                <img src="{{ $isIndoor ? 'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?auto=format&fit=crop&w=600&q=80' : 'https://images.unsplash.com/photo-1622279457486-62dcc4a431d6?auto=format&fit=crop&w=600&q=80' }}" 
                                     alt="{{ $court->nama_lapangan }}" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <div class="absolute bottom-2 left-2 bg-slate-900/80 backdrop-blur-xs text-white text-[11px] font-medium px-2.5 py-1 rounded-lg">
                                    {{ $typeLabel }}
                                </div>
                            </div>

                            <h3 class="text-xl font-bold text-slate-900 mb-2">
                                {{ $court->nama_lapangan }}
                            </h3>

                            <p class="text-xs text-slate-500 leading-relaxed mb-6">
                                {{ $court->catatan ?? 'Karpet sintetis monofilamen standar WPT, kaca tempered anti-pecah, lampu LED anti-glare.' }}
                            </p>
                        </div>

                        <div>
                            <div class="border-t border-slate-200/80 pt-4 mb-4">
                                <div class="flex items-baseline justify-between">
                                    <span class="text-xs text-slate-500">Mulai dari</span>
                                    <div class="text-right">
                                        <span class="text-lg font-extrabold text-emerald-600">Rp {{ number_format($basePrice, 0, ',', '.') }}</span>
                                        <span class="text-[11px] text-slate-400">/ jam</span>
                                    </div>
                                </div>
                                <div class="text-[11px] text-slate-400 text-right mt-0.5">
                                    Peak hour: Rp {{ number_format($peakPrice, 0, ',', '.') }}/jam
                                </div>
                            </div>

                            <a href="{{ route('booking.index', ['court_id' => $court->id]) }}" 
                               class="w-full text-center block py-3 rounded-2xl bg-white hover:bg-emerald-600 hover:text-white border border-slate-200 text-slate-800 font-semibold text-sm transition shadow-xs">
                                Booking Lapangan Ini
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 3. ADDITIONAL SERVICES SECTION -->
    <section id="services" class="py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                    Layanan Terpadu
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-4">
                    Peralatan & Layanan Tambahan Lengkap
                </h2>
                <p class="text-slate-600 text-base">
                    Cukup bawa sepatu olahraga Anda. Raket pro, bola turnamen, pelatih privat, hingga hidangan segar tersedia langsung di arena.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($services as $svc)
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs hover:shadow-sm transition">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xl mb-5">
                            @if(str_contains(strtolower($svc->nama_layanan), 'raket')) 🎾
                            @elseif(str_contains(strtolower($svc->nama_layanan), 'bola')) 🟡
                            @elseif(str_contains(strtolower($svc->nama_layanan), 'coach') || str_contains(strtolower($svc->nama_layanan), 'pelatih')) 🏅
                            @else 💧 @endif
                        </div>
                        <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-1 font-mono">
                            {{ $svc->kode_layanan }}
                        </span>
                        <h3 class="text-lg font-bold text-slate-900 mb-2">
                            {{ $svc->nama_layanan }}
                        </h3>
                        <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                            Tersedia langsung saat Anda bermain. Dapat ditambahkan dengan mudah saat booking lapangan.
                        </p>
                        <div class="border-t border-slate-100 pt-4 flex items-center justify-between">
                            <span class="text-xs text-slate-500">Tarif</span>
                            <span class="text-base font-bold text-slate-900">
                                Rp {{ number_format($svc->harga, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 4. ACTIVE PROMOS SECTION -->
    @if($promos->count() > 0)
    <section class="py-16 bg-white border-y border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-10">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                        Penawaran Khusus
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-2">
                        Promo & Kupon Diskon Aktif
                    </h2>
                </div>
                <p class="text-xs text-slate-500 mt-2 md:mt-0">Masukkan kode promo saat checkout booking untuk potongan instan.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($promos as $promo)
                    <div class="bg-gradient-to-br from-emerald-50/70 to-slate-50 rounded-3xl p-6 border border-emerald-200/80 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-600 text-white font-mono tracking-wider">
                                    {{ $promo->code }}
                                </span>
                                <span class="text-xs font-semibold text-emerald-700">
                                    {{ $promo->type === 'percentage' ? $promo->value . '% OFF' : 'HEMAT Rp ' . number_format($promo->value, 0, ',', '.') }}
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 mb-1">{{ $promo->name }}</h3>
                            <p class="text-xs text-slate-500 mb-4">
                                Min. transaksi Rp {{ number_format($promo->minimum_transaction, 0, ',', '.') }}
                                @if($promo->maximum_discount) &bull; Maks. diskon Rp {{ number_format($promo->maximum_discount, 0, ',', '.') }} @endif
                            </p>
                        </div>
                        <div class="border-t border-emerald-100 pt-3 flex items-center justify-between text-xs text-slate-500">
                            <span>Berlaku s.d {{ $promo->end_date ? $promo->end_date->translatedFormat('d M Y') : 'Seterusnya' }}</span>
                            <a href="{{ route('booking.index') }}" class="text-emerald-700 font-bold hover:underline">Gunakan &rarr;</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- 5. ABOUT US SECTION -->
    <section id="about" class="py-24 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                        Tentang Kami
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-6">
                        PadelFit Arena: Pusat Padel Terbesar & Termodern di Jakarta
                    </h2>
                    <div class="space-y-4 text-slate-600 text-sm sm:text-base leading-relaxed">
                        <p>
                            PadelFit Arena didirikan dengan visi menghadirkan ekosistem olahraga padel terlengkap dan berkualitas tanpa kompromi di Indonesia. Kami menggabungkan fasilitas berstandar World Padel Tour (WPT) dengan kenyamanan hospitality bintang lima.
                        </p>
                        <p>
                            Venue kami mengusung konsep ramah pemula sekaligus kompetitif untuk atlet profesional. Terdiri dari 4 lapangan indoor berpendingin udara (AC) bebas cuaca hujan/panas dan 4 lapangan outdoor dengan dinding kaca tempered panoramik 12mm yang memberikan sudut pandang spektakuler.
                        </p>
                    </div>

                    <!-- Vision & Mission -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-8">
                        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                            <h4 class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Visi Kami
                            </h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Menjadi arena padel rujukan utama di Asia Tenggara yang melahirkan komunitas sehat dan bibit atlet padel berprestasi.
                            </p>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                            <h4 class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Misi Kami
                            </h4>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Memberikan akses bermain padel yang transparan, mudah diakses melalui teknologi digital modern, dan fasilitas terawat sempurna.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-4">
                        <div class="rounded-3xl overflow-hidden shadow-md h-56 bg-slate-200">
                            <img src="https://images.unsplash.com/photo-1554068865-24cecd4e34b8?auto=format&fit=crop&w=600&q=80" alt="Indoor Court" class="w-full h-full object-cover">
                        </div>
                        <div class="rounded-3xl overflow-hidden shadow-md h-40 bg-slate-200">
                            <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=600&q=80" alt="Lounge" class="w-full h-full object-cover">
                        </div>
                    </div>
                    <div class="space-y-4 pt-8">
                        <div class="rounded-3xl overflow-hidden shadow-md h-40 bg-slate-200">
                            <img src="https://images.unsplash.com/photo-1587280501635-68a0e82cd5ff?auto=format&fit=crop&w=600&q=80" alt="Equipment" class="w-full h-full object-cover">
                        </div>
                        <div class="rounded-3xl overflow-hidden shadow-md h-56 bg-slate-200">
                            <img src="https://images.unsplash.com/photo-1622279457486-62dcc4a431d6?auto=format&fit=crop&w=600&q=80" alt="Outdoor Court" class="w-full h-full object-cover">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. FACILITIES SECTION -->
    <section id="facilities" class="py-20 bg-white border-y border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                    Fasilitas Lengkap
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-4">
                    Kenyamanan Eksekutif untuk Setiap Pemain
                </h2>
                <p class="text-slate-600 text-base">
                    Seluruh fasilitas dirancang higienis, aman, dan modern untuk mendukung kenyamanan sebelum, saat, dan sesudah sesi bermain Anda.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($facilities as $fac)
                    <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200/80 shadow-xs hover:border-slate-300 transition flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 text-emerald-600 flex items-center justify-center text-xl shrink-0 shadow-xs">
                            ✓
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900 mb-1">{{ $fac['title'] }}</h3>
                            <p class="text-xs text-slate-500 leading-relaxed">{{ $fac['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 7. GALLERY SECTION -->
    <section class="py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                    Dokumentasi Venue
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-4">
                    Galeri PadelFit Arena
                </h2>
                <p class="text-slate-600 text-base">
                    Jelajahi keindahan arsitektur lapangan, fasilitas pro shop, dan suasana lounge kami.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($galleries as $gal)
                    <div class="group relative rounded-3xl overflow-hidden shadow-xs border border-slate-200 bg-white h-64">
                        <img src="{{ $gal->image_url }}" alt="{{ $gal->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent flex flex-col justify-end p-6 text-white">
                            <span class="text-[10px] uppercase font-bold tracking-wider px-2.5 py-0.5 rounded-full bg-emerald-600/90 w-max mb-1">
                                {{ $gal->category }}
                            </span>
                            <h4 class="font-bold text-base leading-snug">{{ $gal->title }}</h4>
                            @if($gal->description)
                                <p class="text-xs text-slate-300 mt-1 line-clamp-1">{{ $gal->description }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 8. REVIEWS / TESTIMONIALS SECTION -->
    @if($reviews->count() > 0)
    <section class="py-20 bg-white border-y border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                    Suara Komunitas
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-4">
                    Apa Kata Pemain PadelFit Arena?
                </h2>
                <p class="text-slate-600 text-base">
                    Ulasan otentik dari para member dan pemain yang telah merasakan kualitas lapangan kami.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($reviews as $rev)
                    <div class="bg-slate-50 p-6 rounded-3xl border border-slate-200 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-1 text-amber-400 mb-3 text-sm">
                                @for($i = 1; $i <= 5; $i++)
                                    <span>{{ $i <= $rev->rating ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                            <p class="text-slate-700 text-xs sm:text-sm leading-relaxed mb-4 italic">
                                &ldquo;{{ $rev->comment }}&rdquo;
                            </p>
                        </div>
                        <div class="border-t border-slate-200 pt-3 flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-900">{{ $rev->customer->nama_pelanggan }}</span>
                            <span class="text-slate-400 font-medium">{{ $rev->court->nama_lapangan }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- 9. FAQ SECTION -->
    <section id="faq" class="py-20 bg-slate-50">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                    Bantuan & Informasi
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-4">
                    Pertanyaan yang Sering Diajukan (FAQ)
                </h2>
                <p class="text-slate-600 text-base">
                    Semua jawaban seputar booking, sistem pembayaran, dan kebijakan bermain.
                </p>
            </div>

            <div class="space-y-4">
                @foreach($faqs as $faq)
                    <details class="group bg-white rounded-2xl border border-slate-200 p-5 transition shadow-xs">
                        <summary class="flex justify-between items-center font-bold text-slate-900 text-sm sm:text-base cursor-pointer list-none">
                            <span>{{ $faq['q'] }}</span>
                            <span class="transition group-open:rotate-180 text-emerald-600 font-bold ml-4">▼</span>
                        </summary>
                        <p class="text-slate-600 text-xs sm:text-sm leading-relaxed mt-4 pt-3 border-t border-slate-100">
                            {{ $faq['a'] }}
                        </p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 10. LOCATION & MAPS SECTION -->
    <section id="contact" class="py-20 bg-white border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
                        Lokasi Strategis
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-3 mb-6">
                        Kunjungi PadelFit Arena Jakarta
                    </h2>
                    <p class="text-slate-600 text-base leading-relaxed mb-8">
                        Berlokasi di pusat Jakarta Selatan yang strategis, mudah diakses dari tol JORR maupun transportasi umum, dengan area parkir kendaraan luas dan aman.
                    </p>

                    <div class="space-y-4 text-sm text-slate-700">
                        <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <span class="text-xl">📍</span>
                            <div>
                                <h4 class="font-bold text-slate-900">Alamat Lengkap</h4>
                                <p class="text-xs text-slate-500 mt-0.5">{{ config('padelfit.address') }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <span class="text-xl">⏰</span>
                            <div>
                                <h4 class="font-bold text-slate-900">Jam Operasional</h4>
                                <p class="text-xs text-slate-500 mt-0.5">{{ config('padelfit.operating_hours.display') }} (Setiap Hari)</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <span class="text-xl">💬</span>
                            <div>
                                <h4 class="font-bold text-slate-900">Hubungi Kami (WhatsApp & Email)</h4>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    WhatsApp: +{{ config('padelfit.whatsapp_admin') }} &bull; Email: {{ config('padelfit.email') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex gap-4">
                        <a href="https://wa.me/{{ config('padelfit.whatsapp_admin') }}?text=Halo%20Admin%20PadelFit%20Arena%2C%20saya%20ingin%20bertanya%20seputar%20lapangan" 
                           target="_blank"
                           class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-sm px-6 py-3 rounded-full transition shadow-sm shadow-emerald-600/20">
                            <span>Hubungi Admin WhatsApp</span>
                        </a>
                        <a href="{{ config('padelfit.google_maps_url') }}" 
                           target="_blank"
                           class="inline-flex items-center gap-2 bg-white hover:bg-slate-100 text-slate-800 font-medium text-sm px-6 py-3 rounded-full border border-slate-200 transition">
                            <span>Buka di Google Maps &rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Google Maps Mockup Frame -->
                <div class="rounded-3xl overflow-hidden border border-slate-200 shadow-md bg-slate-100 h-96 relative flex items-center justify-center text-center p-6">
                    <div class="space-y-3">
                        <div class="w-14 h-14 rounded-full bg-emerald-600 text-white flex items-center justify-center text-2xl mx-auto shadow-lg shadow-emerald-600/30 animate-bounce">
                            📍
                        </div>
                        <h4 class="font-bold text-slate-900 text-lg">PadelFit Arena Jakarta</h4>
                        <p class="text-xs text-slate-500 max-w-xs mx-auto">{{ config('padelfit.address') }}</p>
                        <a href="{{ config('padelfit.google_maps_url') }}" target="_blank" class="inline-block px-5 py-2.5 rounded-full bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                            Navigasi Arah Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection