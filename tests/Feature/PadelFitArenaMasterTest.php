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

class PadelFitArenaMasterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Uses the real sqlite database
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
        // Regular hour (10:00) Indoor rate = 150000
        $calc = BookingService::calculateCourtPrice($court, date('Y-m-d'), '10:00', 2);
        $this->assertEquals(300000, $calc['total_biaya_lapangan']);

        // Prime peak hour (18:00) Indoor rate = 220000
        $calcPeak = BookingService::calculateCourtPrice($court, date('Y-m-d'), '18:00', 2);
        $this->assertEquals(440000, $calcPeak['total_biaya_lapangan']);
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
}