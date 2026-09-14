@extends('layouts.app')

@section('title', 'Booking Lapangan Padel — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Header -->
    <div class="mb-10 text-center sm:text-left">
        <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60">
            Reservasi Real-Time
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mt-2">
            Pesan Lapangan Padel
        </h1>
        <p class="text-slate-500 text-sm mt-1">
            Jam operasional: 07:00 — 21:00 WIB. Down Payment (DP) 50% di muka. Bebas bentrok slot.
        </p>
    </div>

    <!-- Booking Form & Price Calculator Grid -->
    <form action="{{ route('booking.store') }}" method="POST" id="form-booking">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- LEFT COLUMN: Steps (8 Cols) -->
            <div class="lg:col-span-8 space-y-6">
                
                <!-- STEP 1: PILIH TANGGAL -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                            1
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Pilih Tanggal Bermain</h3>
                            <p class="text-xs text-slate-500">Pilih hari untuk melihat ketersediaan slot 8 lapangan</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <div class="w-full sm:w-72">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                            <input type="date" 
                                   name="tanggal_main" 
                                   id="tanggal_main" 
                                   value="{{ $selectedDate }}" 
                                   min="{{ date('Y-m-d') }}"
                                   onchange="window.location.href = '{{ route('booking.index') }}?date=' + this.value + '&court_id=' + document.getElementById('court_id').value"
                                   class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-hidden text-sm font-medium">
                        </div>
                        <div class="text-xs text-slate-500 sm:pt-5">
                            Menampilkan jadwal untuk: <span class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('l, d F Y') }}</span>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: PILIH LAPANGAN (8 COURTS) -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                            2
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Pilih Lapangan</h3>
                            <p class="text-xs text-slate-500">Tersedia 4 Indoor AC & 4 Outdoor Panoramic Glass</p>
                        </div>
                    </div>

                    <input type="hidden" name="court_id" id="court_id" value="{{ $selectedCourtId }}">

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($courts as $court)
                            @php
                                $isIndoor = strtolower($court->jenis) === 'indoor';
                                $isSelected = $court->id == $selectedCourtId;
                            @endphp
                            <button type="button" 
                                    onclick="pilihCourt({{ $court->id }}, this)"
                                    class="court-btn p-4 rounded-2xl border text-left transition relative {{ $isSelected ? 'border-emerald-600 bg-emerald-50/50 ring-2 ring-emerald-500' : 'border-slate-200 bg-slate-50 hover:bg-white hover:border-slate-300' }}">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $isIndoor ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-700' }} block w-max mb-2 uppercase">
                                    {{ $court->jenis }}
                                </span>
                                <div class="font-bold text-slate-900 text-sm">{{ $court->nama_lapangan }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $court->kode_lapangan }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- STEP 3: PILIH JAM & DURASI (07:00 - 21:00) -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                            3
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Pilih Jam Mulai & Durasi</h3>
                            <p class="text-xs text-slate-500">Batas bermain maksimal hingga pukul 21:00 WIB</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-2">Durasi Main</label>
                            <select name="durasi" id="durasi" onchange="recalculatePrice()" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm font-medium">
                                <option value="1">1 Jam</option>
                                <option value="2" selected>2 Jam (Rekomendasi Match)</option>
                                <option value="3">3 Jam</option>
                                <option value="4">4 Jam</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-2">Waktu Selesai</label>
                            <div id="display-jam-selesai" class="w-full px-4 py-3 rounded-2xl border border-slate-100 bg-slate-100 text-slate-600 text-sm font-semibold">
                                --:-- WIB
                            </div>
                        </div>
                    </div>

                    <label class="block text-xs font-semibold text-slate-700 mb-3">Pilih Jam Mulai (07:00 - 20:00)</label>
                    <input type="hidden" name="jam_mulai" id="jam_mulai" value="09:00">

                    <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-7 gap-2" id="slot-grid">
                        @foreach($timeSlots as $slot)
                            @php
                                $key = $selectedCourtId . '-' . $slot;
                                $isBooked = in_array($key, $bookedSlots);
                                $isDefault = $slot === '09:00';
                            @endphp
                            <button type="button" 
                                    onclick="pilihJamMulai('{{ $slot }}', this)"
                                    data-slot="{{ $slot }}"
                                    class="slot-btn py-3 px-2 rounded-xl text-xs font-bold text-center transition border {{ $isBooked ? 'bg-rose-50 text-rose-400 border-rose-100 cursor-not-allowed pointer-events-none' : ($isDefault ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-emerald-400 hover:bg-white') }}"
                                    {{ $isBooked ? 'disabled' : '' }}>
                                {{ $slot }}
                                @if($isBooked)
                                    <span class="block text-[9px] font-medium text-rose-500">Penuh</span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-4 flex items-center gap-4 text-[11px] text-slate-500">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block"></span> Terpilih</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-200 inline-block"></span> Tersedia</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-400 inline-block"></span> Sudah Dipesan</span>
                    </div>

                    <div id="collision-alert" class="hidden mt-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        Slot jam yang Anda pilih bentrok dengan reservasi lain. Silakan pilih jam atau durasi lain.
                    </div>
                </div>

                <!-- STEP 4: LAYANAN TAMBAHAN -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                            4
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Layanan & Peralatan Tambahan (Opsional)</h3>
                            <p class="text-xs text-slate-500">Peralatan siap di lapangan sebelum sesi bermain dimulai</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach($services as $svc)
                            <div class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">{{ $svc->nama_layanan }}</h4>
                                    <p class="text-xs text-emerald-600 font-semibold">Rp {{ number_format($svc->harga, 0, ',', '.') }} / item</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <label class="text-xs text-slate-400 font-medium">Qty:</label>
                                    <input type="number" 
                                           name="services[{{ $svc->id }}]" 
                                           value="0" 
                                           min="0" 
                                           max="10" 
                                           onchange="recalculatePrice()"
                                           class="w-16 px-2 py-1.5 rounded-xl border border-slate-200 bg-white text-center font-bold text-sm focus:ring-2 focus:ring-emerald-500">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- STEP 5: DATA PEMESAN -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                            5
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Informasi Pemesan</h3>
                            <p class="text-xs text-slate-500">Diperlukan untuk verifikasi WhatsApp dan penerbitan invoice resmi</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input type="text" 
                                   name="nama_pelanggan" 
                                   required 
                                   value="{{ Auth::check() ? Auth::user()->name : old('nama_pelanggan') }}"
                                   placeholder="Contoh: Budi Santoso"
                                   class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Aktif *</label>
                            <input type="email" 
                                   name="email" 
                                   required 
                                   value="{{ Auth::check() ? Auth::user()->email : old('email') }}"
                                   placeholder="nama@email.com"
                                   class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp Aktif *</label>
                            <input type="text" 
                                   name="no_hp" 
                                   required 
                                   value="{{ (Auth::check() && Auth::user()->customer) ? Auth::user()->customer->no_hp : old('no_hp') }}"
                                   placeholder="081234567890"
                                   class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 text-sm">
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: Price Card & Promo (4 Cols Sticky) -->
            <div class="lg:col-span-4 sticky top-24 space-y-6">
                
                <!-- PROMO INPUT CARD -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
                    <h4 class="text-sm font-bold text-slate-900 mb-2">Punya Kode Promo?</h4>
                    <div class="flex gap-2">
                        <input type="text" 
                               name="promo_code" 
                               id="promo_code" 
                               placeholder="Contoh: PADEL10"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-mono uppercase font-bold focus:ring-2 focus:ring-emerald-500">
                        <button type="button" 
                                onclick="recalculatePrice()"
                                class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition shrink-0">
                            Terapkan
                        </button>
                    </div>
                    <p id="promo-status" class="text-[11px] mt-2 hidden"></p>
                </div>

                <!-- RINGKASAN BIAYA & CHECKOUT -->
                <div class="bg-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-xl relative overflow-hidden">
                    <h3 class="text-lg font-bold mb-6 flex items-center justify-between">
                        <span>Ringkasan Biaya</span>
                        <span class="text-xs px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-400 font-normal">Auto Calculator</span>
                    </h3>

                    <div class="space-y-3.5 text-xs text-slate-300 border-b border-slate-800 pb-6">
                        <div class="flex justify-between">
                            <span>Sewa Lapangan</span>
                            <span class="font-semibold text-white" id="summary-court-subtotal">Rp 0</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Layanan Tambahan</span>
                            <span class="font-semibold text-white" id="summary-services-subtotal">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-emerald-400">
                            <span>Diskon Promo</span>
                            <span class="font-semibold" id="summary-discount">-Rp 0</span>
                        </div>
                    </div>

                    <div class="py-6 border-b border-slate-800 space-y-3">
                        <div class="flex justify-between items-baseline">
                            <span class="text-sm text-slate-300 font-medium">Grand Total</span>
                            <span class="text-2xl font-extrabold text-white" id="summary-grand-total">Rp 0</span>
                        </div>
                        <div class="flex justify-between items-baseline p-3 rounded-2xl bg-emerald-950/60 border border-emerald-500/30">
                            <div>
                                <span class="text-xs font-bold text-emerald-300 block">Kewajiban DP (50%)</span>
                                <span class="text-[10px] text-slate-400">Dibayar untuk konfirmasi</span>
                            </div>
                            <span class="text-lg font-black text-emerald-400" id="summary-dp">Rp 0</span>
                        </div>
                    </div>

                    <button type="submit" 
                            id="btn-submit-booking"
                            class="w-full mt-6 py-4 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/25 transition-all flex items-center justify-center gap-2">
                        <span>Konfirmasi & Buat Reservasi</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>

                    <p class="text-[11px] text-slate-400 text-center mt-4 leading-relaxed">
                        Setelah booking tersimpan, Anda akan diarahkan ke WhatsApp Admin dan dapat mengunggah bukti transfer DP 50%.
                    </p>
                </div>

            </div>

        </div>
    </form>
</div>

@push('scripts')
<script>
    function pilihCourt(id, element) {
        document.getElementById('court_id').value = id;
        document.querySelectorAll('.court-btn').forEach(btn => {
            btn.classList.remove('border-emerald-600', 'bg-emerald-50/50', 'ring-2', 'ring-emerald-500');
            btn.classList.add('border-slate-200', 'bg-slate-50');
        });
        element.classList.remove('border-slate-200', 'bg-slate-50');
        element.classList.add('border-emerald-600', 'bg-emerald-50/50', 'ring-2', 'ring-emerald-500');
        recalculatePrice();
    }

    function pilihJamMulai(slot, element) {
        document.getElementById('jam_mulai').value = slot;
        document.querySelectorAll('.slot-btn').forEach(btn => {
            if (!btn.disabled) {
                btn.classList.remove('bg-emerald-600', 'text-white', 'border-emerald-600', 'shadow-sm');
                btn.classList.add('bg-slate-50', 'text-slate-700', 'border-slate-200');
            }
        });
        element.classList.remove('bg-slate-50', 'text-slate-700', 'border-slate-200');
        element.classList.add('bg-emerald-600', 'text-white', 'border-emerald-600', 'shadow-sm');
        recalculatePrice();
    }

    function recalculatePrice() {
        const courtId = document.getElementById('court_id').value;
        const tanggal = document.getElementById('tanggal_main').value;
        const jamMulai = document.getElementById('jam_mulai').value;
        const durasi = document.getElementById('durasi').value;
        const promoCode = document.getElementById('promo_code').value;

        // Collect services
        const services = {};
        document.querySelectorAll('input[name^="services["]').forEach(inp => {
            const match = inp.name.match(/services\[(\d+)\]/);
            if (match && parseInt(inp.value) > 0) {
                services[match[1]] = parseInt(inp.value);
            }
        });

        fetch('{{ route('booking.check-price') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                court_id: courtId,
                tanggal_main: tanggal,
                jam_mulai: jamMulai,
                durasi: durasi,
                services: services,
                promo_code: promoCode
            })
        })
        .then(res => res.json())
        .then(data => {
            document.getElementById('summary-court-subtotal').innerText = 'Rp ' + data.court_subtotal.toLocaleString('id-ID');
            document.getElementById('summary-services-subtotal').innerText = 'Rp ' + data.services_subtotal.toLocaleString('id-ID');
            document.getElementById('summary-discount').innerText = '-Rp ' + data.discount.toLocaleString('id-ID');
            document.getElementById('summary-grand-total').innerText = 'Rp ' + data.grand_total.toLocaleString('id-ID');
            document.getElementById('summary-dp').innerText = 'Rp ' + data.dp_amount.toLocaleString('id-ID');
            document.getElementById('display-jam-selesai').innerText = jamMulai + ' — ' + data.jam_selesai + ' WIB (' + durasi + ' Jam)';

            // Promo status message
            const promoStatus = document.getElementById('promo-status');
            if (data.promo_message) {
                promoStatus.innerText = data.promo_message;
                promoStatus.classList.remove('hidden', 'text-rose-500', 'text-emerald-600');
                promoStatus.classList.add(data.discount > 0 ? 'text-emerald-600' : 'text-rose-500');
            } else {
                promoStatus.classList.add('hidden');
            }

            // Collision alert
            const alertBox = document.getElementById('collision-alert');
            const submitBtn = document.getElementById('btn-submit-booking');
            if (data.is_collision) {
                alertBox.classList.remove('hidden');
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                alertBox.classList.add('hidden');
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        })
        .catch(err => console.error(err));
    }

    // Trigger initial calculation on page load
    document.addEventListener('DOMContentLoaded', function() {
        recalculatePrice();
    });
</script>
@endpush
@endsection