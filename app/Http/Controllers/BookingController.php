<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\AdditionalService;
use App\Models\Promo;
use App\Models\Booking;
use App\Models\Customer;
use App\Services\BookingService;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $selectedDate = $request->input('date', now()->toDateString());
        
        // Ensure date is not in past
        if ($selectedDate < now()->toDateString()) {
            $selectedDate = now()->toDateString();
        }

        $courts = Court::where('status', 'aktif')->orderBy('kode_lapangan')->get();
        $services = AdditionalService::where('status', 'aktif')->get();
        $promos = Promo::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString());
            })->get();

        // Operating hours: 07:00 to 21:00 (14 slots of 1-hour)
        $timeSlots = [];
        for ($h = 7; $h <= 20; $h++) {
            $timeSlots[] = sprintf('%02d:00', $h);
        }

        // Fetch Booked Slots on selected date
        $bookedSlots = [];
        $activeBookings = Booking::whereDate('tanggal_main', $selectedDate)
            ->whereIn('status_booking', [
                'Menunggu Pembayaran',
                'Menunggu Verifikasi',
                'Dikonfirmasi',
                'Check-in',
                'Playing',
                'Selesai'
            ])
            ->get();

        foreach ($activeBookings as $b) {
            $startHour = (int)substr($b->jam_mulai, 0, 2);
            $endHour = (int)substr($b->jam_selesai, 0, 2);
            for ($h = $startHour; $h < $endHour; $h++) {
                $timeFormatted = sprintf('%02d:00', $h);
                $bookedSlots[] = $b->court_id . '-' . $timeFormatted;
            }
        }

        $selectedCourtId = $request->input('court_id', $courts->first()?->id);

        return view('booking', compact(
            'courts',
            'services',
            'promos',
            'selectedDate',
            'timeSlots',
            'bookedSlots',
            'selectedCourtId'
        ));
    }

    public function checkPrice(Request $request)
    {
        $request->validate([
            'court_id' => 'required|exists:courts,id',
            'tanggal_main' => 'required|date',
            'jam_mulai' => 'required',
            'durasi' => 'required|integer|min:1|max:6',
        ]);

        $court = Court::findOrFail($request->court_id);
        $date = $request->tanggal_main;
        $jamMulai = Carbon::parse($request->jam_mulai)->format('H:i:s');
        $durasi = (int)$request->durasi;
        $jamSelesai = Carbon::parse($jamMulai)->addHours($durasi)->format('H:i:s');

        // Check collision
        $isCollision = BookingService::checkCollision($court->id, $date, $jamMulai, $jamSelesai);

        $courtCalc = BookingService::calculateCourtPrice($court, $date, $jamMulai, $durasi);
        $totalCourt = $courtCalc['total_biaya_lapangan'];

        $servicesData = $request->input('services', []);
        $servicesCalc = BookingService::calculateServices($servicesData);
        $totalServices = $servicesCalc['total_biaya_layanan'];

        $subtotal = $totalCourt + $totalServices;

        $promoCode = $request->input('promo_code');
        $customerId = Auth::user()?->customer?->id;
        $promoCalc = BookingService::applyPromo($promoCode, $subtotal, $customerId);
        $discount = $promoCalc['discount_amount'];

        $grandTotal = max(0, $subtotal - $discount);
        $dpAmount = round($grandTotal * 0.5);

        return response()->json([
            'is_collision' => $isCollision,
            'collision_message' => $isCollision ? 'Slot jam yang Anda pilih bentrok dengan pesanan lain.' : null,
            'court_subtotal' => $totalCourt,
            'services_subtotal' => $totalServices,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'promo_message' => $promoCalc['message'],
            'grand_total' => $grandTotal,
            'dp_amount' => $dpAmount,
            'jam_selesai' => substr($jamSelesai, 0, 5),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'court_id' => 'required|exists:courts,id',
            'tanggal_main' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required',
            'durasi' => 'required|integer|min:1|max:6',
            'nama_pelanggan' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'no_hp' => 'required|string|min:8|max:20',
        ], [
            'tanggal_main.after_or_equal' => 'Tanggal bermain tidak boleh di masa lampau.',
            'nama_pelanggan.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        try {
            // Resolve Customer
            if (Auth::check()) {
                $user = Auth::user();
                $customer = $user->customer;
                if (!$customer) {
                    $customer = Customer::create([
                        'user_id' => $user->id,
                        'nama_pelanggan' => $request->nama_pelanggan,
                        'email' => $user->email,
                        'no_hp' => $request->no_hp,
                        'status' => 'aktif',
                    ]);
                } else {
                    $customer->update([
                        'nama_pelanggan' => $request->nama_pelanggan,
                        'no_hp' => $request->no_hp,
                    ]);
                }
            } else {
                // Check if email already registered as user
                $existingCustomer = Customer::where('email', $request->email)->first();
                if ($existingCustomer) {
                    $customer = $existingCustomer;
                    $customer->update([
                        'nama_pelanggan' => $request->nama_pelanggan,
                        'no_hp' => $request->no_hp,
                    ]);
                } else {
                    $customer = Customer::create([
                        'user_id' => null,
                        'nama_pelanggan' => $request->nama_pelanggan,
                        'email' => $request->email,
                        'no_hp' => $request->no_hp,
                        'status' => 'aktif',
                    ]);
                }
            }

            // Create Booking via BookingService inside DB::transaction()
            $result = BookingService::createBooking($customer, [
                'court_id' => $request->court_id,
                'tanggal_main' => $request->tanggal_main,
                'jam_mulai' => $request->jam_mulai,
                'durasi' => $request->durasi,
                'services' => $request->input('services', []),
                'promo_code' => $request->input('promo_code'),
            ]);

            $booking = $result['booking'];
            $whatsappUrl = $result['whatsapp_url'];

            // Flash WhatsApp URL for auto-redirect or quick link
            session()->flash('whatsapp_url', $whatsappUrl);
            session()->flash('success', "Reservasi {$booking->nomor_booking} berhasil dibuat! Silakan transfer DP sebesar Rp " . number_format($booking->dp_amount, 0, ',', '.') . ".");

            if (Auth::check()) {
                return redirect()->route('customer.bookings.show', $booking->id)
                    ->with('whatsapp_redirect', $whatsappUrl);
            } else {
                return redirect()->away($whatsappUrl);
            }

        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}