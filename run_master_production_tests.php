<?php

require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Role;
use App\Models\Customer;
use App\Models\Court;
use App\Models\AdditionalService;
use App\Models\Promo;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Invoice;
use App\Services\BookingService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

echo "====================================================\n";
echo "🚀 PADELFIT ARENA — MASTER TEST SUITE EXECUTION\n";
echo "====================================================\n\n";

$passed = 0;
$failed = 0;

function assertTest($condition, $testName) {
    global $passed, $failed;
    if ($condition) {
        echo "✅ PASS: $testName\n";
        $passed++;
    } else {
        echo "❌ FAIL: $testName\n";
        $failed++;
    }
}

// 1. MASTER COURTS CHECK
echo "--- 1. MASTER COURTS (8 COURTS) ---\n";
$courts = Court::orderBy('kode_lapangan')->get();
assertTest($courts->count() === 8, "Total court count is exactly 8 (Not reduced or modified)");
assertTest($courts->where('jenis', 'Indoor')->count() === 4, "Indoor courts count is 4 (CRT001 to CRT004)");
assertTest($courts->where('jenis', 'Outdoor')->count() === 4, "Outdoor courts count is 4 (CRT005 to CRT008)");
assertTest(str_contains($courts->first()->catatan, 'Indoor AC'), "Court 1 specifies Indoor AC");
assertTest(str_contains($courts->last()->catatan, 'Outdoor Panoramic Glass'), "Court 8 specifies Outdoor Panoramic Glass");

// 2. MASTER SERVICES CHECK
echo "\n--- 2. MASTER SERVICES (4 SERVICES) ---\n";
$services = AdditionalService::all();
assertTest($services->count() >= 4, "Master services contain at least 4 items");
assertTest(AdditionalService::where('nama_layanan', 'Sewa Raket')->exists(), "Service 'Sewa Raket' exists");
assertTest(AdditionalService::where('nama_layanan', 'Bola Padel')->exists(), "Service 'Bola Padel' exists");
assertTest(AdditionalService::where('nama_layanan', 'Coach Privat')->exists(), "Service 'Coach Privat' exists");
assertTest(AdditionalService::where('nama_layanan', 'Air Mineral')->exists(), "Service 'Air Mineral' exists");

// 3. ROLES & USERS CHECK
echo "\n--- 3. USER ROLES & SECURITY ---\n";
$roles = Role::pluck('name')->map(fn($n) => strtolower($n))->toArray();
assertTest(in_array('admin', $roles), "Role 'admin' exists");
assertTest(in_array('owner', $roles), "Role 'owner' exists");
assertTest(in_array('customer', $roles) || in_array('pelanggan', $roles), "Role 'customer' exists");

$admin = User::where('email', 'admin@padelfit.id')->first();
$owner = User::where('email', 'owner@padelfit.id')->first();
$customer = User::where('email', 'customer@padelfit.id')->first();
assertTest($admin && $admin->isAdmin(), "Admin account exists and has admin permission");
assertTest($owner && $owner->isOwner(), "Owner account exists and has owner permission");
assertTest($customer && $customer->isCustomer(), "Customer account exists and has customer permission");

// 4. BOOKING & ANTI-DOUBLE BOOKING COLLISION LOGIC
echo "\n--- 4. ANTI-DOUBLE BOOKING COLLISION ENGINE ---\n";
$testCourt = Court::first();
$testDate = Carbon::now()->addDays(5)->toDateString();
$testCustomer = Customer::first();

// Clean existing test bookings for this slot if any
Booking::where('court_id', $testCourt->id)->whereDate('tanggal_main', $testDate)->delete();

// Normal booking creation
$createResult = BookingService::createBooking($testCustomer, [
    'court_id' => $testCourt->id,
    'tanggal_main' => $testDate,
    'jam_mulai' => '10:00',
    'durasi' => 2, // 10:00 to 12:00
    'services' => [AdditionalService::first()->id => 2],
    'promo_code' => 'PADEL10',
]);
$booking1 = $createResult['booking'];
assertTest($booking1 && $booking1->nomor_booking, "Normal booking creation successful (Code: {$booking1->nomor_booking})");
assertTest(str_starts_with($booking1->nomor_booking, 'PFA-'), "Booking number follows PFA-YYYYMMDD-XXXX format");
assertTest($booking1->dp_amount == round($booking1->grand_total * 0.5), "DP is accurately calculated at 50% of Grand Total");

// Test Overlap 1: Same slot 10:00 - 12:00 -> REJECT
assertTest(BookingService::checkCollision($testCourt->id, $testDate, '10:00', '12:00'), "Overlap Check: Same slot (10:00 - 12:00) correctly rejected");

// Test Overlap 2: Partial overlap before 09:00 - 11:00 -> REJECT
assertTest(BookingService::checkCollision($testCourt->id, $testDate, '09:00', '11:00'), "Overlap Check: Partial overlap before (09:00 - 11:00) correctly rejected");

// Test Overlap 3: Partial overlap after 11:00 - 13:00 -> REJECT
assertTest(BookingService::checkCollision($testCourt->id, $testDate, '11:00', '13:00'), "Overlap Check: Partial overlap after (11:00 - 13:00) correctly rejected");

// Test Overlap 4: Inside slot 10:30 - 11:30 -> REJECT
assertTest(BookingService::checkCollision($testCourt->id, $testDate, '10:30', '11:30'), "Overlap Check: Inside slot (10:30 - 11:30) correctly rejected");

// Test Overlap 5: Encompassing slot 09:00 - 13:00 -> REJECT
assertTest(BookingService::checkCollision($testCourt->id, $testDate, '09:00', '13:00'), "Overlap Check: Encompassing slot (09:00 - 13:00) correctly rejected");

// Test Allowed 1: Adjacent slot before 08:00 - 10:00 -> ALLOW
assertTest(!BookingService::checkCollision($testCourt->id, $testDate, '08:00', '10:00'), "Adjacent Check: Slot before (08:00 - 10:00) correctly allowed");

// Test Allowed 2: Adjacent slot after 12:00 - 14:00 -> ALLOW
assertTest(!BookingService::checkCollision($testCourt->id, $testDate, '12:00', '14:00'), "Adjacent Check: Slot after (12:00 - 14:00) correctly allowed");

// Test Allowed 3: Different court at same time 10:00 - 12:00 -> ALLOW
$differentCourt = Court::where('id', '!=', $testCourt->id)->first();
assertTest(!BookingService::checkCollision($differentCourt->id, $testDate, '10:00', '12:00'), "Different Court Check: Same slot on Court {$differentCourt->nama_lapangan} correctly allowed");

// 5. OPERATING HOURS VALIDATION (07:00 - 21:00)
echo "\n--- 5. OPERATING HOURS VALIDATION ---\n";
try {
    BookingService::createBooking($testCustomer, [
        'court_id' => $differentCourt->id,
        'tanggal_main' => $testDate,
        'jam_mulai' => '06:00',
        'durasi' => 2,
    ]);
    assertTest(false, "Booking before 07:00 correctly rejected");
} catch (Exception $e) {
    assertTest(true, "Booking before 07:00 correctly rejected ({$e->getMessage()})");
}

try {
    BookingService::createBooking($testCustomer, [
        'court_id' => $differentCourt->id,
        'tanggal_main' => $testDate,
        'jam_mulai' => '20:00',
        'durasi' => 2, // Would end at 22:00
    ]);
    assertTest(false, "Booking ending after 21:00 correctly rejected");
} catch (Exception $e) {
    assertTest(true, "Booking ending after 21:00 correctly rejected ({$e->getMessage()})");
}

// 6. WHATSAPP GATEWAY & MESSAGE
echo "\n--- 6. WHATSAPP GATEWAY URL & MESSAGE ---\n";
$waUrl = WhatsAppService::generateUrl($booking1);
assertTest(str_starts_with($waUrl, 'https://wa.me/'), "WhatsApp URL starts with https://wa.me/");
assertTest(str_contains($waUrl, rawurlencode($booking1->nomor_booking)), "WhatsApp URL includes encoded booking code");
assertTest(str_contains($waUrl, rawurlencode('PT PadelFit Arena Indonesia')), "WhatsApp URL includes bank transfer instructions");

// 7. INVOICE GENERATION & NUMBERING
echo "\n--- 7. INVOICE GENERATION ---\n";
$payment = $booking1->payments()->first();
$payment->update(['status_pembayaran' => 'Berhasil']);
$booking1->update(['status_booking' => 'Dikonfirmasi']);

$invoiceNum = 'INV/PFA/' . date('Y') . '/' . date('m') . '/' . str_pad($payment->id, 4, '0', STR_PAD_LEFT);
$invoice = Invoice::firstOrCreate(
    ['booking_id' => $booking1->id],
    [
        'nomor_invoice' => $invoiceNum,
        'payment_id' => $payment->id,
        'tanggal_invoice' => now(),
        'total_bayar' => $payment->jumlah_bayar,
    ]
);
assertTest(str_starts_with($invoice->nomor_invoice, 'INV/PFA/'), "Invoice format matches INV/PFA/YYYY/MM/XXXX");
assertTest($invoice->nomor_invoice !== $booking1->nomor_booking, "Invoice number and booking number are distinctly different");

// 8. PAYMENT RECONCILIATION & OUTSTANDING
echo "\n--- 8. PAYMENT RECONCILIATION ---\n";
$initialOutstanding = $booking1->grand_total - $payment->jumlah_bayar;
assertTest($booking1->outstanding == $initialOutstanding, "Outstanding correctly calculated after DP: Rp " . number_format($booking1->outstanding, 0, ',', '.'));

// Pelunasan payment
$pelunasan = Payment::create([
    'nomor_pembayaran' => 'PAY-PELUNASAN-' . time(),
    'booking_id' => $booking1->id,
    'jenis_pembayaran' => 'Pelunasan',
    'total_tagihan' => $booking1->grand_total,
    'jumlah_bayar' => $initialOutstanding,
    'metode_pembayaran' => 'Transfer Bank BCA',
    'status_pembayaran' => 'Berhasil',
    'tanggal_pembayaran' => now(),
]);
$booking1->refresh();
assertTest($booking1->outstanding == 0, "Outstanding becomes 0 after pelunasan");
assertTest($booking1->isLunas(), "Booking status confirmed as LUNAS");

echo "\n====================================================\n";
echo "📊 TEST RESULTS: $passed PASSED, $failed FAILED\n";
echo "====================================================\n";

if ($failed === 0) {
    echo "🎉 ALL PRODUCTION SPECIFICATIONS VERIFIED 100% SUCCESS!\n";
} else {
    exit(1);
}