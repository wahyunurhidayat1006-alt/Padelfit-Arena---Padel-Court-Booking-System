<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->nomor_invoice }} — PadelFit Arena</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 p-6 sm:p-12">
    
    <div class="max-w-4xl mx-auto bg-white rounded-3xl p-8 sm:p-14 border border-slate-200 shadow-sm print:border-none print:shadow-none print:p-0">
        
        <!-- Header Actions -->
        <div class="flex justify-between items-center pb-8 mb-8 border-b border-slate-200 no-print">
            <a href="javascript:history.back()" class="text-xs font-semibold text-slate-500 hover:text-slate-900">&larr; Kembali</a>
            <button onclick="window.print()" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition shadow-sm">
                🖨️ Cetak / Unduh PDF
            </button>
        </div>

        <!-- Invoice Title & Venue Header -->
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-6 mb-12">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center font-black text-xl">P</div>
                    <span class="text-2xl font-bold tracking-tight text-slate-900">PadelFit Arena</span>
                </div>
                <p class="text-xs text-slate-500 max-w-xs leading-relaxed">
                    {{ config('padelfit.address') }}<br>
                    WhatsApp: +{{ config('padelfit.whatsapp_admin') }} &bull; Email: {{ config('padelfit.email') }}
                </p>
            </div>

            <div class="text-left sm:text-right">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 block mb-1">INVOICE PEMBAYARAN RESMI</span>
                <span class="text-xl sm:text-2xl font-black font-mono text-slate-900 block">{{ $invoice->nomor_invoice }}</span>
                <span class="text-xs text-slate-400 block mt-1">Tanggal: {{ $invoice->tanggal_invoice->translatedFormat('d F Y') }}</span>
                <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">
                    PAID / LUNAS
                </span>
            </div>
        </div>

        <!-- Customer & Booking Info -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 p-6 rounded-2xl bg-slate-50 border border-slate-100 mb-10 text-xs">
            <div>
                <span class="text-slate-400 uppercase font-bold text-[10px] block mb-1">Ditagihkan Kepada</span>
                <span class="text-sm font-bold text-slate-900 block">{{ $invoice->booking->customer->nama_pelanggan }}</span>
                <span class="text-slate-600 block">{{ $invoice->booking->customer->email }}</span>
                <span class="text-slate-600 block">{{ $invoice->booking->customer->no_hp }}</span>
            </div>

            <div>
                <span class="text-slate-400 uppercase font-bold text-[10px] block mb-1">Rincian Reservasi</span>
                <span class="text-sm font-bold text-slate-900 block font-mono">Kode: {{ $invoice->booking->nomor_booking }}</span>
                <span class="text-slate-600 block">Lapangan: {{ $invoice->booking->court->nama_lapangan }} ({{ $invoice->booking->court->jenis }})</span>
                <span class="text-slate-600 block">Jadwal: {{ $invoice->booking->tanggal_main->translatedFormat('d M Y') }} &bull; {{ substr($invoice->booking->jam_mulai, 0, 5) }} - {{ substr($invoice->booking->jam_selesai, 0, 5) }} WIB ({{ $invoice->booking->durasi }} Jam)</span>
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="border-b border-slate-200 pb-6 mb-6">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px]">
                        <th class="pb-3 font-bold">Deskripsi Layanan</th>
                        <th class="pb-3 text-center font-bold">Durasi/Qty</th>
                        <th class="pb-3 text-right font-bold">Tarif Satuan</th>
                        <th class="pb-3 text-right font-bold">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <tr>
                        <td class="py-3.5 font-medium">
                            Sewa Lapangan {{ $invoice->booking->court->nama_lapangan }}
                            <span class="block text-[11px] text-slate-400">Standar WPT, Pencahayaan LED & Pendingin</span>
                        </td>
                        <td class="py-3.5 text-center">{{ $invoice->booking->durasi }} Jam</td>
                        <td class="py-3.5 text-right font-mono">Rp {{ number_format($invoice->booking->total_biaya_lapangan / max(1, $invoice->booking->durasi), 0, ',', '.') }}</td>
                        <td class="py-3.5 text-right font-mono font-bold text-slate-900">Rp {{ number_format($invoice->booking->total_biaya_lapangan, 0, ',', '.') }}</td>
                    </tr>
                    @foreach($invoice->booking->additionalServices as $svc)
                        <tr>
                            <td class="py-3.5 font-medium">{{ $svc->additionalService->nama_layanan }}</td>
                            <td class="py-3.5 text-center">{{ $svc->qty }} item</td>
                            <td class="py-3.5 text-right font-mono">Rp {{ number_format($svc->harga_snapshot, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right font-mono font-bold text-slate-900">Rp {{ number_format($svc->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Totals Breakdown -->
        <div class="flex justify-end text-xs mb-12">
            <div class="w-72 space-y-2.5">
                <div class="flex justify-between text-slate-500">
                    <span>Subtotal Lapangan:</span>
                    <span class="font-mono text-slate-800">Rp {{ number_format($invoice->booking->total_biaya_lapangan, 0, ',', '.') }}</span>
                </div>
                @if($invoice->booking->total_biaya_layanan > 0)
                    <div class="flex justify-between text-slate-500">
                        <span>Layanan Tambahan:</span>
                        <span class="font-mono text-slate-800">Rp {{ number_format($invoice->booking->total_biaya_layanan, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($invoice->booking->discount_amount > 0)
                    <div class="flex justify-between text-emerald-600 font-semibold">
                        <span>Potongan Diskon:</span>
                        <span class="font-mono">-Rp {{ number_format($invoice->booking->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="border-t border-slate-200 pt-2 flex justify-between font-extrabold text-sm text-slate-900">
                    <span>Grand Total:</span>
                    <span class="font-mono">Rp {{ number_format($invoice->booking->grand_total, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-emerald-700 font-bold pt-1 border-t border-dashed border-slate-200">
                    <span>Jumlah Dibayar:</span>
                    <span class="font-mono">Rp {{ number_format($invoice->total_bayar, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Footer Notes & Signature -->
        <div class="border-t border-slate-100 pt-8 flex flex-col sm:flex-row justify-between items-end gap-6 text-[11px] text-slate-400">
            <div>
                <p class="font-bold text-slate-700 mb-1">Catatan & Ketentuan:</p>
                <p>&bull; Harap hadir 10 menit sebelum jam mulai sesi bermain.</p>
                <p>&bull; Wajib menggunakan sepatu khusus lapangan padel/tenis.</p>
                <p>&bull; Faktur ini sah dan diterbitkan secara digital oleh sistem PadelFit Arena.</p>
            </div>
            <div class="text-center">
                <div class="w-32 h-12 border-b border-slate-300 mx-auto mb-1"></div>
                <span class="font-bold text-slate-700 block">PadelFit Arena Finance</span>
                <span class="text-[10px] text-slate-400">Authorized Officer</span>
            </div>
        </div>

    </div>

</body>
</html>