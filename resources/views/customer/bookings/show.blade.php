@extends('layouts.app')

@section('title', 'Detail Reservasi #' . $booking->nomor_booking . ' — PadelFit Arena')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Navigation Back -->
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('customer.bookings.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-emerald-600 transition">
            <span>&larr; Kembali ke Riwayat Booking</span>
        </a>
        <span class="text-xs text-slate-400 font-mono">ID: #{{ $booking->id }}</span>
    </div>

    <!-- Header Status Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs mb-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">{{ $booking->nomor_booking }}</h1>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
                    @if($booking->status_booking === 'Dikonfirmasi') bg-emerald-100 text-emerald-800 border border-emerald-200
                    @elseif($booking->status_booking === 'Check-in') bg-blue-100 text-blue-800 border border-blue-200
                    @elseif($booking->status_booking === 'Selesai') bg-purple-100 text-purple-800 border border-purple-200
                    @elseif($booking->status_booking === 'Batal') bg-rose-100 text-rose-800 border border-rose-200
                    @else bg-amber-100 text-amber-800 border border-amber-200 @endif">
                    {{ $booking->status_booking }}
                </span>
            </div>
            <p class="text-xs text-slate-500">
                Dibuat pada {{ $booking->created_at->translatedFormat('d F Y, H:i') }} WIB &bull; QR Code Token: <code class="font-mono font-bold text-slate-700">{{ $booking->qr_code_token }}</code>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if($booking->invoice)
                <a href="{{ route('customer.invoices.show', $booking->invoice->id) }}" target="_blank" class="px-5 py-2.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold transition flex items-center gap-2">
                    <span>🧾 Cetak Invoice</span>
                </a>
            @endif

            <a href="https://wa.me/{{ config('padelfit.whatsapp_admin') }}?text=Halo%20Admin%20PadelFit%2C%20saya%20ingin%20konfirmasi%20booking%20{{ $booking->nomor_booking }}" 
               target="_blank" 
               class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition flex items-center gap-2 shadow-xs">
                <span>💬 Hubungi Admin WA</span>
            </a>
        </div>
    </div>

    <!-- Main Content Grid (8 Cols Left, 4 Cols Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- LEFT COLUMN: Booking Details & Payment Breakdown -->
        <div class="lg:col-span-8 space-y-6">
            
            <!-- COURT & SCHEDULE INFO CARD -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                    Informasi Lapangan & Jadwal Main
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 block mb-1">Nama Lapangan</span>
                        <span class="text-sm font-bold text-slate-900 block">{{ $booking->court->nama_lapangan }}</span>
                        <span class="text-[11px] text-emerald-600 font-semibold uppercase">{{ $booking->court->jenis }}</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 block mb-1">Tanggal Main</span>
                        <span class="text-sm font-bold text-slate-900 block">{{ $booking->tanggal_main->translatedFormat('l, d F Y') }}</span>
                        <span class="text-[11px] text-slate-500">{{ $booking->tanggal_main->diffForHumans() }}</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 block mb-1">Jam Slot Bermain</span>
                        <span class="text-sm font-bold text-slate-900 block">{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }} WIB</span>
                        <span class="text-[11px] text-slate-500">Durasi: {{ $booking->durasi }} Jam</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-slate-400 block mb-1">Check-in Status</span>
                        <span class="text-sm font-bold {{ $booking->checked_in_at ? 'text-emerald-600' : 'text-slate-700' }} block">
                            {{ $booking->checked_in_at ? 'Telah Check-in (' . $booking->checked_in_at->format('H:i') . ' WIB)' : 'Belum Tiba di Venue' }}
                        </span>
                        <span class="text-[11px] text-slate-400">Tunjukkan QR Token saat di lokasi</span>
                    </div>
                </div>
            </div>

            <!-- PRICE BREAKDOWN CARD -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                    Rincian Biaya Transaksi
                </h3>

                <div class="divide-y divide-slate-100 text-xs">
                    <div class="py-3 flex justify-between">
                        <span class="text-slate-600">Sewa Lapangan ({{ $booking->court->nama_lapangan }} &bull; {{ $booking->durasi }} Jam)</span>
                        <span class="font-semibold text-slate-900">Rp {{ number_format($booking->total_biaya_lapangan, 0, ',', '.') }}</span>
                    </div>

                    @if($booking->additionalServices->count() > 0)
                        @foreach($booking->additionalServices as $svc)
                            <div class="py-3 flex justify-between">
                                <span class="text-slate-600">{{ $svc->additionalService->nama_layanan }} ({{ $svc->qty }}x)</span>
                                <span class="font-semibold text-slate-900">Rp {{ number_format($svc->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    @endif

                    @if($booking->discount_amount > 0)
                        <div class="py-3 flex justify-between text-emerald-600 font-semibold">
                            <span>Diskon Promo ({{ $booking->promo ? $booking->promo->code : 'PROMO' }})</span>
                            <span>-Rp {{ number_format($booking->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="py-4 flex justify-between items-baseline text-sm">
                        <span class="font-bold text-slate-900">Grand Total</span>
                        <span class="text-xl font-extrabold text-slate-900">Rp {{ number_format($booking->grand_total, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- PAYMENT STATUS RECONCILIATION -->
                <div class="mt-6 pt-6 border-t border-slate-200 grid grid-cols-3 gap-4 text-center">
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[11px] text-slate-400 block mb-1">Down Payment (50%)</span>
                        <span class="text-sm font-bold text-slate-800">Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-emerald-50/60 border border-emerald-100">
                        <span class="text-[11px] text-emerald-700 block mb-1">Total Terbayar</span>
                        <span class="text-sm font-bold text-emerald-700">Rp {{ number_format($booking->total_paid, 0, ',', '.') }}</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[11px] text-slate-400 block mb-1">Sisa Tagihan</span>
                        <span class="text-sm font-bold {{ $booking->outstanding > 0 ? 'text-amber-600' : 'text-slate-800' }}">
                            {{ $booking->outstanding > 0 ? 'Rp ' . number_format($booking->outstanding, 0, ',', '.') : 'LUNAS' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- PAYMENT HISTORY LOG -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                <h3 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                    Riwayat Pembayaran Booking
                </h3>

                <div class="space-y-4">
                    @forelse($booking->payments as $payment)
                        <div class="p-4 rounded-2xl border border-slate-200/80 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="font-bold text-slate-800 uppercase">{{ $payment->jenis_pembayaran }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold 
                                        @if($payment->status_pembayaran === 'Valid' || $payment->status_pembayaran === 'Berhasil') bg-emerald-100 text-emerald-800
                                        @elseif($payment->status_pembayaran === 'Ditolak') bg-rose-100 text-rose-800
                                        @else bg-amber-100 text-amber-800 @endif">
                                        {{ $payment->status_pembayaran }}
                                    </span>
                                </div>
                                <p class="text-slate-500 font-mono">{{ $payment->nomor_pembayaran }} &bull; {{ $payment->tanggal_pembayaran ? $payment->tanggal_pembayaran->format('d M Y, H:i') : '-' }} WIB</p>
                                @if($payment->alasan_ditolak)
                                    <p class="text-rose-600 font-medium mt-1">Alasan ditolak: {{ $payment->alasan_ditolak }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-4">
                                <span class="text-sm font-bold text-slate-900">Rp {{ number_format($payment->jumlah_bayar, 0, ',', '.') }}</span>
                                @if($payment->bukti_pembayaran)
                                    <a href="{{ Storage::url($payment->bukti_pembayaran) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition font-semibold text-[11px]">
                                        Lihat Bukti
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada data pembayaran tercatat.</p>
                    @endforelse
                </div>
            </div>

            <!-- RESCHEDULE & CANCELLATION REQUEST SECTION -->
            @if(!in_array($booking->status_booking, ['Selesai', 'Batal']))
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                    <h3 class="text-base font-bold text-slate-900 mb-4">Pengaturan Reservasi</h3>
                    <p class="text-xs text-slate-500 mb-6">Jika memiliki kendala jadwal, Anda dapat mengajukan reschedule tanggal/jam atau pembatalan.</p>
                    
                    <div class="flex flex-wrap gap-4">
                        <button type="button" onclick="document.getElementById('modal-reschedule').classList.remove('hidden')" class="px-5 py-2.5 rounded-full border border-slate-200 hover:bg-slate-50 text-slate-800 text-xs font-semibold transition">
                            📅 Ajukan Reschedule
                        </button>
                        <button type="button" onclick="document.getElementById('modal-cancel').classList.remove('hidden')" class="px-5 py-2.5 rounded-full border border-rose-200 hover:bg-rose-50 text-rose-700 text-xs font-semibold transition">
                            ✕ Ajukan Pembatalan
                        </button>
                    </div>

                    @if($booking->cancellation_status)
                        <div class="mt-4 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                            <span class="font-bold">Status Pembatalan:</span> {{ $booking->cancellation_status }} &bull; Alasan: {{ $booking->cancellation_reason }}
                        </div>
                    @endif
                </div>
            @endif

        </div>

        <!-- RIGHT COLUMN: QR Code & Payment Upload Box -->
        <div class="lg:col-span-4 space-y-6 sticky top-24">
            
            <!-- QR CODE CHECK-IN IDENTIFIER CARD -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs text-center">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200/60 inline-block mb-4">
                    QR Check-In Pass
                </span>
                
                <!-- High Contrast SVG QR Code Mockup with Real Token Inside -->
                <div class="w-48 h-48 mx-auto p-4 bg-white border-2 border-slate-900 rounded-3xl shadow-sm flex flex-col items-center justify-center relative mb-4">
                    <div class="grid grid-cols-5 gap-2 w-full h-full p-2 bg-slate-50 rounded-2xl border border-slate-200">
                        @for($i = 0; $i < 25; $i++)
                            <div class="rounded-xs {{ ($i % 2 == 0 || $i % 3 == 0) ? 'bg-slate-900' : 'bg-slate-200' }}"></div>
                        @endfor
                    </div>
                </div>

                <div class="font-mono text-sm font-black text-slate-900 tracking-wider mb-1">
                    {{ $booking->qr_code_token }}
                </div>
                <p class="text-[11px] text-slate-400">
                    Tunjukkan kepada resepsionis saat tiba di venue PadelFit Arena untuk proses check-in cepat.
                </p>
            </div>

            <!-- OFFICIAL REKENING CARD -->
            <div class="bg-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-md">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">Rekening Transfer Resmi</span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-white/20 text-white">BCA</span>
                </div>
                <div class="bg-slate-800 p-4 rounded-2xl border border-slate-700 mb-4">
                    <span class="text-[10px] text-slate-400 block">Nomor Rekening BCA</span>
                    <span class="text-xl font-extrabold font-mono text-emerald-400 select-all block mt-0.5">{{ $bank['account_number'] }}</span>
                    <span class="text-xs text-slate-300 block mt-1">a.n. {{ $bank['account_name'] }}</span>
                </div>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    Transfer sesuai kewajiban DP atau pelunasan sisa tagihan, lalu unggah struk/bukti transfer di bawah.
                </p>
            </div>

            <!-- UPLOAD PROOF FORM CARD -->
            @if($booking->status_booking !== 'Batal' && ($booking->outstanding > 0 || $booking->status_booking === 'Menunggu Pembayaran'))
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs">
                    <h4 class="text-sm font-bold text-slate-900 mb-2">Unggah Bukti Transfer</h4>
                    <p class="text-xs text-slate-500 mb-4">Format: JPG, PNG, PDF (Maks. 5MB)</p>

                    <form action="{{ route('customer.bookings.upload-proof', $booking->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Pembayaran</label>
                            <select name="payment_type" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold focus:ring-2 focus:ring-emerald-500">
                                @if($booking->total_paid == 0)
                                    <option value="DP" selected>Down Payment (DP 50%) — Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}</option>
                                @endif
                                @if($booking->canUploadPelunasan() || $booking->total_paid > 0)
                                    <option value="Pelunasan" {{ $booking->total_paid > 0 ? 'selected' : '' }}>Pelunasan Sisa — Rp {{ number_format($booking->outstanding, 0, ',', '.') }}</option>
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Berkas Bukti Transfer *</label>
                            <input type="file" name="payment_proof" required accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                        </div>

                        <button type="submit" class="w-full py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition shadow-xs">
                            Kirim Bukti Pembayaran
                        </button>
                    </form>
                </div>
            @endif

        </div>

    </div>
</div>

<!-- MODAL: AJUKAN RESCHEDULE -->
<div id="modal-reschedule" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white max-w-md w-full rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900 mb-2">Ajukan Reschedule Jadwal</h3>
        <p class="text-xs text-slate-500 mb-6">Pilih tanggal, jam, dan lapangan baru untuk permohonan reschedule Anda.</p>

        <form action="{{ route('customer.bookings.reschedule', $booking->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Baru *</label>
                <input type="date" name="requested_date" required min="{{ date('Y-m-d') }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Lapangan *</label>
                <select name="requested_court_id" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs">
                    @foreach(\App\Models\Court::where('status', 'aktif')->get() as $c)
                        <option value="{{ $c->id }}">{{ $c->nama_lapangan }} ({{ $c->jenis }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Mulai Baru *</label>
                <select name="requested_jam_mulai" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs">
                    @for($h = 7; $h <= 20; $h++)
                        <option value="{{ sprintf('%02d:00', $h) }}">{{ sprintf('%02d:00', $h) }} WIB</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Reschedule</label>
                <textarea name="reason" rows="2" placeholder="Jelaskan alasan pemindahan jadwal..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="document.getElementById('modal-reschedule').classList.add('hidden')" class="px-4 py-2 rounded-full border border-slate-200 text-xs font-semibold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-full bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Kirim Permohonan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: AJUKAN PEMBATALAN -->
<div id="modal-cancel" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white max-w-md w-full rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900 mb-2">Konfirmasi Pembatalan</h3>
        <p class="text-xs text-slate-500 mb-6">Apakah Anda yakin ingin mengajukan pembatalan untuk booking ini?</p>

        <form action="{{ route('customer.bookings.cancel', $booking->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Pembatalan *</label>
                <textarea name="cancellation_reason" required rows="3" placeholder="Tuliskan alasan pembatalan Anda secara singkat..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="document.getElementById('modal-cancel').classList.add('hidden')" class="px-4 py-2 rounded-full border border-slate-200 text-xs font-semibold">Kembali</button>
                <button type="submit" class="px-5 py-2 rounded-full bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">Ajukan Pembatalan</button>
            </div>
        </form>
    </div>
</div>

@if(session('whatsapp_redirect'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const whatsappUrl = @json(session('whatsapp_redirect'));

            if (whatsappUrl) {
                setTimeout(function () {
                    window.location.href = whatsappUrl;
                }, 500);
            }
        });
    </script>
@endif

@endsection