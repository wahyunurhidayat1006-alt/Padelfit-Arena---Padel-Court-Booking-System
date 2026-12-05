<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Court;
use App\Models\Customer;
use App\Models\AdditionalService;
use App\Models\Promo;
use App\Models\Review;
use App\Models\Gallery;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\RescheduleRequest;
use App\Models\BookingStatusLog;
use App\Services\AuditLogService;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard()
    {
        $today = now()->toDateString();

        $todaysBookings = Booking::whereDate('tanggal_main', $today)->with(['court', 'customer', 'payments'])->get();
        $pendingPayments = Payment::whereIn('status_pembayaran', ['Menunggu', 'Menunggu Verifikasi'])
            ->with(['booking.court', 'booking.customer'])
            ->latest()
            ->take(8)
            ->get();

        $confirmedTodayCount = Booking::whereDate('tanggal_main', $today)->where('status_booking', 'Dikonfirmasi')->count();

        $revenueToday = Payment::whereDate('tanggal_pembayaran', $today)
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');

        $outstandingTotal = 0;
        foreach (Booking::where('status_booking', '!=', 'Batal')->get() as $b) {
            $outstandingTotal += $b->outstanding;
        }

        $courts = Court::orderBy('kode_lapangan')->get();
        $recentLogs = AuditLog::with('user')->latest()->take(10)->get();

        return view('admin.dashboard', compact(
            'todaysBookings',
            'pendingPayments',
            'confirmedTodayCount',
            'revenueToday',
            'outstandingTotal',
            'courts',
            'recentLogs'
        ));
    }

    public function bookings(Request $request)
    {
        $query = Booking::with(['court', 'customer', 'payments', 'invoice'])->latest();

        if ($request->filled('date')) {
            $query->whereDate('tanggal_main', $request->date);
        }
        if ($request->filled('court_id')) {
            $query->where('court_id', $request->court_id);
        }
        if ($request->filled('status')) {
            $query->where('status_booking', $request->status);
        }
        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->where(function ($q) use ($keyword) {
                $q->where('nomor_booking', 'like', "%{$keyword}%")
                    ->orWhereHas('customer', function ($cq) use ($keyword) {
                        $cq->where('nama_pelanggan', 'like', "%{$keyword}%")
                            ->orWhere('no_hp', 'like', "%{$keyword}%");
                    });
            });
        }

        $bookings = $query->paginate(15)->withQueryString();
        $courts = Court::orderBy('kode_lapangan')->get();

        return view('admin.bookings.index', compact('bookings', 'courts'));
    }

    public function showBooking($id)
    {
        $booking = Booking::with([
            'court',
            'customer',
            'items',
            'additionalServices.additionalService',
            'payments' => function ($q) {
                $q->latest();
            },
            'invoice',
            'statusLogs.user',
            'rescheduleRequests' => function ($q) {
                $q->latest();
            },
            'review'
        ])->findOrFail($id);

        $courts = Court::where('status', 'aktif')->get();

        return view('admin.bookings.show', compact('booking', 'courts'));
    }

    public function calendar(Request $request)
    {
        $selectedDate = $request->input('date', now()->toDateString());
        $courts = Court::orderBy('kode_lapangan')->get();

        // 07:00 to 21:00 (14 slots)
        $timeSlots = [];
        for ($h = 7; $h <= 20; $h++) {
            $timeSlots[] = sprintf('%02d:00', $h);
        }

        $bookings = Booking::whereDate('tanggal_main', $selectedDate)
            ->where('status_booking', '!=', 'Batal')
            ->with(['customer', 'payments'])
            ->get();

        // Build matrix: court_id -> slot -> booking
        $matrix = [];
        foreach ($courts as $c) {
            foreach ($timeSlots as $slot) {
                $matrix[$c->id][$slot] = null;
            }
        }

        foreach ($bookings as $b) {
            $startHour = (int)substr($b->jam_mulai, 0, 2);
            $endHour = (int)substr($b->jam_selesai, 0, 2);
            for ($h = $startHour; $h < $endHour; $h++) {
                $slotTime = sprintf('%02d:00', $h);
                if (isset($matrix[$b->court_id][$slotTime])) {
                    $matrix[$b->court_id][$slotTime] = $b;
                }
            }
        }

        return view('admin.calendar.index', compact('courts', 'timeSlots', 'selectedDate', 'matrix'));
    }

    public function payments()
    {
        $payments = Payment::with(['booking.court', 'booking.customer'])
            ->latest()
            ->paginate(15);

        return view('admin.payments.index', compact('payments'));
    }

    public function verifyPayment(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
        ]);

        if ($request->input('action') === 'reject') {
            $request->validate([
                'reason' => 'required|string|max:500',
            ]);
        }

        /*
     * Check current payment status before opening the transaction.
     * A processed payment must not be processed again.
     */
        $currentPayment = Payment::findOrFail($id);

        if ($currentPayment->status_pembayaran !== 'Menunggu Verifikasi') {
            return back()->with(
                'error',
                'Pembayaran ini sudah diproses dan tidak dapat diverifikasi ulang.'
            );
        }

        $resultMessage = null;

        DB::transaction(function () use ($request, $id, &$resultMessage) {
            $payment = Payment::with('booking.customer')
                ->lockForUpdate()
                ->findOrFail($id);

            /*
         * Re-check inside the transaction to prevent race conditions.
         */
            if ($payment->status_pembayaran !== 'Menunggu Verifikasi') {
                throw new \RuntimeException(
                    'Pembayaran ini sudah diproses dan tidak dapat diverifikasi ulang.'
                );
            }

            $booking = $payment->booking;

            if (!$booking) {
                throw new \RuntimeException(
                    'Booking untuk pembayaran ini tidak ditemukan.'
                );
            }

            /*
         * APPROVE
         */
            if ($request->input('action') === 'approve') {
                $payment->update([
                    'status_pembayaran' => 'Berhasil',
                    'tanggal_pembayaran' => now(),
                ]);

                $booking->refresh();

                /*
             * DP yang berhasil diverifikasi langsung mengonfirmasi booking.
             * Full payment mengonfirmasi booking jika outstanding sudah 0.
             */
                if (
                    $payment->jenis_pembayaran === 'DP'
                    || $booking->outstanding <= 0
                ) {
                    $booking->update([
                        'status_booking' => 'Dikonfirmasi',
                    ]);
                }

                /*
             * Generate invoice jika belum ada.
             */
                $booking->refresh();

                if (!$booking->invoice) {
                    $invoiceNumber = 'INV/PFA/' .
                        date('Y') . '/' .
                        date('m') . '/' .
                        str_pad($payment->id, 4, '0', STR_PAD_LEFT);

                    Invoice::create([
                        'nomor_invoice' => $invoiceNumber,
                        'payment_id' => $payment->id,
                        'booking_id' => $booking->id,
                        'tanggal_invoice' => now(),
                        'total_bayar' => $payment->jumlah_bayar,
                    ]);
                }

                $booking->refresh();

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'user_id' => Auth::id(),
                    'status_lama' => 'Menunggu Verifikasi',
                    'status_baru' => $booking->status_booking,
                    'keterangan' => 'Pembayaran ' .
                        $payment->jenis_pembayaran .
                        ' sebesar Rp ' .
                        number_format($payment->jumlah_bayar, 0, ',', '.') .
                        ' telah diverifikasi oleh Admin.',
                ]);

                AuditLogService::log(
                    "Memverifikasi pembayaran {$payment->nomor_pembayaran} untuk booking {$booking->nomor_booking}",
                    'Payment',
                    $payment->id
                );

                if ($booking->customer?->user_id) {
                    Notification::create([
                        'user_id' => $booking->customer->user_id,
                        'title' => 'Pembayaran Terverifikasi',
                        'message' => "Pembayaran {$payment->jenis_pembayaran} untuk booking {$booking->nomor_booking} telah diverifikasi. Booking Anda dikonfirmasi!",
                        'type' => 'payment_approved',
                        'link' => route('customer.bookings.show', $booking->id),
                    ]);
                }

                $resultMessage =
                    "Pembayaran {$payment->nomor_pembayaran} berhasil diverifikasi!";

                return;
            }

            /*
         * REJECT
         */
            $reason = trim($request->input('reason'));

            $payment->update([
                'status_pembayaran' => 'Ditolak',
                'alasan_ditolak' => $reason,
            ]);

            $hasVerifiedPayment = $booking->payments()
                ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
                ->exists();

            $newBookingStatus = $hasVerifiedPayment
                ? 'Dikonfirmasi'
                : 'Menunggu Pembayaran';

            $booking->update([
                'status_booking' => $newBookingStatus,
            ]);

            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'user_id' => Auth::id(),
                'status_lama' => 'Menunggu Verifikasi',
                'status_baru' => $newBookingStatus,
                'keterangan' => "Pembayaran ditolak. Alasan: {$reason}",
            ]);

            AuditLogService::log(
                "Menolak pembayaran {$payment->nomor_pembayaran}. Alasan: {$reason}",
                'Payment',
                $payment->id
            );

            if ($booking->customer?->user_id) {
                Notification::create([
                    'user_id' => $booking->customer->user_id,
                    'title' => 'Pembayaran Ditolak',
                    'message' => "Bukti transfer booking {$booking->nomor_booking} ditolak: {$reason}. Silakan unggah bukti baru.",
                    'type' => 'payment_rejected',
                    'link' => route('customer.bookings.show', $booking->id),
                ]);
            }

            $resultMessage =
                'Pembayaran telah ditolak. Customer diberitahu untuk unggah ulang.';
        });

        return back()->with('success', $resultMessage);
    }
    public function checkinIndex(Request $request)
    {
        $booking = null;
        if ($request->filled('token')) {
            $token = trim($request->token);
            $booking = Booking::with(['customer', 'court', 'payments', 'invoice'])
                ->where('qr_code_token', $token)
                ->orWhere('nomor_booking', $token)
                ->first();
        }

        return view('admin.checkin.index', compact('booking'));
    }

    public function processCheckin(Request $request)
    {
        $request->validate(['booking_id' => 'required|exists:bookings,id']);
        $booking = Booking::findOrFail($request->booking_id);

        $booking->update([
            'status_booking' => 'Check-in',
            'checked_in_at' => now(),
        ]);

        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'status_lama' => 'Dikonfirmasi',
            'status_baru' => 'Check-in',
            'keterangan' => 'Customer berhasil check-in di lokasi venue.',
        ]);

        AuditLogService::log("Check-in customer untuk booking {$booking->nomor_booking}", 'Checkin', $booking->id);

        return back()->with('success', "Customer booking {$booking->nomor_booking} berhasil Check-In!");
    }

    public function processComplete(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        $booking->update([
            'status_booking' => 'Selesai',
            'completed_at' => now(),
        ]);

        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'user_id' => Auth::id(),
            'status_lama' => $booking->getOriginal('status_booking'),
            'status_baru' => 'Selesai',
            'keterangan' => 'Sesi bermain telah selesai.',
        ]);

        AuditLogService::log("Menyelesaikan sesi booking {$booking->nomor_booking}", 'Booking', $booking->id);

        return back()->with('success', "Booking {$booking->nomor_booking} telah ditandai Selesai.");
    }

    public function customers(Request $request)
    {
        $query = Customer::withCount('bookings')->latest();

        if ($request->filled('search')) {
            $k = $request->search;
            $query->where('nama_pelanggan', 'like', "%{$k}%")
                ->orWhere('email', 'like', "%{$k}%")
                ->orWhere('no_hp', 'like', "%{$k}%");
        }

        $customers = $query->paginate(15)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function courts()
    {
        $courts = Court::orderBy('kode_lapangan')->get();
        return view('admin.courts.index', compact('courts'));
    }

    public function updateCourt(Request $request, $id)
    {
        $court = Court::findOrFail($id);
        $request->validate([
            'status' => 'required|in:aktif,maintenance,nonaktif',
            'catatan' => 'nullable|string|max:500',
        ]);

        $court->update([
            'status' => $request->status,
            'catatan' => $request->catatan,
        ]);

        AuditLogService::log("Memperbarui status lapangan {$court->nama_lapangan} ke {$request->status}", 'Court', $court->id);

        return back()->with('success', "Lapangan {$court->nama_lapangan} berhasil diperbarui.");
    }

    public function services()
    {
        $services = AdditionalService::orderBy('id')->get();
        return view('admin.services.index', compact('services'));
    }

    public function updateService(Request $request, $id)
    {
        $service = AdditionalService::findOrFail($id);
        $request->validate([
            'nama_layanan' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $service->update([
            'nama_layanan' => $request->nama_layanan,
            'harga' => $request->harga,
            'status' => $request->status,
        ]);

        AuditLogService::log("Memperbarui layanan {$service->nama_layanan}", 'Service', $service->id);

        return back()->with('success', "Layanan {$service->nama_layanan} berhasil diperbarui.");
    }

    public function promos()
    {
        $promos = Promo::latest()->paginate(15);
        return view('admin.promos.index', compact('promos'));
    }

    public function storePromo(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:promos,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:1',
            'minimum_transaction' => 'required|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'usage_limit' => 'nullable|integer|min:1',
        ]);

        $promo = Promo::create([
            'code' => strtoupper(trim($request->code)),
            'name' => $request->name,
            'type' => $request->type,
            'value' => $request->value,
            'minimum_transaction' => $request->minimum_transaction,
            'maximum_discount' => $request->maximum_discount,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'usage_limit' => $request->usage_limit,
            'status' => 'active',
        ]);

        AuditLogService::log("Membuat promo baru {$promo->code}", 'Promo', $promo->id);

        return back()->with('success', "Promo {$promo->code} berhasil ditambahkan.");
    }

    public function togglePromo($id)
    {
        $promo = Promo::findOrFail($id);
        $newStatus = $promo->status === 'active' ? 'inactive' : 'active';
        $promo->update(['status' => $newStatus]);

        AuditLogService::log("Mengubah status promo {$promo->code} ke {$newStatus}", 'Promo', $promo->id);

        return back()->with('success', "Status promo {$promo->code} berhasil diubah.");
    }

    public function reviews()
    {
        $reviews = Review::with(['booking', 'customer', 'court'])->latest()->paginate(15);
        return view('admin.reviews.index', compact('reviews'));
    }

    public function moderateReview(Request $request, $id)
    {
        $review = Review::findOrFail($id);
        $status = $request->input('status'); // approved or rejected
        if (in_array($status, ['approved', 'rejected'])) {
            $review->update(['status' => $status]);
            AuditLogService::log("Moderasi ulasan #{$review->id} ke {$status}", 'Review', $review->id);
            return back()->with('success', "Ulasan berhasil dimoderasi menjadi {$status}.");
        }
        return back();
    }

    public function gallery()
    {
        $galleries = Gallery::latest()->get();
        return view('admin.gallery.index', compact('galleries'));
    }

    public function storeGallery(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'image_url' => 'required|url',
            'description' => 'nullable|string|max:500',
        ]);

        $g = Gallery::create($request->only(['title', 'category', 'image_url', 'description']));
        AuditLogService::log("Menambahkan foto galeri '{$g->title}'", 'Gallery', $g->id);

        return back()->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function logs()
    {
        $logs = AuditLog::with('user')->latest()->paginate(25);
        return view('admin.logs.index', compact('logs'));
    }

    public function handleReschedule(Request $request, $id)
    {
        $reschedule = RescheduleRequest::with('booking')->findOrFail($id);
        $action = $request->input('action'); // approve or reject

        if ($action === 'approve') {
            $booking = $reschedule->booking;

            // Re-check collision
            if (BookingService::checkCollision($reschedule->requested_court_id, $reschedule->requested_date->toDateString(), $reschedule->requested_jam_mulai, $reschedule->requested_jam_selesai, $booking->id)) {
                return back()->with('error', 'Gagal approve: Slot tersebut sudah diambil oleh reservasi lain.');
            }

            $booking->update([
                'court_id' => $reschedule->requested_court_id,
                'tanggal_main' => $reschedule->requested_date,
                'jam_mulai' => $reschedule->requested_jam_mulai,
                'jam_selesai' => $reschedule->requested_jam_selesai,
            ]);

            $reschedule->update(['status' => 'Disetujui', 'admin_note' => $request->admin_note]);

            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'user_id' => Auth::id(),
                'status_lama' => $booking->status_booking,
                'status_baru' => $booking->status_booking,
                'keterangan' => "Reschedule disetujui ke tanggal {$reschedule->requested_date->toDateString()} {$reschedule->requested_jam_mulai}.",
            ]);

            AuditLogService::log("Menyetujui reschedule booking {$booking->nomor_booking}", 'Booking', $booking->id);

            return back()->with('success', 'Permintaan reschedule disetujui!');
        } else {
            $reschedule->update(['status' => 'Ditolak', 'admin_note' => $request->admin_note]);
            AuditLogService::log("Menolak reschedule booking #{$reschedule->booking_id}", 'Booking', $reschedule->booking_id);
            return back()->with('success', 'Permintaan reschedule ditolak.');
        }
    }

    public function handleCancellation(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        $action = $request->input('action'); // approve or reject

        if ($action === 'approve') {
            $booking->update([
                'status_booking' => 'Batal',
                'cancellation_status' => 'Approved',
                'alasan_batal' => $booking->cancellation_reason ?? 'Dibatalkan atas permintaan customer.',
            ]);

            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'user_id' => Auth::id(),
                'status_lama' => 'Cancellation Requested',
                'status_baru' => 'Batal',
                'keterangan' => 'Pembatalan disetujui oleh Admin.',
            ]);

            AuditLogService::log("Menyetujui pembatalan booking {$booking->nomor_booking}", 'Booking', $booking->id);

            return back()->with('success', 'Booking berhasil dibatalkan.');
        } else {
            $booking->update([
                'cancellation_status' => 'Rejected',
            ]);
            AuditLogService::log("Menolak pembatalan booking {$booking->nomor_booking}", 'Booking', $booking->id);
            return back()->with('success', 'Permintaan pembatalan ditolak.');
        }
    }
}
