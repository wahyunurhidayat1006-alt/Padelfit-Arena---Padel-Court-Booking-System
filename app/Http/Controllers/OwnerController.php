<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Court;
use App\Models\Expense;
use App\Models\AdditionalService;
use App\Models\Promo;
use App\Models\Customer;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class OwnerController extends Controller
{
    public function dashboard(Request $request)
    {
        $period = $request->input('period', '30days'); // 7days, 30days, 3months, 6months, 1year

        $now = now();
        switch ($period) {
            case '7days':
                $startDate = $now->copy()->subDays(6)->startOfDay();
                $prevStartDate = $startDate->copy()->subDays(7);
                $prevEndDate = $startDate->copy()->subSecond();
                $daysCount = 7;
                break;
            case '3months':
                $startDate = $now->copy()->subMonths(3)->startOfDay();
                $prevStartDate = $startDate->copy()->subMonths(3);
                $prevEndDate = $startDate->copy()->subSecond();
                $daysCount = 90;
                break;
            case '6months':
                $startDate = $now->copy()->subMonths(6)->startOfDay();
                $prevStartDate = $startDate->copy()->subMonths(6);
                $prevEndDate = $startDate->copy()->subSecond();
                $daysCount = 180;
                break;
            case '1year':
                $startDate = $now->copy()->subYear()->startOfDay();
                $prevStartDate = $startDate->copy()->subYear();
                $prevEndDate = $startDate->copy()->subSecond();
                $daysCount = 365;
                break;
            case '30days':
            default:
                $period = '30days';
                $startDate = $now->copy()->subDays(29)->startOfDay();
                $prevStartDate = $startDate->copy()->subDays(30);
                $prevEndDate = $startDate->copy()->subSecond();
                $daysCount = 30;
                break;
        }

        // 1. Revenue Metrics
        $todayRevenue = Payment::whereDate('tanggal_pembayaran', $now->toDateString())
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');

        $thisWeekRevenue = Payment::whereBetween('tanggal_pembayaran', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()])
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');

        $thisMonthRevenue = Payment::whereMonth('tanggal_pembayaran', $now->month)
            ->whereYear('tanggal_pembayaran', $now->year)
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');

        $thisYearRevenue = Payment::whereYear('tanggal_pembayaran', $now->year)
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');

        // Period Revenue
        $revenueThisPeriod = Payment::whereBetween('tanggal_pembayaran', [$startDate, $now])
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');

        $revenuePrevPeriod = Payment::whereBetween('tanggal_pembayaran', [$prevStartDate, $prevEndDate])
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');

        $revenueGrowth = 0;
        if ($revenuePrevPeriod > 0) {
            $revenueGrowth = round((($revenueThisPeriod - $revenuePrevPeriod) / $revenuePrevPeriod) * 100, 2);
        } elseif ($revenueThisPeriod > 0) {
            $revenueGrowth = 100;
        }

        // Gross & Net Revenue for Period
        $periodBookings = Booking::whereBetween('created_at', [$startDate, $now])
            ->where('status_booking', '!=', 'Batal')
            ->get();

        $courtRevenue = $periodBookings->sum('total_biaya_lapangan');
        $serviceRevenue = $periodBookings->sum('total_biaya_layanan');
        $grossRevenue = $courtRevenue + $serviceRevenue;
        $totalDiscounts = $periodBookings->sum('discount_amount');
        $netRevenue = max(0, $grossRevenue - $totalDiscounts);

        // Operating Expenses
        $totalExpenses = Expense::whereBetween('date', [$startDate->toDateString(), $now->toDateString()])->sum('amount');
        
        // True Profit / Loss
        $profitLoss = $netRevenue - $totalExpenses;

        // Bookings Stats
        $totalBookingsCount = $periodBookings->count();
        $completedBookingsCount = $periodBookings->where('status_booking', 'Selesai')->count();
        $pendingBookingsCount = $periodBookings->whereIn('status_booking', ['Menunggu Pembayaran', 'Menunggu Verifikasi'])->count();
        $cancelledBookingsCount = Booking::whereBetween('created_at', [$startDate, $now])->where('status_booking', 'Batal')->count();

        // Outstanding Total
        $totalOutstanding = 0;
        foreach (Booking::where('status_booking', '!=', 'Batal')->get() as $b) {
            $totalOutstanding += $b->outstanding;
        }

        // Court Utilization Rate across all 8 courts
        // Operating hours: 14 hours/day (07:00 to 21:00)
        $availableHoursPerCourt = $daysCount * 14;
        $courts = Court::orderBy('kode_lapangan')->get();
        $courtUtilization = [];

        foreach ($courts as $c) {
            $bookedHours = Booking::where('court_id', $c->id)
                ->whereBetween('tanggal_main', [$startDate->toDateString(), $now->toDateString()])
                ->whereIn('status_booking', ['Dikonfirmasi', 'Check-in', 'Playing', 'Selesai'])
                ->sum('durasi');

            $rate = $availableHoursPerCourt > 0 ? round(($bookedHours / $availableHoursPerCourt) * 100, 1) : 0;
            $courtUtilization[] = [
                'court' => $c,
                'booked_hours' => $bookedHours,
                'available_hours' => $availableHoursPerCourt,
                'rate' => min(100, $rate),
            ];
        }

        // Service Analytics
        $serviceStats = AdditionalService::all()->map(function ($s) use ($startDate, $now) {
            $items = \App\Models\BookingAdditionalService::where('additional_service_id', $s->id)
                ->whereHas('booking', function ($q) use ($startDate, $now) {
                    $q->whereBetween('created_at', [$startDate, $now])->where('status_booking', '!=', 'Batal');
                })->get();
            return [
                'service' => $s,
                'qty' => $items->sum('qty'),
                'revenue' => $items->sum('subtotal'),
            ];
        })->sortByDesc('revenue');

        // Customer Analytics
        $totalCustomers = Customer::count();
        $newCustomers = Customer::whereBetween('created_at', [$startDate, $now])->count();
        $topSpenders = Customer::withCount('bookings')
            ->with(['bookings' => function ($q) {
                $q->where('status_booking', '!=', 'Batal');
            }])
            ->get()
            ->map(function ($c) {
                $totalSpent = $c->bookings->sum('grand_total');
                return [
                    'customer' => $c,
                    'total_spent' => $totalSpent,
                    'bookings_count' => $c->bookings_count,
                ];
            })
            ->sortByDesc('total_spent')
            ->take(5);

        // Daily Trend Data for Chart
        $chartDays = min(14, $daysCount);
        $chartLabels = [];
        $chartData = [];
        for ($i = $chartDays - 1; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i);
            $chartLabels[] = $d->format('d M');
            $dailySum = Payment::whereDate('tanggal_pembayaran', $d->toDateString())
                ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
                ->sum('jumlah_bayar');
            $chartData[] = (float)$dailySum;
        }

        return view('owner.dashboard', compact(
            'period',
            'todayRevenue',
            'thisWeekRevenue',
            'thisMonthRevenue',
            'thisYearRevenue',
            'revenueThisPeriod',
            'revenuePrevPeriod',
            'revenueGrowth',
            'courtRevenue',
            'serviceRevenue',
            'grossRevenue',
            'totalDiscounts',
            'netRevenue',
            'totalExpenses',
            'profitLoss',
            'totalBookingsCount',
            'completedBookingsCount',
            'pendingBookingsCount',
            'cancelledBookingsCount',
            'totalOutstanding',
            'courtUtilization',
            'serviceStats',
            'totalCustomers',
            'newCustomers',
            'topSpenders',
            'chartLabels',
            'chartData'
        ));
    }

    public function utilization()
    {
        $now = now();
        $startDate = $now->copy()->subDays(30);
        $courts = Court::orderBy('kode_lapangan')->get();
        $courtUtilization = [];

        foreach ($courts as $c) {
            $bookedHours = Booking::where('court_id', $c->id)
                ->whereBetween('tanggal_main', [$startDate->toDateString(), $now->toDateString()])
                ->whereIn('status_booking', ['Dikonfirmasi', 'Check-in', 'Playing', 'Selesai'])
                ->sum('durasi');

            $availableHours = 30 * 14;
            $rate = round(($bookedHours / $availableHours) * 100, 1);
            $courtUtilization[] = [
                'court' => $c,
                'booked_hours' => $bookedHours,
                'available_hours' => $availableHours,
                'rate' => min(100, $rate),
            ];
        }

        return view('owner.utilization', compact('courtUtilization'));
    }

    public function expenses()
    {
        $expenses = Expense::latest('date')->paginate(15);
        $categories = ['Electricity', 'AC', 'Maintenance', 'Salary', 'Cleaning', 'Internet', 'Water', 'Equipment', 'Marketing', 'Other'];
        $totalThisMonth = Expense::whereMonth('date', now()->month)->whereYear('date', now()->year)->sum('amount');

        return view('owner.expenses.index', compact('expenses', 'categories', 'totalThisMonth'));
    }

    public function storeExpense(Request $request)
    {
        $request->validate([
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'description' => 'required|string|max:500',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('expenses', 'public');
        }

        $expense = Expense::create([
            'category' => $request->category,
            'amount' => $request->amount,
            'date' => $request->date,
            'description' => $request->description,
            'attachment' => $attachmentPath,
            'user_id' => Auth::id(),
        ]);

        AuditLogService::log("Mencatat pengeluaran operasional: {$expense->category} - Rp " . number_format($expense->amount, 0, ',', '.'), 'Expense', $expense->id);

        return back()->with('success', 'Biaya operasional berhasil dicatat.');
    }

    public function reports(Request $request)
    {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $payments = Payment::whereBetween('tanggal_pembayaran', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->with(['booking.customer', 'booking.court'])
            ->latest('tanggal_pembayaran')
            ->get();

        $expenses = Expense::whereBetween('date', [$startDate, $endDate])->latest('date')->get();

        $grossRevenue = $payments->sum('jumlah_bayar');
        $totalExpenses = $expenses->sum('amount');
        $netProfit = $grossRevenue - $totalExpenses;

        return view('owner.reports.index', compact('payments', 'expenses', 'grossRevenue', 'totalExpenses', 'netProfit', 'startDate', 'endDate'));
    }
}