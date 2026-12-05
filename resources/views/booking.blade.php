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
                                <option value="1">1 Jam (Rp 200.000)</option>
                                <option value="2" selected>2 Jam — Rekomendasi Match (Rp 400.000)</option>
                                <option value="3">3 Jam — Paket Hemat Rp 500.000 (09:00 - 18:00)</option>
                                <option value="4">4 Jam (Rp 800.000)</option>
                                <option value="6">6 Jam (Rp 1.200.000)</option>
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

                    <div id="collision-alert-inline" class="hidden mt-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        Slot jam yang Anda pilih bentrok dengan reservasi lain. Silakan pilih jam atau durasi lain.
                    </div>
                </div>

                <!-- STEP 4: PILIH TRAINER -->
<div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
    <div class="flex items-center gap-3 mb-6">
        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
            4
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-900">Pilih Trainer</h3>
            <p class="text-xs text-slate-500">
                Pilih trainer jika ingin menggunakan layanan Coach Privat.
            </p>
        </div>
    </div>

    <select
        name="trainer_id"
        id="trainer_id"
        onchange="recalculatePrice()"
        class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-hidden text-sm font-medium"
    >
        <option value="">Tanpa Trainer</option>

        @foreach($trainers as $trainer)
            <option value="{{ $trainer->id }}">
                {{ $trainer->nama_pelatih }}
            </option>
        @endforeach
    </select>

    @if($trainers->isEmpty())
        <p class="mt-3 text-xs text-amber-600">
            Belum ada trainer aktif yang tersedia.
        </p>
    @endif
</div>

                <!-- STEP 5: LAYANAN TAMBAHAN -->
<div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
    <div class="flex items-center gap-3 mb-6">
        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
            5
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-900">Layanan Tambahan</h3>
            <p class="text-xs text-slate-500">
                Tambahkan perlengkapan atau layanan untuk booking Anda.
            </p>
        </div>
    </div>

    <div class="space-y-3">
        @foreach($services as $service)
            <div class="flex items-center justify-between gap-4 p-4 rounded-2xl border border-slate-200 bg-slate-50">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-900">
                        {{ $service->nama_layanan }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">
                        Rp {{ number_format($service->harga, 0, ',', '.') }}
                        / item
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        onclick="ubahQtyService({{ $service->id }}, -1)"
                        class="w-9 h-9 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold hover:bg-slate-100"
                    >
                        −
                    </button>

                    <input
    type="number"
    name="services[{{ $service->id }}]"
    id="service-{{ $service->id }}"
    value="0"
    min="0"
    class="w-14 h-9 text-center rounded-xl border border-slate-200 bg-white text-sm font-semibold"
    onchange="recalculatePrice()"
    @if($service->id === 3)
        data-coach-service="true"
    @endif
>

                    <button
                        type="button"
                        onclick="ubahQtyService({{ $service->id }}, 1)"
                        class="w-9 h-9 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold hover:bg-slate-100"
                    >
                        +
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <div
        id="trainer-service-warning"
        class="hidden mt-4 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 text-xs font-medium"
    >
        Silakan pilih layanan Coach Privat jika ingin menggunakan trainer.
    </div>
</div>

    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="text-lg font-bold text-slate-900">
                <!-- STEP 6: DATA PEMESAN -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                            6
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Data Pemesan</h3>
                            <p class="text-xs text-slate-500">
                                Isi data yang dapat dihubungi untuk konfirmasi booking.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="nama_pelanggan" class="block text-xs font-semibold text-slate-700 mb-2">
                                Nama Lengkap
                            </label>
                            <input
                                type="text"
                                name="nama_pelanggan"
                                id="nama_pelanggan"
                                value="{{ old('nama_pelanggan', auth()->user()?->customer?->nama_pelanggan ?? auth()->user()?->name ?? '') }}"
                                required
                                maxlength="255"
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-hidden text-sm font-medium"
                                placeholder="Nama lengkap"
                            >
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 mb-2">
                                Email
                            </label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                value="{{ old('email', auth()->user()?->email ?? '') }}"
                                required
                                maxlength="255"
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-hidden text-sm font-medium"
                                placeholder="nama@email.com"
                            >
                        </div>

                        <div>
                            <label for="no_hp" class="block text-xs font-semibold text-slate-700 mb-2">
                                Nomor WhatsApp
                            </label>
                            <input
                                type="text"
                                name="no_hp"
                                id="no_hp"
                                value="{{ old('no_hp', auth()->user()?->customer?->no_hp ?? '') }}"
                                required
                                minlength="8"
                                maxlength="20"
                                class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-hidden text-sm font-medium"
                                placeholder="08xxxxxxxxxx"
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: RINGKASAN BOOKING -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs lg:sticky lg:top-6">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">
                                Ringkasan Booking
                            </h3>
                            <p class="text-xs text-slate-500 mt-1">
                                Periksa detail sebelum melanjutkan
                            </p>
                        </div>

                        <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            ✓
                        </div>
                    </div>

                    <div class="mb-5">
                        <label for="promo_code" class="block text-xs font-semibold text-slate-700 mb-2">
                            Kode Promo
                        </label>

                        <input
                            type="text"
                            name="promo_code"
                            id="promo_code"
                            value="{{ old('promo_code') }}"
                            oninput="recalculatePrice()"
                            class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-hidden text-sm uppercase"
                            placeholder="KODE PROMO"
                        >

                        <p id="promo-status" class="hidden text-xs mt-2 font-medium"></p>
                    </div>

                    <div
                        id="collision-alert"
                        class="hidden mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"
                    ></div>

                    <div class="space-y-4 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Lapangan</span>
                            <span id="summary-court-subtotal" class="font-semibold text-slate-900">
                                Rp 0
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Layanan</span>
                            <span id="summary-services-subtotal" class="font-semibold text-slate-900">
                                Rp 0
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Diskon</span>
                            <span id="summary-discount" class="font-semibold text-emerald-600">
                                -Rp 0
                            </span>
                        </div>

                        <div class="border-t border-slate-200 pt-4">
                            <div>
                                <p class="text-xs text-slate-500">Total Booking</p>
                                <p id="summary-grand-total" class="text-2xl font-extrabold text-slate-900 mt-1">
                                    Rp 0
                                </p>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-100">
                            <div class="flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-xs font-semibold text-emerald-700">
                                        DP 50%
                                    </p>
                                    <p class="text-[11px] text-emerald-600 mt-1">
                                        Dibayarkan untuk mengamankan booking
                                    </p>
                                </div>

                                <span id="summary-dp" class="text-lg font-extrabold text-emerald-700">
                                    Rp 0
                                </span>
                            </div>
                        </div>
                    </div>

                    <button
                        type="submit"
                        id="btn-submit-booking"
                        class="w-full mt-6 px-5 py-4 rounded-2xl bg-emerald-600 text-white font-bold text-sm hover:bg-emerald-700 transition shadow-sm"
                    >
                        Lanjutkan ke Pembayaran
                    </button>

                    <p class="text-[11px] text-center text-slate-400 mt-3 leading-relaxed">
                        Dengan melanjutkan, Anda menyetujui detail booking dan ketentuan pembayaran PadelFit Arena.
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
function ubahQtyService(serviceId, perubahan) {
const input = document.getElementById('service-' + serviceId);

if (!input) {
    return;
}

const isCoachService = input.dataset.coachService === 'true';
const trainerId = document.getElementById('trainer_id')?.value || '';

// Coach Privat hanya boleh digunakan jika trainer dipilih
if (isCoachService) {
    if (!trainerId) {
        input.value = 0;
        recalculatePrice();
        return;
    }

    // Coach Privat hanya 1 layanan per booking
    input.value = 1;
    recalculatePrice();
    return;
}

// Service biasa
let qty = parseInt(input.value || 0) + perubahan;

if (qty < 0) {
    qty = 0;
}

input.value = qty;

recalculatePrice();

}

    function recalculatePrice() {
const courtId = document.getElementById('court_id').value;
const tanggal = document.getElementById('tanggal_main').value;
const jamMulai = document.getElementById('jam_mulai').value;
const durasi = document.getElementById('durasi').value;
const promoCode = document.getElementById('promo_code').value;
const trainerId = document.getElementById('trainer_id')?.value || '';

const coachServiceInput = document.querySelector(
    'input[data-coach-service="true"]'
);

// Trainer dipilih = Coach Privat otomatis 1
// Tanpa trainer = Coach Privat otomatis 0
if (coachServiceInput) {
    coachServiceInput.value = trainerId ? 1 : 0;
}

const services = {};

document.querySelectorAll('input[name^="services["]').forEach(input => {
    const match = input.name.match(/services\[(\d+)\]/);
    const quantity = parseInt(input.value || 0);

    if (match && quantity > 0) {
        services[match[1]] = quantity;
    }
});

const email = document.querySelector('input[name="email"]')?.value || '';
const noHp = document.querySelector('input[name="no_hp"]')?.value || '';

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
        trainer_id: trainerId,
        services: services,
        promo_code: promoCode,
        email: email,
        no_hp: noHp
    })
})
.then(res => res.json())
.then(data => {
    document.getElementById('summary-court-subtotal').innerText =
        'Rp ' + data.court_subtotal.toLocaleString('id-ID');

    document.getElementById('summary-services-subtotal').innerText =
        'Rp ' + data.services_subtotal.toLocaleString('id-ID');

    document.getElementById('summary-discount').innerText =
        '-Rp ' + data.discount.toLocaleString('id-ID');

    document.getElementById('summary-grand-total').innerText =
        'Rp ' + data.grand_total.toLocaleString('id-ID');

    document.getElementById('summary-dp').innerText =
        'Rp ' + data.dp_amount.toLocaleString('id-ID');

    document.getElementById('display-jam-selesai').innerText =
        jamMulai + ' — ' + data.jam_selesai +
        ' WIB (' + durasi + ' Jam)' +
        (data.is_package_applied ? ' • Paket Hemat 3 Jam' : '');

    // Promo status
    const promoStatus = document.getElementById('promo-status');

    if (data.promo_message) {
        promoStatus.innerText = data.promo_message;
        promoStatus.classList.remove(
            'hidden',
            'text-rose-500',
            'text-emerald-600'
        );

        promoStatus.classList.add(
            data.discount > 0
                ? 'text-emerald-600'
                : 'text-rose-500'
        );
    } else {
        promoStatus.classList.add('hidden');
    }

    // Collision alert
    const alertBox = document.getElementById('collision-alert');
    const inlineAlertBox = document.getElementById('collision-alert-inline');
    const submitBtn = document.getElementById('btn-submit-booking');

    const collisionMessage =
        data.collision_message ||
        'Slot jam yang Anda pilih bentrok dengan pesanan lain.';

    if (data.is_collision) {
        alertBox.innerText = collisionMessage;
        alertBox.classList.remove('hidden');

        if (inlineAlertBox) {
            inlineAlertBox.innerText = collisionMessage;
            inlineAlertBox.classList.remove('hidden');
        }

        submitBtn.disabled = true;
        submitBtn.classList.add(
            'opacity-50',
            'cursor-not-allowed'
        );
    } else {
        alertBox.classList.add('hidden');

        if (inlineAlertBox) {
            inlineAlertBox.classList.add('hidden');
        }

        submitBtn.disabled = false;
        submitBtn.classList.remove(
            'opacity-50',
            'cursor-not-allowed'
        );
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
