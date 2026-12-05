<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Review;
use App\Models\Promo;
use App\Models\Court;
use App\Models\RescheduleRequest;
use App\Services\AuditLogService;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Exception;

class CustomerController extends Controller
{
    protected function getCustomer()
    {
        $user = Auth::user();
        $customer = $user->customer;
        if (!$customer) {
            $customer = \App\Models\Customer::create([
                'user_id' => $user->id,
                'nama_pelanggan' => $user->name,
                'email' => $user->email,
                'no_hp' => '08123456789',
                'status' => 'aktif',
            ]);
        }
        return $customer;
    }

    public function index()
    {
        $user = Auth::user();
        $customer = $this->getCustomer();

        $upcomingBookings = Booking::where('customer_id', $customer->id)
            ->whereIn('status_booking', ['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Dikonfirmasi', 'Check-in', 'Playing'])
            ->where('tanggal_main', '>=', now()->toDateString())
            ->with(['court', 'payments'])
            ->orderBy('tanggal_main')
            ->orderBy('jam_mulai')
            ->take(3)
            ->get();

        $recentBookings = Booking::where('customer_id', $customer->id)
            ->with(['court', 'payments'])
            ->latest()
            ->take(5)
            ->get();

        $totalOutstanding = 0;
        foreach (Booking::where('customer_id', $customer->id)->where('status_booking', '!=', 'Batal')->get() as $b) {
            $totalOutstanding += $b->outstanding;
        }

        $unreadNotificationsCount = Notification::where('user_id', $user->id)->where('is_read', false)->count();
        $activePromos = Promo::where('status', 'active')->where(function ($q) {
            $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString());
        })->take(2)->get();

        return view('customer.dashboard', compact(
            'user',
            'customer',
            'upcomingBookings',
            'recentBookings',
            'totalOutstanding',
            'unreadNotificationsCount',
            'activePromos'
        ));
    }

    public function bookings(Request $request)
    {
        $customer = $this->getCustomer();
        $status = $request->input('status', 'all');

        $query = Booking::where('customer_id', $customer->id)->with(['court', 'payments', 'invoice'])->latest();

        if ($status === 'pending') {
            $query->whereIn('status_booking', ['Menunggu Pembayaran', 'Menunggu Verifikasi']);
        } elseif ($status === 'confirmed') {
            $query->where('status_booking', 'Dikonfirmasi');
        } elseif ($status === 'completed') {
            $query->where('status_booking', 'Selesai');
        } elseif ($status === 'cancelled') {
            $query->where('status_booking', 'Batal');
        }

        $bookings = $query->paginate(10)->withQueryString();

        return view('customer.bookings.index', compact('bookings', 'status'));
    }

    public function showBooking($id)
    {
        $customer = $this->getCustomer();
        $booking = Booking::with([
            'court',
            'items',
            'additionalServices.additionalService',
            'payments' => function ($q) {
                $q->latest();
            },
            'invoice',
            'review',
            'rescheduleRequests' => function ($q) {
                $q->latest();
            }
        ])->where('customer_id', $customer->id)->findOrFail($id);

        $bank = config('padelfit.bank_account');

        return view('customer.bookings.show', compact('booking', 'bank'));
    }

    public function uploadProof(Request $request, $id)
    {
        $customer = $this->getCustomer();

        $booking = Booking::where('customer_id', $customer->id)
            ->findOrFail($id);

        $request->validate([
            'payment_type' => 'required|in:DP,Pelunasan',
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'payment_proof.required' => 'Unggah berkas bukti pembayaran.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, atau PDF.',
            'payment_proof.max' => 'Ukuran file maksimal adalah 5MB.',
        ]);

        $paymentType = $request->input('payment_type');

        /*
     * DP
     */
        if ($paymentType === 'DP') {
            $payment = $booking->payments()
                ->where('jenis_pembayaran', 'DP')
                ->latest()
                ->first();

            /*
         * Payment DP yang sudah diproses tidak boleh
         * diganti dengan bukti baru.
         *
         * Ditolak = boleh upload ulang.
         */
            if ($payment && in_array($payment->status_pembayaran, [
                'Menunggu Verifikasi',
                'Valid',
                'Berhasil',
            ], true)) {
                return back()->with(
                    'error',
                    'Bukti pembayaran DP sedang diproses atau sudah berhasil diverifikasi. Upload ulang tidak diperbolehkan.'
                );
            }

            $filePath = $request->file('payment_proof')
                ->store('payment-proofs', 'public');

            if ($payment) {
                // Payment sebelumnya Ditolak → gunakan payment yang sama
                $payment->update([
                    'bukti_pembayaran' => $filePath,
                    'status_pembayaran' => 'Menunggu Verifikasi',
                    'tanggal_pembayaran' => now(),
                    'alasan_ditolak' => null,
                ]);
            } else {
                $payment = Payment::create([
                    'nomor_pembayaran' => 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                    'booking_id' => $booking->id,
                    'jenis_pembayaran' => 'DP',
                    'total_tagihan' => $booking->grand_total,
                    'jumlah_bayar' => $booking->dp_amount,
                    'metode_pembayaran' => 'Transfer Bank BCA',
                    'bukti_pembayaran' => $filePath,
                    'status_pembayaran' => 'Menunggu Verifikasi',
                    'tanggal_pembayaran' => now(),
                ]);
            }
        }

        /*
     * Pelunasan
     */ else {
            $hasVerifiedDp = $booking->payments()
                ->where('jenis_pembayaran', 'DP')
                ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
                ->exists();

            if (!$hasVerifiedDp) {
                return back()->with(
                    'error',
                    'Pelunasan belum dapat dilakukan karena pembayaran DP belum diverifikasi.'
                );
            }

            $outstanding = $booking->outstanding;

            if ($outstanding <= 0) {
                return back()->with(
                    'error',
                    'Tagihan booking ini sudah lunas.'
                );
            }

            /*
         * Jangan membuat payment pelunasan kedua
         * jika payment sebelumnya masih menunggu verifikasi.
         */
            $pendingSettlement = $booking->payments()
                ->where('jenis_pembayaran', 'Pelunasan')
                ->where('status_pembayaran', 'Menunggu Verifikasi')
                ->latest()
                ->first();

            if ($pendingSettlement) {
                return back()->with(
                    'error',
                    'Bukti pelunasan sedang menunggu verifikasi Admin. Upload ulang tidak diperbolehkan.'
                );
            }

            $filePath = $request->file('payment_proof')
                ->store('payment-proofs', 'public');

            $payment = Payment::create([
                'nomor_pembayaran' => 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                'booking_id' => $booking->id,
                'jenis_pembayaran' => 'Pelunasan',
                'total_tagihan' => $booking->grand_total,
                'jumlah_bayar' => $outstanding,
                'metode_pembayaran' => 'Transfer Bank BCA',
                'bukti_pembayaran' => $filePath,
                'status_pembayaran' => 'Menunggu Verifikasi',
                'tanggal_pembayaran' => now(),
            ]);
        }

        $booking->update([
            'status_booking' => 'Menunggu Verifikasi',
        ]);

        AuditLogService::log(
            "Mengunggah bukti pembayaran {$paymentType} untuk booking {$booking->nomor_booking}",
            'Payment',
            $booking->id,
            Auth::user()
        );

        Notification::create([
            'user_id' => Auth::id(),
            'title' => "Bukti Pembayaran {$paymentType} Terkirim",
            'message' => "Bukti pembayaran {$paymentType} Anda untuk reservasi {$booking->nomor_booking} sedang dalam proses verifikasi Admin.",
            'type' => 'payment_uploaded',
            'link' => route('customer.bookings.show', $booking->id),
        ]);

        // Buat pesan WhatsApp setelah bukti pembayaran berhasil diunggah.
        $whatsappNumber = config('padelfit.whatsapp_admin');

        $jumlahBayar = $payment->jumlah_bayar;

        $whatsappMessage = "Halo Admin PadelFit Arena,%0A%0A"
            . "Saya sudah mengunggah bukti pembayaran.%0A%0A"
            . "Booking: {$booking->nomor_booking}%0A"
            . "Jenis Pembayaran: {$paymentType}%0A"
            . "Jumlah: Rp " . number_format($jumlahBayar, 0, ',', '.') . "%0A"
            . "Status: Menunggu Verifikasi%0A%0A"
            . "Mohon dilakukan verifikasi. Terima kasih.";

        $whatsappUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . $whatsappMessage;

        return redirect()
            ->route('customer.bookings.show', $booking->id)
            ->with('success', "Bukti transfer {$paymentType} berhasil diunggah! Mohon menunggu verifikasi oleh tim kasir/admin.")
            ->with('whatsapp_redirect', $whatsappUrl);
    }
    public function uploadGuestProof(Request $request, string $token)
{
    $request->validate([
        'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
    ], [
        'payment_proof.required' => 'Unggah berkas bukti pembayaran.',
        'payment_proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, atau PDF.',
        'payment_proof.max' => 'Ukuran file maksimal adalah 5MB.',
    ]);

    $booking = Booking::with('customer')
        ->where('qr_code_token', $token)
        ->firstOrFail();

    // Guest harus benar-benar tidak terhubung ke user account.
    if ($booking->customer->user_id !== null) {
        abort(403);
    }

    // Jangan menerima pembayaran untuk booking yang sudah dibatalkan.
    if ($booking->status_booking === 'Batal') {
        return back()->with('error', 'Booking ini sudah dibatalkan.');
    }

    // Pastikan booking belum lunas.
    if ($booking->outstanding <= 0) {
        return back()->with('error', 'Booking ini sudah lunas.');
    }

    // Guest hanya dapat mengunggah DP pada tahap pembayaran pertama.
    $verifiedDp = $booking->payments()
        ->where('jenis_pembayaran', 'DP')
        ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
        ->exists();

    if ($verifiedDp) {
        return back()->with(
            'error',
            'DP booking ini sudah diverifikasi. Untuk pelunasan, silakan hubungi Admin.'
        );
    }

    // Jangan menerima upload kedua ketika DP masih menunggu verifikasi.
    $pendingDp = $booking->payments()
        ->where('jenis_pembayaran', 'DP')
        ->where('status_pembayaran', 'Menunggu Verifikasi')
        ->latest()
        ->first();

    if ($pendingDp) {
        return back()->with(
            'error',
            'Bukti pembayaran DP sedang menunggu verifikasi Admin.'
        );
    }

    $filePath = $request->file('payment_proof')
        ->store('payment-proofs', 'public');

    $payment = Payment::create([
        'nomor_pembayaran' => 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
        'booking_id' => $booking->id,
        'jenis_pembayaran' => 'DP',
        'total_tagihan' => $booking->grand_total,
        'jumlah_bayar' => $booking->dp_amount,
        'metode_pembayaran' => 'Transfer Bank BCA',
        'bukti_pembayaran' => $filePath,
        'status_pembayaran' => 'Menunggu Verifikasi',
        'tanggal_pembayaran' => now(),
    ]);

    $booking->update([
        'status_booking' => 'Menunggu Verifikasi',
    ]);

    AuditLogService::log(
        "Guest mengunggah bukti pembayaran DP untuk booking {$booking->nomor_booking}",
        'Payment',
        $booking->id,
        null
    );

    $whatsappNumber = config('padelfit.whatsapp_admin');

    $whatsappMessage = "Halo Admin PadelFit Arena,%0A%0A"
        . "Saya sudah mengunggah bukti pembayaran.%0A%0A"
        . "Booking: {$booking->nomor_booking}%0A"
        . "Jenis Pembayaran: DP%0A"
        . "Jumlah: Rp " . number_format($payment->jumlah_bayar, 0, ',', '.') . "%0A"
        . "Status: Menunggu Verifikasi%0A%0A"
        . "Mohon dilakukan verifikasi. Terima kasih.";

    $whatsappUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . $whatsappMessage;

    return redirect()
        ->route('invoices.public-show', $booking->qr_code_token)
        ->with(
            'success',
            'Bukti transfer DP berhasil diunggah! Mohon menunggu verifikasi oleh tim kasir/admin.'
        )
        ->with('whatsapp_redirect', $whatsappUrl);
}
    public function requestCancel(Request $request, $id)
    {
        $customer = $this->getCustomer();
        $booking = Booking::where('customer_id', $customer->id)->findOrFail($id);

        if (in_array($booking->status_booking, ['Selesai', 'Batal'])) {
            return back()->with('error', 'Reservasi ini tidak dapat dibatalkan.');
        }

        $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:500',
        ]);

        $booking->update([
            'cancellation_status' => 'Cancellation Requested',
            'cancellation_reason' => $request->cancellation_reason,
        ]);

        AuditLogService::log("Mengajukan pembatalan booking {$booking->nomor_booking}", 'Booking', $booking->id, Auth::user());

        return back()->with('success', 'Permintaan pembatalan telah diajukan ke Admin.');
    }

    public function requestReschedule(Request $request, $id)
    {
        $customer = $this->getCustomer();
        $booking = Booking::where('customer_id', $customer->id)->findOrFail($id);

        $request->validate([
            'requested_date' => 'required|date|after_or_equal:today',
            'requested_court_id' => 'required|exists:courts,id',
            'requested_jam_mulai' => 'required',
            'reason' => 'nullable|string|max:500',
        ]);

        $newDate = $request->requested_date;
        $newCourtId = (int)$request->requested_court_id;
        $newJamMulai = Carbon::parse($request->requested_jam_mulai)->format('H:i:s');
        $newJamSelesai = Carbon::parse($newJamMulai)->addHours($booking->durasi)->format('H:i:s');

        // Check collision
        if (BookingService::checkCollision($newCourtId, $newDate, $newJamMulai, $newJamSelesai, $booking->id)) {
            return back()->with('error', 'Slot waktu dan lapangan yang Anda pilih untuk reschedule sudah terisi. Silakan pilih waktu lain.');
        }

        RescheduleRequest::create([
            'booking_id' => $booking->id,
            'requested_date' => $newDate,
            'requested_jam_mulai' => $newJamMulai,
            'requested_jam_selesai' => $newJamSelesai,
            'requested_court_id' => $newCourtId,
            'reason' => $request->reason,
            'status' => 'Menunggu',
        ]);

        AuditLogService::log("Mengajukan reschedule booking {$booking->nomor_booking}", 'Booking', $booking->id, Auth::user());

        return back()->with('success', 'Permintaan reschedule berhasil diajukan dan sedang menunggu persetujuan Admin.');
    }

    public function invoices()
    {
        $customer = $this->getCustomer();
        $invoices = Invoice::whereHas('booking', function ($q) use ($customer) {
            $q->where('customer_id', $customer->id);
        })->with(['booking.court', 'payment'])->latest()->paginate(10);

        return view('customer.invoices.index', compact('invoices'));
    }

    public function showInvoice($id)
    {
        $invoice = Invoice::with(['booking.customer', 'booking.court', 'booking.items', 'booking.additionalServices.additionalService', 'booking.payments', 'payment'])->findOrFail($id);

        // Security check: must be authenticated
        if (!Auth::check()) {
            abort(403, 'Akses Ditolak: Silakan masuk terlebih dahulu.');
        }

        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isOwner()) {
            $customer = $this->getCustomer();
            if ($invoice->booking->customer_id != $customer->id) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki akses ke invoice ini.');
            }
        }

        return view('customer.invoices.show', compact('invoice'));
    }

    public function showPublicInvoice(string $token)
    {
        $booking = Booking::with([
            'customer',
            'court',
            'items',
            'additionalServices.additionalService',
            'payments',
            'invoice.payment'
        ])->where('qr_code_token', $token)->firstOrFail();

        $invoice = $booking->invoice;
        if (!$invoice) {
            $payment = $booking->latestPayment ?? $booking->payments()->latest()->first();
            $invoice = new Invoice([
                'nomor_invoice' => 'PROFORMA-' . $booking->nomor_booking,
                'tanggal_invoice' => $booking->created_at ?? now(),
                'total_bayar' => $payment ? $payment->jumlah_bayar : $booking->dp_amount,
            ]);
            $invoice->setRelation('booking', $booking);
            $invoice->setRelation('payment', $payment);
        }

        return view('customer.invoices.show', compact('invoice'));
    }

    public function notifications()
    {
        $notifications = Notification::where('user_id', Auth::id())->latest()->paginate(15);
        Notification::where('user_id', Auth::id())->where('is_read', false)->update(['is_read' => true]);

        return view('customer.notifications.index', compact('notifications'));
    }

    public function reviews()
    {
        $customer = $this->getCustomer();
        $completedBookingsWithoutReview = Booking::where('customer_id', $customer->id)
            ->where('status_booking', 'Selesai')
            ->whereDoesntHave('review')
            ->with('court')
            ->get();

        $submittedReviews = Review::where('customer_id', $customer->id)
            ->with(['booking', 'court'])
            ->latest()
            ->get();

        return view('customer.reviews.index', compact('completedBookingsWithoutReview', 'submittedReviews'));
    }

    public function storeReview(Request $request, $bookingId)
    {
        $customer = $this->getCustomer();
        $booking = Booking::where('customer_id', $customer->id)->findOrFail($bookingId);

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:5|max:1000',
        ]);

        Review::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'customer_id' => $customer->id,
                'court_id' => $booking->court_id,
                'rating' => $request->rating,
                'comment' => $request->comment,
                'status' => 'pending',
            ]
        );

        AuditLogService::log("Memberikan ulasan untuk booking {$booking->nomor_booking}", 'Review', $booking->id, Auth::user());

        return back()->with('success', 'Terima kasih atas ulasan Anda! Ulasan akan tampil di website setelah dimoderasi.');
    }

    public function profile()
    {
        $user = Auth::user();
        $customer = $this->getCustomer();
        return view('customer.profile.index', compact('user', 'customer'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $customer = $this->getCustomer();

        $request->validate([
            'name' => 'required|string|max:255',
            'no_hp' => 'required|string|max:20',
            'alamat' => 'nullable|string|max:500',
        ]);

        $user->update(['name' => $request->name]);
        $customer->update([
            'nama_pelanggan' => $request->name,
            'no_hp' => $request->no_hp,
            'alamat' => $request->alamat,
        ]);

        AuditLogService::log("Memperbarui profil akun", 'Profile', $user->id, $user);

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak cocok.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        AuditLogService::log("Mengubah kata sandi akun", 'Auth', $user->id, $user);

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }
}
