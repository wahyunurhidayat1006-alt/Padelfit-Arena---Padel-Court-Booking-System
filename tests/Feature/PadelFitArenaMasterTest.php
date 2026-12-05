<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Customer;
use App\Models\Court;
use App\Models\AdditionalService;
use App\Models\Promo;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Models\PromoUsage;

class PadelFitArenaMasterTest extends TestCase

{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_landing_page_renders_apple_light_mode_and_8_courts(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('PadelFit');
        $response->assertSee('Court 1');
        $response->assertSee('Court 8');
        $response->assertSee('Indoor AC');
        $response->assertSee('Outdoor Panoramic Glass');
    }

    public function test_booking_page_renders_time_slots_and_services(): void
    {
        $response = $this->get('/booking');
        $response->assertStatus(200);
        $response->assertSee('Sewa Raket');
        $response->assertSee('Bola Padel');
        $response->assertSee('07:00');
        $response->assertSee('20:00');
    }

    public function test_all_8_courts_exist_in_database(): void
    {
        $this->assertEquals(8, Court::count());
        $this->assertNotNull(Court::where('kode_lapangan', 'CRT001')->first());
        $this->assertNotNull(Court::where('kode_lapangan', 'CRT008')->first());
    }

    public function test_anti_double_booking_collision_logic(): void
    {
        $court = Court::first();
        $date = Carbon::tomorrow()->toDateString();
        $customer = Customer::first();

        // Create initial booking from 10:00 to 12:00
        $result = BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => $date,
            'jam_mulai' => '10:00',
            'durasi' => 2,
        ]);
        $booking = $result['booking'];

        // 1. Partial overlap before: 09:00 - 11:00 -> MUST COLLIDE
        $this->assertTrue(BookingService::checkCollision($court->id, $date, '09:00', '11:00'));

        // 2. Same slot: 10:00 - 12:00 -> MUST COLLIDE
        $this->assertTrue(BookingService::checkCollision($court->id, $date, '10:00', '12:00'));

        // 3. Partial overlap after: 11:00 - 13:00 -> MUST COLLIDE
        $this->assertTrue(BookingService::checkCollision($court->id, $date, '11:00', '13:00'));

        // 4. Inside slot: 10:30 - 11:30 -> MUST COLLIDE
        $this->assertTrue(BookingService::checkCollision($court->id, $date, '10:30', '11:30'));

        // 5. Encompassing slot: 09:00 - 13:00 -> MUST COLLIDE
        $this->assertTrue(BookingService::checkCollision($court->id, $date, '09:00', '13:00'));

        // 6. Adjacent before: 08:00 - 10:00 -> MUST ALLOW
        $this->assertFalse(BookingService::checkCollision($court->id, $date, '08:00', '10:00'));

        // 7. Adjacent after: 12:00 - 14:00 -> MUST ALLOW
        $this->assertFalse(BookingService::checkCollision($court->id, $date, '12:00', '14:00'));

        // 8. Different court at same time: 10:00 - 12:00 -> MUST ALLOW
        $otherCourt = Court::where('id', '!=', $court->id)->first();
        $this->assertFalse(BookingService::checkCollision($otherCourt->id, $date, '10:00', '12:00'));
    }

    public function test_pricing_calculation_and_dp_50(): void
    {
        $court = Court::where('jenis', 'Indoor')->first();

        // Standard hourly rate = Rp200.000/hour
        $calc = BookingService::calculateCourtPrice(
            $court,
            date('Y-m-d'),
            '10:00',
            2
        );

        $this->assertEquals(400000, $calc['total_biaya_lapangan']);
        $this->assertFalse($calc['is_package_applied']);

        // 3-hour package = Rp500.000
        $calcPackage = BookingService::calculateCourtPrice(
            $court,
            date('Y-m-d'),
            '10:00',
            3
        );

        $this->assertEquals(500000, $calcPackage['total_biaya_lapangan']);
        $this->assertTrue($calcPackage['is_package_applied']);
    }
    public function test_three_hour_package_is_applied_end_to_end(): void
    {
        $customer = Customer::first();
        $court = Court::first();

        $result = BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '10:00',
            'durasi' => 3,
            'services' => [],
        ]);

        $booking = $result['booking'];

        $this->assertTrue((bool) $booking->is_package_applied);
        $this->assertEquals(500000, $booking->total_biaya_lapangan);
        $this->assertEquals(500000, $booking->grand_total);

        $this->assertEquals(250000, $result['dp_amount']);

        $this->assertEquals(3, $booking->items()->count());
        $this->assertEquals(
            500000,
            $booking->items()->sum('subtotal')
        );
    }

    public function test_promo_code_validation_and_discount(): void
    {
        // PADEL10 gives 10% discount, min 100000, max 100000
        $promo = Promo::where('code', 'PADEL10')->first();
        $this->assertNotNull($promo);

        $res = BookingService::applyPromo('PADEL10', 300000);
        $this->assertEquals(30000, $res['discount_amount']);

        // Below minimum transaction
        $resInvalid = BookingService::applyPromo('PADEL10', 50000);
        $this->assertEquals(0, $resInvalid['discount_amount']);

        // Invalid code
        $resNotFound = BookingService::applyPromo('BOGUSCODE', 300000);
        $this->assertEquals(0, $resNotFound['discount_amount']);
    }

    public function test_new_customer_15_percent_discount_works_once(): void
    {
        $customer = Customer::first();

        // Customer tanpa riwayat booking = eligible
        $result = BookingService::applyPromo(
            'NEW15',
            400000,
            $customer->id,
            $customer->email,
            $customer->no_hp
        );

        $this->assertEquals(60000, $result['discount_amount']);
        $this->assertStringContainsString('15%', $result['message']);

        // Simulasikan customer sudah menggunakan NEW15
        $promoNew15 = Promo::where('code', 'NEW15')->first();

        $this->assertNotNull($promoNew15);

        $previousBooking = BookingService::createBooking($customer, [
            'court_id' => Court::first()->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '14:00',
            'durasi' => 1,
        ]);

        PromoUsage::create([
            'promo_id' => $promoNew15->id,
            'customer_id' => $customer->id,
            'booking_id' => $previousBooking['booking']->id,
            'discount_applied' => 60000,
        ]);

        // Setelah NEW15 pernah digunakan, promo tidak boleh digunakan lagi
        $resultAfterBooking = BookingService::applyPromo(
            'NEW15',
            400000,
            $customer->id,
            $customer->email,
            $customer->no_hp
        );

        $this->assertEquals(0, $resultAfterBooking['discount_amount']);
        $this->assertStringContainsString(
            'satu kali per customer',
            $resultAfterBooking['message']
        );
    }
    public function test_customer_isolation_and_security(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $adminUser = User::where('email', 'admin@padelfit.id')->first();
        $ownerUser = User::where('email', 'owner@padelfit.id')->first();

        // 1. Customer cannot access /admin
        $this->actingAs($customerUser)->get('/admin')->assertStatus(403);

        // 2. Customer cannot access /owner
        $this->actingAs($customerUser)->get('/owner')->assertStatus(403);

        // 3. Admin cannot access /owner
        $this->actingAs($adminUser)->get('/owner')->assertStatus(403);

        // 4. Admin can access /admin
        $this->actingAs($adminUser)->get('/admin')->assertStatus(200);

        // 5. Owner can access /owner
        $this->actingAs($ownerUser)->get('/owner')->assertStatus(200);
    }
    public function test_guest_can_create_booking_without_account(): void
    {
        $court = Court::first();

        $response = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '10:00',
            'durasi' => 1,
            'nama_pelanggan' => 'Guest Test',
            'email' => 'guest-test@example.com',
            'no_hp' => '081234567890',
            'services' => [],
        ]);

        $response->assertRedirect();

        $customer = Customer::where('email', 'guest-test@example.com')->first();

        $this->assertNotNull($customer);
        $this->assertNull($customer->user_id);

        $booking = Booking::where('customer_id', $customer->id)->latest('id')->first();

        $this->assertNotNull($booking);
        $this->assertEquals($customer->id, $booking->customer_id);
    }
    public function test_booking_price_snapshot_is_preserved(): void
    {
        $customer = Customer::first();
        $court = Court::first();

        $result = BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '15:00',
            'durasi' => 1,
            'services' => [],
        ]);

        $booking = $result['booking'];

        $item = $booking->items()->first();

        $this->assertNotNull($item);

        // Harga saat booking dibuat harus tersimpan sebagai snapshot.
        $this->assertEquals(200000, $item->tarif_jam_snapshot);
        $this->assertEquals(200000, $item->subtotal);

        // Pastikan nilai snapshot benar-benar berasal dari database.
        $storedItem = \App\Models\BookingItem::find($item->id);

        $this->assertNotNull($storedItem);
        $this->assertEquals(200000, $storedItem->tarif_jam_snapshot);
        $this->assertEquals(200000, $storedItem->subtotal);

        // Total booking juga harus tetap sama.
        $storedBooking = Booking::find($booking->id);

        $this->assertNotNull($storedBooking);
        $this->assertEquals(200000, $storedBooking->total_biaya_lapangan);
        $this->assertEquals(200000, $storedBooking->grand_total);
    }
    public function test_service_price_snapshot_is_preserved(): void
    {
        $customer = Customer::first();
        $court = Court::first();
        $service = AdditionalService::where('kode_layanan', 'ADD001')->first();

        $this->assertNotNull($service);
        $this->assertEquals(50000, $service->harga);

        $result = BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '15:00',
            'durasi' => 1,
            'services' => [
                $service->id => 1,
            ],
        ]);

        $booking = $result['booking'];

        $bookingService = $booking->additionalServices()->first();

        $this->assertNotNull($bookingService);

        // Harga layanan saat booking dibuat harus tersimpan sebagai snapshot.
        $this->assertEquals(50000, $bookingService->harga_snapshot);
        $this->assertEquals(1, $bookingService->qty);
        $this->assertEquals(50000, $bookingService->subtotal);

        // Pastikan nilai snapshot benar-benar tersimpan di database.
        $storedService = \App\Models\BookingAdditionalService::find($bookingService->id);

        $this->assertNotNull($storedService);
        $this->assertEquals(50000, $storedService->harga_snapshot);
        $this->assertEquals(50000, $storedService->subtotal);

        // Total layanan dan total booking harus ikut benar.
        $storedBooking = Booking::find($booking->id);

        $this->assertNotNull($storedBooking);
        $this->assertEquals(50000, $storedBooking->total_biaya_layanan);
        $this->assertEquals(250000, $storedBooking->grand_total);
    }
    public function test_booking_respects_operating_hours(): void
    {
        $customer = Customer::first();
        $court = Court::first();
        $date = Carbon::tomorrow()->toDateString();

        // 06:00 harus ditolak.
        $this->expectException(\Exception::class);

        BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => $date,
            'jam_mulai' => '06:00',
            'durasi' => 1,
            'services' => [],
        ]);
    }
    public function test_booking_creates_correct_dp_payment_record(): void
    {
        $customer = Customer::first();
        $court = Court::first();

        $result = BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '15:00',
            'durasi' => 1,
            'services' => [],
        ]);

        $booking = $result['booking'];

        $payment = Payment::where('booking_id', $booking->id)->first();

        $this->assertNotNull($payment);

        // Total tagihan harus sama dengan grand total booking.
        $this->assertEquals(
            $booking->grand_total,
            $payment->total_tagihan
        );

        // DP harus tepat 50%.
        $this->assertEquals(
            round($booking->grand_total * 0.5),
            $payment->jumlah_bayar
        );

        // Booking 1 jam = Rp200.000.
        $this->assertEquals(200000, $payment->total_tagihan);

        // DP 50% = Rp100.000.
        $this->assertEquals(100000, $payment->jumlah_bayar);

        // Jenis pembayaran awal harus DP.
        $this->assertEquals('DP', $payment->jenis_pembayaran);

        // Payment baru belum diverifikasi.
        $this->assertEquals('Menunggu', $payment->status_pembayaran);
    }
    public function test_guest_cannot_book_using_registered_customer_email(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $court = Court::first();

        $response = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '15:00',
            'durasi' => 1,
            'nama_pelanggan' => 'Guest With Registered Email',
            'email' => $customerUser->email,
            'no_hp' => '081298765432',
            'services' => [],
        ]);

        $response->assertRedirect();

        $response->assertSessionHas(
            'error',
            "Email {$customerUser->email} sudah terdaftar sebagai akun customer. Silakan login terlebih dahulu untuk melakukan pemesanan."
        );

        // Pastikan tidak ada booking baru untuk email tersebut dari guest.
        $customer = Customer::where('user_id', $customerUser->id)->first();

        $this->assertNotNull($customer);

        $this->assertEquals(
            0,
            Booking::where('customer_id', $customer->id)->count()
        );
    }
    public function test_customer_cannot_view_another_customers_booking(): void
    {
        $customerA = Customer::whereNotNull('user_id')->first();

        $this->assertNotNull($customerA);

        $userA = User::findOrFail($customerA->user_id);

        $userB = User::create([
            'name' => 'Customer B Test',
            'email' => 'customer-b-test@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
        ]);

        $customerB = Customer::create([
            'user_id' => $userB->id,
            'nama_pelanggan' => 'Customer B Test',
            'email' => $userB->email,
            'no_hp' => '081234567891',
            'alamat' => null,
            'status' => 'aktif',
        ]);

        $court = Court::first();

        $booking = Booking::create([
            'nomor_booking' => 'PFA-TEST-ISOLATION-' . uniqid(),
            'customer_id' => $customerB->id,
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '15:00:00',
            'jam_selesai' => '16:00:00',
            'durasi' => 1,
            'total_biaya_lapangan' => 200000,
            'total_biaya_layanan' => 0,
            'discount_amount' => 0,
            'total_fnb' => 0,
            'grand_total' => 200000,
            'status_booking' => 'Menunggu Pembayaran',
            'qr_code_token' => 'TEST-QR-' . uniqid(),
        ]);

        $this->actingAs($userA);

        $response = $this->get(
            route('customer.bookings.show', $booking->id)
        );

        $response->assertNotFound();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'customer_id' => $customerB->id,
        ]);

        $this->assertNotEquals(
            $customerA->id,
            $booking->customer_id
        );
    }
    public function test_customer_cannot_cancel_another_customers_booking(): void
    {
        $customerA = Customer::whereNotNull('user_id')->first();

        $this->assertNotNull($customerA);

        $userA = User::findOrFail($customerA->user_id);

        $userB = User::create([
            'name' => 'Customer B Cancel Test',
            'email' => 'customer-b-cancel@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
        ]);

        $customerB = Customer::create([
            'user_id' => $userB->id,
            'nama_pelanggan' => 'Customer B Cancel Test',
            'email' => $userB->email,
            'no_hp' => '081234567892',
            'alamat' => null,
            'status' => 'aktif',
        ]);

        $court = Court::first();

        $booking = Booking::create([
            'nomor_booking' => 'PFA-TEST-CANCEL-' . uniqid(),
            'customer_id' => $customerB->id,
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '17:00:00',
            'durasi' => 1,
            'total_biaya_lapangan' => 200000,
            'total_biaya_layanan' => 0,
            'discount_amount' => 0,
            'total_fnb' => 0,
            'grand_total' => 200000,
            'status_booking' => 'Menunggu Pembayaran',
            'qr_code_token' => 'TEST-CANCEL-QR-' . uniqid(),
        ]);

        $this->actingAs($userA);

        $response = $this->post(
            route('customer.bookings.cancel', $booking->id),
            [
                'cancellation_reason' => 'Saya ingin membatalkan booking ini.',
            ]
        );

        $response->assertNotFound();

        $booking->refresh();

        $this->assertEquals(
            $customerB->id,
            $booking->customer_id
        );

        $this->assertNull(
            $booking->cancellation_status
        );

        $this->assertNull(
            $booking->cancellation_reason
        );
    }
    public function test_customer_cannot_reschedule_another_customers_booking(): void
    {
        $customerA = Customer::whereNotNull('user_id')->first();

        $this->assertNotNull($customerA);

        $userA = User::findOrFail($customerA->user_id);

        $userB = User::create([
            'name' => 'Customer B Reschedule Test',
            'email' => 'customer-b-reschedule@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
        ]);

        $customerB = Customer::create([
            'user_id' => $userB->id,
            'nama_pelanggan' => 'Customer B Reschedule Test',
            'email' => $userB->email,
            'no_hp' => '081234567893',
            'alamat' => null,
            'status' => 'aktif',
        ]);

        $court = Court::first();

        $booking = Booking::create([
            'nomor_booking' => 'PFA-TEST-RESCHEDULE-' . uniqid(),
            'customer_id' => $customerB->id,
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '17:00:00',
            'durasi' => 1,
            'total_biaya_lapangan' => 200000,
            'total_biaya_layanan' => 0,
            'discount_amount' => 0,
            'total_fnb' => 0,
            'grand_total' => 200000,
            'status_booking' => 'Menunggu Pembayaran',
            'qr_code_token' => 'TEST-RESCHEDULE-QR-' . uniqid(),
        ]);

        $this->actingAs($userA);

        $newDate = Carbon::tomorrow()->addDay()->toDateString();

        $response = $this->post(
            route('customer.bookings.reschedule', $booking->id),
            [
                'requested_date' => $newDate,
                'requested_court_id' => $court->id,
                'requested_jam_mulai' => '18:00',
                'reason' => 'Saya ingin mengubah jadwal booking.',
            ]
        );

        $response->assertNotFound();

        $this->assertDatabaseMissing('reschedule_requests', [
            'booking_id' => $booking->id,
        ]);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'customer_id' => $customerB->id,
        ]);
    }
    public function test_customer_cannot_upload_payment_proof_for_another_customers_booking(): void
    {
        $customerA = Customer::whereNotNull('user_id')->first();

        $this->assertNotNull($customerA);

        $userA = User::findOrFail($customerA->user_id);

        $userB = User::create([
            'name' => 'Customer B Payment Test',
            'email' => 'customer-b-payment@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
        ]);

        $customerB = Customer::create([
            'user_id' => $userB->id,
            'nama_pelanggan' => 'Customer B Payment Test',
            'email' => $userB->email,
            'no_hp' => '081234567894',
            'alamat' => null,
            'status' => 'aktif',
        ]);

        $court = Court::first();

        $booking = Booking::create([
            'nomor_booking' => 'PFA-TEST-PAYMENT-' . uniqid(),
            'customer_id' => $customerB->id,
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '17:00:00',
            'durasi' => 1,
            'total_biaya_lapangan' => 200000,
            'total_biaya_layanan' => 0,
            'discount_amount' => 0,
            'total_fnb' => 0,
            'grand_total' => 200000,
            'status_booking' => 'Menunggu Pembayaran',
            'qr_code_token' => 'TEST-PAYMENT-QR-' . uniqid(),
        ]);

        $this->actingAs($userA);

        $file = \Illuminate\Http\UploadedFile::fake()->create(
            'payment-proof.jpg',
            100,
            'image/jpeg'
        );

        $response = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => $file,
            ]
        );

        $response->assertNotFound();

        $this->assertDatabaseMissing('payments', [
            'booking_id' => $booking->id,
            'bukti_pembayaran' => 'payment-proofs/payment-proof.jpg',
        ]);
    }
    public function test_customer_cannot_review_another_customers_booking(): void
    {
        $customerA = Customer::whereNotNull('user_id')->first();

        $this->assertNotNull($customerA);

        $userA = User::findOrFail($customerA->user_id);

        $userB = User::create([
            'name' => 'Customer B Review Test',
            'email' => 'customer-b-review@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
        ]);

        $customerB = Customer::create([
            'user_id' => $userB->id,
            'nama_pelanggan' => 'Customer B Review Test',
            'email' => $userB->email,
            'no_hp' => '081234567895',
            'alamat' => null,
            'status' => 'aktif',
        ]);

        $court = Court::first();

        $booking = Booking::create([
            'nomor_booking' => 'PFA-TEST-REVIEW-' . uniqid(),
            'customer_id' => $customerB->id,
            'court_id' => $court->id,
            'tanggal_main' => Carbon::yesterday()->toDateString(),
            'jam_mulai' => '16:00:00',
            'jam_selesai' => '17:00:00',
            'durasi' => 1,
            'total_biaya_lapangan' => 200000,
            'total_biaya_layanan' => 0,
            'discount_amount' => 0,
            'total_fnb' => 0,
            'grand_total' => 200000,
            'status_booking' => 'Selesai',
            'qr_code_token' => 'TEST-REVIEW-QR-' . uniqid(),
        ]);

        $this->actingAs($userA);

        $response = $this->post(
            route('customer.reviews.store', $booking->id),
            [
                'rating' => 5,
                'comment' => 'Booking ini sangat bagus dan nyaman.',
            ]
        );

        $response->assertNotFound();

        $this->assertDatabaseMissing('reviews', [
            'booking_id' => $booking->id,
            'customer_id' => $customerA->id,
        ]);

        $this->assertDatabaseMissing('reviews', [
            'booking_id' => $booking->id,
            'rating' => 5,
            'comment' => 'Booking ini sangat bagus dan nyaman.',
        ]);
    }
    public function test_admin_cannot_access_any_owner_area(): void
    {
        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($admin);

        $this->actingAs($admin);

        $ownerGetRoutes = [
            route('owner.dashboard'),
            route('owner.expenses.index'),
            route('owner.reports.index'),
            route('owner.utilization'),
        ];

        foreach ($ownerGetRoutes as $url) {
            $response = $this->get($url);

            $response->assertForbidden();
        }

        $response = $this->post(route('owner.expenses.store'), [
            'category' => 'Test',
            'description' => 'Unauthorized admin expense',
            'amount' => 100000,
            'date' => now()->toDateString(),
            'notes' => 'Authorization test',
        ]);

        $response->assertForbidden();
    }
    public function test_owner_can_access_all_owner_area(): void
    {
        $owner = User::where('email', 'owner@padelfit.id')->first();

        $this->assertNotNull($owner);

        $this->actingAs($owner);

        $getRoutes = [
            route('owner.dashboard'),
            route('owner.expenses.index'),
            route('owner.reports.index'),
            route('owner.utilization'),
        ];

        foreach ($getRoutes as $url) {
            $response = $this->get($url);

            $response->assertSuccessful();
        }
    }
    public function test_payment_flow_dp_then_full_payment_until_lunas(): void
    {
        $customer = Customer::whereNotNull('user_id')->first();
        $court = Court::first();

        $this->assertNotNull($customer);
        $this->assertNotNull($court);

        $result = BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '15:00',
            'durasi' => 1,
            'services' => [],
        ]);

        $booking = $result['booking'];

        // Initial state: DP 50%
        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(100000, $dp->jumlah_bayar);
        $this->assertEquals('Menunggu', $dp->status_pembayaran);

        $this->assertEquals(0, $booking->total_paid);
        $this->assertEquals(200000, $booking->outstanding);
        $this->assertFalse($booking->isLunas());

        // Simulate Admin verifying DP
        $dp->update([
            'status_pembayaran' => 'Berhasil',
        ]);

        $booking->refresh();

        $this->assertEquals(100000, $booking->total_paid);
        $this->assertEquals(100000, $booking->outstanding);
        $this->assertFalse($booking->isLunas());
        $this->assertTrue($booking->canUploadPelunasan());

        // Simulate full payment
        $pelunasan = Payment::create([
            'nomor_pembayaran' => 'PAY-TEST-PELUNASAN-' . uniqid(),
            'booking_id' => $booking->id,
            'jenis_pembayaran' => 'Pelunasan',
            'total_tagihan' => $booking->grand_total,
            'jumlah_bayar' => $booking->outstanding,
            'metode_pembayaran' => 'Transfer Bank BCA',
            'status_pembayaran' => 'Menunggu Verifikasi',
            'tanggal_pembayaran' => now(),
        ]);

        $this->assertEquals(100000, $pelunasan->jumlah_bayar);

        $booking->refresh();

        // Pending pelunasan must NOT count as paid
        $this->assertEquals(100000, $booking->total_paid);
        $this->assertEquals(100000, $booking->outstanding);
        $this->assertFalse($booking->isLunas());

        // Simulate Admin verifying full payment
        $pelunasan->update([
            'status_pembayaran' => 'Berhasil',
        ]);

        $booking->refresh();

        $this->assertEquals(200000, $booking->total_paid);
        $this->assertEquals(0, $booking->outstanding);
        $this->assertTrue($booking->isLunas());

        $this->assertDatabaseHas('payments', [
            'id' => $dp->id,
            'jenis_pembayaran' => 'DP',
            'jumlah_bayar' => 100000,
            'status_pembayaran' => 'Berhasil',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $pelunasan->id,
            'jenis_pembayaran' => 'Pelunasan',
            'jumlah_bayar' => 100000,
            'status_pembayaran' => 'Berhasil',
        ]);
    }
    public function test_real_payment_flow_from_upload_dp_to_full_payment(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);

        /*
    |--------------------------------------------------------------------------
    | 1. Create booking
    |--------------------------------------------------------------------------
    */

        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '15:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        $this->assertNotNull($booking);
        $this->assertEquals(200000, $booking->grand_total);
        $this->assertEquals('Menunggu Pembayaran', $booking->status_booking);

        /*
    |--------------------------------------------------------------------------
    | 2. Upload DP proof
    |--------------------------------------------------------------------------
    */

        $dpProof = UploadedFile::fake()->create(
            'bukti-dp.jpg',
            100,
            'image/jpeg'
        );

        $uploadDpResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => $dpProof,
            ]
        );

        $uploadDpResponse->assertRedirect();
        $uploadDpResponse->assertSessionHas(
            'success',
            'Bukti transfer DP berhasil diunggah! Mohon menunggu verifikasi oleh tim kasir/admin.'
        );

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(100000, $dp->jumlah_bayar);
        $this->assertEquals('Menunggu Verifikasi', $dp->status_pembayaran);
        $this->assertNotNull($dp->bukti_pembayaran);

        $booking->refresh();

        $this->assertEquals('Menunggu Verifikasi', $booking->status_booking);

        /*
    |--------------------------------------------------------------------------
    | 3. Admin verifies DP
    |--------------------------------------------------------------------------
    */

        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($admin);

        $this->actingAs($admin);

        $verifyDpResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'approve',
            ]
        );

        $verifyDpResponse->assertRedirect();
        $verifyDpResponse->assertSessionHas(
            'success',
            "Pembayaran {$dp->nomor_pembayaran} berhasil diverifikasi!"
        );

        $dp->refresh();
        $booking->refresh();

        $this->assertEquals('Berhasil', $dp->status_pembayaran);
        $this->assertEquals(100000, $booking->total_paid);
        $this->assertEquals(100000, $booking->outstanding);
        $this->assertEquals('Dikonfirmasi', $booking->status_booking);

        /*
    |--------------------------------------------------------------------------
    | 4. Customer uploads full payment
    |--------------------------------------------------------------------------
    */

        $this->actingAs($customerUser);

        $pelunasanProof = UploadedFile::fake()->create(
            'bukti-pelunasan.jpg',
            100,
            'image/jpeg'
        );

        $uploadPelunasanResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'Pelunasan',
                'payment_proof' => $pelunasanProof,
            ]
        );

        $uploadPelunasanResponse->assertRedirect();
        $uploadPelunasanResponse->assertSessionHas(
            'success',
            'Bukti transfer Pelunasan berhasil diunggah! Mohon menunggu verifikasi oleh tim kasir/admin.'
        );

        $pelunasan = $booking->payments()
            ->where('jenis_pembayaran', 'Pelunasan')
            ->latest('id')
            ->first();

        $this->assertNotNull($pelunasan);
        $this->assertEquals(100000, $pelunasan->jumlah_bayar);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $pelunasan->status_pembayaran
        );

        $booking->refresh();

        // Pending pelunasan belum dihitung sebagai pembayaran lunas.
        $this->assertEquals(100000, $booking->total_paid);
        $this->assertEquals(100000, $booking->outstanding);

        /*
    |--------------------------------------------------------------------------
    | 5. Admin verifies full payment
    |--------------------------------------------------------------------------
    */

        $this->actingAs($admin);

        $verifyPelunasanResponse = $this->post(
            route('admin.payments.verify', $pelunasan->id),
            [
                'action' => 'approve',
            ]
        );

        $verifyPelunasanResponse->assertRedirect();
        $verifyPelunasanResponse->assertSessionHas(
            'success',
            "Pembayaran {$pelunasan->nomor_pembayaran} berhasil diverifikasi!"
        );

        $pelunasan->refresh();
        $booking->refresh();

        /*
    |--------------------------------------------------------------------------
    | 6. Final state
    |--------------------------------------------------------------------------
    */

        $this->assertEquals(
            'Berhasil',
            $pelunasan->status_pembayaran
        );

        $this->assertEquals(
            200000,
            $booking->total_paid
        );

        $this->assertEquals(
            0,
            $booking->outstanding
        );

        $this->assertTrue(
            $booking->isLunas()
        );

        $this->assertEquals(
            'Dikonfirmasi',
            $booking->status_booking
        );

        /*
    |--------------------------------------------------------------------------
    | 7. Invoice must exist and must not duplicate
    |--------------------------------------------------------------------------
    */

        $this->assertDatabaseCount(
            'invoices',
            1
        );

        $this->assertDatabaseHas('invoices', [
            'booking_id' => $booking->id,
        ]);
    }
    public function test_rejected_full_payment_does_not_cancel_verified_dp_booking(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();
        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);
        $this->assertNotNull($admin);

        /*
    |--------------------------------------------------------------------------
    | 1. Create booking
    |--------------------------------------------------------------------------
    */

        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '16:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        /*
    |--------------------------------------------------------------------------
    | 2. Upload DP
    |--------------------------------------------------------------------------
    */

        $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => UploadedFile::fake()->create(
                    'bukti-dp.jpg',
                    100,
                    'image/jpeg'
                ),
            ]
        );

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        /*
    |--------------------------------------------------------------------------
    | 3. Admin verifies DP
    |--------------------------------------------------------------------------
    */

        $this->actingAs($admin);

        $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'approve',
            ]
        );

        $booking->refresh();
        $dp->refresh();

        $this->assertEquals(
            'Berhasil',
            $dp->status_pembayaran
        );

        $this->assertEquals(
            'Dikonfirmasi',
            $booking->status_booking
        );

        /*
    |--------------------------------------------------------------------------
    | 4. Customer uploads full payment
    |--------------------------------------------------------------------------
    */

        $this->actingAs($customerUser);

        $uploadPelunasanResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'Pelunasan',
                'payment_proof' => UploadedFile::fake()->create(
                    'bukti-pelunasan.jpg',
                    100,
                    'image/jpeg'
                ),
            ]
        );

        $uploadPelunasanResponse->assertRedirect();

        $pelunasan = $booking->payments()
            ->where('jenis_pembayaran', 'Pelunasan')
            ->latest('id')
            ->first();

        $this->assertNotNull($pelunasan);

        /*
    |--------------------------------------------------------------------------
    | 5. Admin rejects full payment
    |--------------------------------------------------------------------------
    */

        $this->actingAs($admin);

        $rejectResponse = $this->post(
            route('admin.payments.verify', $pelunasan->id),
            [
                'action' => 'reject',
                'reason' => 'Bukti pembayaran tidak jelas.',
            ]
        );

        $rejectResponse->assertRedirect();

        $pelunasan->refresh();
        $booking->refresh();

        /*
    |--------------------------------------------------------------------------
    | 6. Verify payment state
    |--------------------------------------------------------------------------
    */

        $this->assertEquals(
            'Ditolak',
            $pelunasan->status_pembayaran
        );

        $this->assertEquals(
            'Dikonfirmasi',
            $booking->status_booking
        );

        $this->assertEquals(
            100000,
            $booking->total_paid
        );

        $this->assertEquals(
            100000,
            $booking->outstanding
        );

        $this->assertFalse(
            $booking->isLunas()
        );

        $this->assertTrue(
            $booking->canUploadPelunasan()
        );
    }
    public function test_rejected_dp_returns_booking_to_payment_pending_and_allows_reupload(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();
        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);
        $this->assertNotNull($admin);

        /*
    |--------------------------------------------------------------------------
    | 1. Create booking
    |--------------------------------------------------------------------------
    */

        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '17:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        $this->assertNotNull($booking);
        $this->assertEquals(
            'Menunggu Pembayaran',
            $booking->status_booking
        );

        /*
    |--------------------------------------------------------------------------
    | 2. Customer uploads DP proof
    |--------------------------------------------------------------------------
    */

        $firstProof = UploadedFile::fake()->create(
            'bukti-dp-pertama.jpg',
            100,
            'image/jpeg'
        );

        $uploadResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => $firstProof,
            ]
        );

        $uploadResponse->assertRedirect();

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        $booking->refresh();

        $this->assertEquals(
            'Menunggu Verifikasi',
            $booking->status_booking
        );

        /*
    |--------------------------------------------------------------------------
    | 3. Admin rejects DP
    |--------------------------------------------------------------------------
    */

        $this->actingAs($admin);

        $rejectResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'reject',
                'reason' => 'Bukti transfer tidak jelas.',
            ]
        );

        $rejectResponse->assertRedirect();

        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Ditolak',
            $dp->status_pembayaran
        );

        $this->assertEquals(
            'Bukti transfer tidak jelas.',
            $dp->alasan_ditolak
        );

        $this->assertEquals(
            'Menunggu Pembayaran',
            $booking->status_booking
        );

        $this->assertEquals(
            0,
            $booking->total_paid
        );

        $this->assertEquals(
            200000,
            $booking->outstanding
        );

        $this->assertFalse(
            $booking->isLunas()
        );

        /*
    |--------------------------------------------------------------------------
    | 4. Customer re-uploads DP proof
    |--------------------------------------------------------------------------
    */

        $this->actingAs($customerUser);

        $secondProof = UploadedFile::fake()->create(
            'bukti-dp-kedua.jpg',
            100,
            'image/jpeg'
        );

        $reuploadResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => $secondProof,
            ]
        );

        $reuploadResponse->assertRedirect();

        /*
    |--------------------------------------------------------------------------
    | 5. Existing DP should be reused, not duplicated
    |--------------------------------------------------------------------------
    */

        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        $this->assertNull(
            $dp->alasan_ditolak
        );

        $this->assertNotNull(
            $dp->bukti_pembayaran
        );

        $this->assertEquals(
            1,
            $booking->payments()
                ->where('jenis_pembayaran', 'DP')
                ->count()
        );

        $this->assertEquals(
            'Menunggu Verifikasi',
            $booking->status_booking
        );

        /*
    |--------------------------------------------------------------------------
    | 6. Payment amount must remain DP 50%
    |--------------------------------------------------------------------------
    */

        $this->assertEquals(
            100000,
            $dp->jumlah_bayar
        );

        $this->assertEquals(
            100000,
            $booking->dp_amount
        );

        $this->assertEquals(
            0,
            $booking->total_paid
        );

        $this->assertEquals(
            200000,
            $booking->outstanding
        );
    }
    public function test_customer_cannot_upload_full_payment_before_dp_is_verified(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);

        // 1. Customer membuat booking
        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '18:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        $this->assertNotNull($booking);
        $this->assertEquals('Menunggu Pembayaran', $booking->status_booking);

        // 2. Customer upload DP
        $dpProof = UploadedFile::fake()->create(
            'bukti-dp.jpg',
            100,
            'image/jpeg'
        );

        $uploadDpResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => $dpProof,
            ]
        );

        $uploadDpResponse->assertRedirect();

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        $booking->refresh();

        $this->assertEquals(
            'Menunggu Verifikasi',
            $booking->status_booking
        );

        // 3. Customer mencoba langsung upload Pelunasan
        $fullPaymentProof = UploadedFile::fake()->create(
            'bukti-pelunasan.jpg',
            100,
            'image/jpeg'
        );

        $uploadFullPaymentResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'Pelunasan',
                'payment_proof' => $fullPaymentProof,
            ]
        );

        $uploadFullPaymentResponse->assertRedirect();

        // 4. Harus ditolak karena DP belum diverifikasi
        $uploadFullPaymentResponse->assertSessionHas(
            'error',
            'Pelunasan belum dapat dilakukan karena pembayaran DP belum diverifikasi.'
        );

        // 5. Tidak boleh ada payment Pelunasan
        $this->assertDatabaseCount('payments', 1);

        $this->assertEquals(
            0,
            $booking->payments()
                ->where('jenis_pembayaran', 'Pelunasan')
                ->count()
        );

        // 6. DP tetap menunggu verifikasi
        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        $this->assertEquals(
            'Menunggu Verifikasi',
            $booking->status_booking
        );

        $this->assertEquals(0, $booking->total_paid);
        $this->assertEquals(200000, $booking->outstanding);
    }
    public function test_customer_cannot_upload_full_payment_when_booking_is_already_lunas(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();
        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);
        $this->assertNotNull($admin);

        // 1. Customer membuat booking
        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '19:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        $this->assertNotNull($booking);
        $this->assertEquals(200000, $booking->grand_total);

        // 2. Upload DP
        $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => UploadedFile::fake()->create(
                    'bukti-dp.jpg',
                    100,
                    'image/jpeg'
                ),
            ]
        );

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals('Menunggu Verifikasi', $dp->status_pembayaran);

        // 3. Admin verifikasi DP
        $this->actingAs($admin);

        $verifyDpResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'approve',
            ]
        );

        $verifyDpResponse->assertRedirect();

        $dp->refresh();
        $booking->refresh();

        $this->assertEquals('Berhasil', $dp->status_pembayaran);
        $this->assertEquals(100000, $booking->total_paid);
        $this->assertEquals(100000, $booking->outstanding);

        // 4. Customer upload Pelunasan
        $this->actingAs($customerUser);

        $pelunasanProof = UploadedFile::fake()->create(
            'bukti-pelunasan.jpg',
            100,
            'image/jpeg'
        );

        $uploadPelunasanResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'Pelunasan',
                'payment_proof' => $pelunasanProof,
            ]
        );

        $uploadPelunasanResponse->assertRedirect();

        $pelunasan = $booking->payments()
            ->where('jenis_pembayaran', 'Pelunasan')
            ->latest('id')
            ->first();

        $this->assertNotNull($pelunasan);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $pelunasan->status_pembayaran
        );

        // 5. Admin verifikasi Pelunasan
        $this->actingAs($admin);

        $verifyPelunasanResponse = $this->post(
            route('admin.payments.verify', $pelunasan->id),
            [
                'action' => 'approve',
            ]
        );

        $verifyPelunasanResponse->assertRedirect();

        $pelunasan->refresh();
        $booking->refresh();

        $this->assertEquals('Berhasil', $pelunasan->status_pembayaran);
        $this->assertEquals(200000, $booking->total_paid);
        $this->assertEquals(0, $booking->outstanding);
        $this->assertTrue($booking->isLunas());

        // 6. Customer mencoba upload Pelunasan lagi
        $this->actingAs($customerUser);

        $extraProof = UploadedFile::fake()->create(
            'bukti-pelunasan-kedua.jpg',
            100,
            'image/jpeg'
        );

        $secondUploadResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'Pelunasan',
                'payment_proof' => $extraProof,
            ]
        );

        $secondUploadResponse->assertRedirect();

        // 7. Harus ditolak karena sudah lunas
        $secondUploadResponse->assertSessionHas(
            'error',
            'Tagihan booking ini sudah lunas.'
        );

        // 8. Tidak boleh membuat payment Pelunasan kedua
        $this->assertEquals(
            1,
            $booking->payments()
                ->where('jenis_pembayaran', 'Pelunasan')
                ->count()
        );

        $this->assertEquals(
            2,
            $booking->payments()->count()
        );

        $booking->refresh();

        $this->assertEquals(200000, $booking->total_paid);
        $this->assertEquals(0, $booking->outstanding);
        $this->assertTrue($booking->isLunas());
    }
    public function test_admin_payment_verification_rejects_invalid_action(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();
        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);
        $this->assertNotNull($admin);

        // 1. Customer membuat booking
        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '20:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        $this->assertNotNull($booking);

        // 2. Upload DP
        $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => UploadedFile::fake()->create(
                    'bukti-dp.jpg',
                    100,
                    'image/jpeg'
                ),
            ]
        );

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        // 3. Admin mengirim action yang tidak valid
        $this->actingAs($admin);

        $response = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'invalid_action',
            ]
        );

        // 4. Request harus ditolak oleh validation
        $response->assertSessionHasErrors('action');

        // 5. Payment tidak boleh berubah menjadi Ditolak
        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        $this->assertNull($dp->alasan_ditolak);

        $this->assertEquals(
            'Menunggu Verifikasi',
            $booking->status_booking
        );

        // 6. Tidak ada payment yang dianggap berhasil
        $this->assertEquals(
            0,
            $booking->total_paid
        );
    }
    public function test_admin_cannot_reprocess_already_processed_payment(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();
        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);
        $this->assertNotNull($admin);

        // 1. Customer membuat booking
        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '20:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        $this->assertNotNull($booking);

        // 2. Customer upload DP
        $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => UploadedFile::fake()->create(
                    'bukti-dp.jpg',
                    100,
                    'image/jpeg'
                ),
            ]
        );

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        // 3. Admin approve DP
        $this->actingAs($admin);

        $approveResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'approve',
            ]
        );

        $approveResponse->assertRedirect();

        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Berhasil',
            $dp->status_pembayaran
        );

        $this->assertEquals(
            'Dikonfirmasi',
            $booking->status_booking
        );

        // 4. Admin mencoba approve payment yang sudah Berhasil
        $secondApproveResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'approve',
            ]
        );

        $secondApproveResponse->assertRedirect();

        // 5. Status harus tetap Berhasil
        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Berhasil',
            $dp->status_pembayaran
        );

        $this->assertNull(
            $dp->alasan_ditolak
        );

        $this->assertEquals(
            'Dikonfirmasi',
            $booking->status_booking
        );

        // 6. Total pembayaran tidak boleh berubah
        $this->assertEquals(
            100000,
            $booking->total_paid
        );

        $this->assertEquals(
            100000,
            $booking->outstanding
        );
    }
    public function test_admin_cannot_reprocess_rejected_payment_without_new_proof(): void
    {
        $customerUser = User::where('email', 'customer@padelfit.id')->first();
        $customer = Customer::where('user_id', $customerUser->id)->first();
        $court = Court::first();
        $admin = User::where('email', 'admin@padelfit.id')->first();

        $this->assertNotNull($customerUser);
        $this->assertNotNull($customer);
        $this->assertNotNull($court);
        $this->assertNotNull($admin);

        // 1. Customer membuat booking
        $this->actingAs($customerUser);

        $bookingResponse = $this->post('/booking/store', [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->toDateString(),
            'jam_mulai' => '19:00',
            'durasi' => 1,
            'nama_pelanggan' => $customer->nama_pelanggan,
            'email' => $customer->email,
            'no_hp' => $customer->no_hp,
            'services' => [],
        ]);

        $bookingResponse->assertRedirect();

        $booking = Booking::latest('id')->first();

        $this->assertNotNull($booking);

        // 2. Customer upload DP
        $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => UploadedFile::fake()->create(
                    'bukti-dp.jpg',
                    100,
                    'image/jpeg'
                ),
            ]
        );

        $dp = $booking->payments()
            ->where('jenis_pembayaran', 'DP')
            ->first();

        $this->assertNotNull($dp);
        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        // 3. Admin reject DP
        $this->actingAs($admin);

        $rejectResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'reject',
                'reason' => 'Bukti transfer tidak jelas.',
            ]
        );

        $rejectResponse->assertRedirect();

        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Ditolak',
            $dp->status_pembayaran
        );

        $this->assertEquals(
            'Bukti transfer tidak jelas.',
            $dp->alasan_ditolak
        );

        $this->assertEquals(
            'Menunggu Pembayaran',
            $booking->status_booking
        );

        // 4. Admin mencoba approve payment yang sudah Ditolak
        $approveRejectedResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'approve',
            ]
        );

        $approveRejectedResponse->assertRedirect();

        // 5. Payment tetap Ditolak
        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Ditolak',
            $dp->status_pembayaran
        );

        $this->assertEquals(
            'Bukti transfer tidak jelas.',
            $dp->alasan_ditolak
        );

        $this->assertEquals(
            'Menunggu Pembayaran',
            $booking->status_booking
        );

        $this->assertEquals(
            0,
            $booking->total_paid
        );

        // 6. Customer upload bukti baru
        $this->actingAs($customerUser);

        $reuploadResponse = $this->post(
            route('customer.bookings.upload-proof', $booking->id),
            [
                'payment_type' => 'DP',
                'payment_proof' => UploadedFile::fake()->create(
                    'bukti-dp-baru.jpg',
                    100,
                    'image/jpeg'
                ),
            ]
        );

        $reuploadResponse->assertRedirect();

        // 7. Payment yang sama kembali menjadi Menunggu Verifikasi
        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Menunggu Verifikasi',
            $dp->status_pembayaran
        );

        $this->assertNull(
            $dp->alasan_ditolak
        );

        $this->assertEquals(
            'Menunggu Verifikasi',
            $booking->status_booking
        );

        // 8. Admin sekarang boleh approve karena sudah ada bukti baru
        $this->actingAs($admin);

        $approveNewProofResponse = $this->post(
            route('admin.payments.verify', $dp->id),
            [
                'action' => 'approve',
            ]
        );

        $approveNewProofResponse->assertRedirect();

        $dp->refresh();
        $booking->refresh();

        $this->assertEquals(
            'Berhasil',
            $dp->status_pembayaran
        );

        $this->assertNull(
            $dp->alasan_ditolak
        );

        $this->assertEquals(
            'Dikonfirmasi',
            $booking->status_booking
        );

        $this->assertEquals(
            100000,
            $booking->total_paid
        );

        $this->assertEquals(
            100000,
            $booking->outstanding
        );
    }
    public function test_booking_accepts_exact_operating_boundaries(): void
    {
        $customer = Customer::first();
        $court = Court::first();
        $date = Carbon::tomorrow()->toDateString();

        // 07:00 - 08:00 harus boleh.
        $opening = BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => $date,
            'jam_mulai' => '07:00',
            'durasi' => 1,
            'services' => [],
        ]);

        $this->assertEquals('07:00:00', $opening['booking']->jam_mulai);
        $this->assertEquals('08:00:00', $opening['booking']->jam_selesai);

        // 20:00 - 21:00 harus boleh di court lain.
        $otherCourt = Court::where('id', '!=', $court->id)->first();

        $closing = BookingService::createBooking($customer, [
            'court_id' => $otherCourt->id,
            'tanggal_main' => $date,
            'jam_mulai' => '20:00',
            'durasi' => 1,
            'services' => [],
        ]);

        $this->assertEquals('20:00:00', $closing['booking']->jam_mulai);
        $this->assertEquals('21:00:00', $closing['booking']->jam_selesai);
    }

    public function test_booking_rejects_slot_ending_after_operating_hours(): void
    {
        $customer = Customer::first();
        $court = Court::first();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('07:00');

        BookingService::createBooking($customer, [
            'court_id' => $court->id,
            'tanggal_main' => Carbon::tomorrow()->addDay()->toDateString(),
            'jam_mulai' => '20:00',
            'durasi' => 2,
            'services' => [],
        ]);
    }
}
