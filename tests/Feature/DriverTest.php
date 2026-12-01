<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\BookingTrip;
use App\Models\Driver;
use App\Models\Passenger;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleSeat;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DriverTest extends TestCase
{
    use RefreshDatabase;

    protected User $driverUser;

    protected Driver $driver;

    protected Schedule $schedule;

    protected Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->driverUser = User::create([
            'name' => 'Driver Agus',
            'email' => 'driver@test.com',
            'phone' => '081299998888',
            'password' => Hash::make('password'),
            'role' => 'driver',
        ]);

        $this->driver = Driver::create([
            'user_id' => $this->driverUser->id,
            'license_number' => 'SIM-B1-888999',
            'status' => 'ACTIVE',
        ]);

        $route = Route::create([
            'origin' => 'Palembang',
            'destination' => 'Jambi',
            'duration_minutes' => 360,
            'base_price' => 200000.00,
            'is_active' => true,
        ]);

        $vehicle = Vehicle::create([
            'name' => 'Toyota Hiace',
            'license_plate' => 'BG 1111 AA',
            'capacity' => 12,
            'status' => 'ACTIVE',
        ]);

        $seat = VehicleSeat::create([
            'vehicle_id' => $vehicle->id,
            'seat_number' => 'A1',
            'is_active' => true,
        ]);

        $this->schedule = Schedule::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $this->driver->id,
            'departure_time' => Carbon::now()->addHours(2),
            'arrival_time' => Carbon::now()->addHours(8),
            'price' => 200000.00,
            'status' => 'WAITING',
        ]);

        $customer = User::create([
            'name' => 'Customer Test',
            'email' => 'c@test.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        $booking = Booking::create([
            'booking_code' => 'SIPP-TEST-001',
            'user_id' => $customer->id,
            'trip_type' => 'ONE_WAY',
            'total_amount' => 200000.00,
            'status' => 'PAID',
        ]);

        $bt = BookingTrip::create([
            'booking_id' => $booking->id,
            'schedule_id' => $this->schedule->id,
            'direction' => 'OUTBOUND',
        ]);

        $passenger = Passenger::create([
            'booking_id' => $booking->id,
            'name' => 'Penumpang Agus',
        ]);

        $bSeat = BookingSeat::create([
            'booking_trip_id' => $bt->id,
            'passenger_id' => $passenger->id,
            'vehicle_seat_id' => $seat->id,
            'status' => 'BOOKED',
        ]);

        $this->ticket = Ticket::create([
            'ticket_code' => 'TKT-TEST-001',
            'booking_id' => $booking->id,
            'passenger_id' => $passenger->id,
            'schedule_id' => $this->schedule->id,
            'booking_seat_id' => $bSeat->id,
            'qr_code_hash' => 'hash_secret_123456',
            'is_checked_in' => false,
        ]);
    }

    public function test_driver_can_view_dashboard_and_assigned_schedule(): void
    {
        $this->actingAs($this->driverUser);

        $response = $this->get('/driver/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Driver Agus');
        $response->assertSee('Palembang');
    }

    public function test_driver_can_validate_qr_and_checkin_passenger(): void
    {
        $this->actingAs($this->driverUser);

        // Validate QR Code via AJAX
        $valResponse = $this->postJson('/driver/scan/validate', [
            'code' => 'hash_secret_123456',
        ]);

        $valResponse->assertStatus(200);
        $valResponse->assertJson(['valid' => true, 'already_checked_in' => false]);

        // Perform Check-In
        $checkinResponse = $this->postJson("/driver/checkin/{$this->ticket->id}");
        $checkinResponse->assertStatus(200);
        $checkinResponse->assertJson(['success' => true]);

        $this->ticket->refresh();
        $this->assertTrue($this->ticket->is_checked_in);
    }

    public function test_driver_can_checkin_passenger_via_web_form(): void
    {
        $this->actingAs($this->driverUser);

        $checkinResponse = $this->post("/driver/checkin/{$this->ticket->id}");
        $checkinResponse->assertRedirect();
        $checkinResponse->assertSessionHas('success');

        $this->ticket->refresh();
        $this->assertTrue($this->ticket->is_checked_in);
    }

    public function test_driver_can_update_trip_status(): void
    {
        $this->actingAs($this->driverUser);

        foreach (['BOARDING', 'IN_TRANSIT', 'ARRIVED', 'COMPLETED'] as $status) {
            $response = $this->post("/driver/schedules/{$this->schedule->id}/status", [
                'status' => $status,
            ]);

            $response->assertSessionHas('success');
            $this->schedule->refresh();
            $this->assertEquals($status, $this->schedule->status);
            $this->assertDatabaseHas('bookings', [
                'booking_code' => 'SIPP-TEST-001',
                'status' => $status,
            ]);
        }
    }

    public function test_driver_can_view_reports_page(): void
    {
        $this->actingAs($this->driverUser);

        $response = $this->get('/driver/reports');
        $response->assertStatus(200);
        $response->assertSee('Laporan Pemesanan');
        $response->assertSee('Penumpang Agus');
        $response->assertSee('TKT-TEST-001');

        // Test filter by trip_active
        $respActive = $this->get('/driver/reports?status=trip_active');
        $respActive->assertStatus(200);
        $respActive->assertSee('Penumpang Agus');

        // Test filter by trip_completed
        $respCompleted = $this->get('/driver/reports?status=trip_completed');
        $respCompleted->assertStatus(200);

        // Test filter by checked_in
        $respChecked = $this->get('/driver/reports?status=checked_in');
        $respChecked->assertStatus(200);

        // Test filter by pending
        $respPending = $this->get('/driver/reports?status=pending');
        $respPending->assertStatus(200);
        $respPending->assertSee('Penumpang Agus');

        // Completed trips should not appear in active boarding ("Sudah Naik" / "Belum Naik") filters
        $this->ticket->update(['is_checked_in' => true]);
        $this->schedule->update(['status' => 'COMPLETED']);

        $respCheckedCompleted = $this->get('/driver/reports?status=checked_in');
        $respCheckedCompleted->assertStatus(200);
        $respCheckedCompleted->assertDontSee('TKT-TEST-001');

        $respTripCompleted = $this->get('/driver/reports?status=trip_completed');
        $respTripCompleted->assertStatus(200);
        $respTripCompleted->assertSee('TKT-TEST-001');
    }

    public function test_driver_can_access_live_bookings_api(): void
    {
        $this->actingAs($this->driverUser);

        $response = $this->getJson('/driver/api/live-bookings');
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'driver_name' => 'Driver Agus',
        ]);
        $response->assertJsonStructure([
            'success',
            'driver_name',
            'total_bookings',
            'bookings',
            'active_schedules_count',
        ]);
    }

    public function test_driver_can_access_live_manifest_api(): void
    {
        $this->actingAs($this->driverUser);

        $response = $this->getJson("/driver/api/schedules/{$this->schedule->id}/manifest");
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'total_passengers' => 1,
        ]);
        $response->assertJsonStructure([
            'success',
            'status',
            'total_passengers',
            'checked_in_count',
            'tickets',
        ]);
    }

    public function test_driver_can_update_gps_location(): void
    {
        $this->actingAs($this->driverUser);

        $response = $this->postJson("/driver/schedules/{$this->schedule->id}/location", [
            'latitude' => -2.976073,
            'longitude' => 104.775431,
            'speed' => 65,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->schedule->refresh();
        $this->assertEquals(-2.976073, $this->schedule->current_latitude);
        $this->assertEquals(104.775431, $this->schedule->current_longitude);
        $this->assertEquals(65, $this->schedule->current_speed);
        $this->assertNotNull($this->schedule->last_location_update);
    }

    public function test_admin_cannot_assign_driver_or_vehicle_to_overlapping_schedule(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_sched@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $otherVehicle = Vehicle::create([
            'name' => 'Innova Venturer',
            'license_plate' => 'BG 2222 BB',
            'capacity' => 7,
            'status' => 'ACTIVE',
        ]);

        $otherDriverUser = User::create([
            'name' => 'Driver Dua',
            'email' => 'driver2@test.com',
            'password' => Hash::make('password'),
            'role' => 'driver',
        ]);
        $otherDriver = Driver::create([
            'user_id' => $otherDriverUser->id,
            'license_number' => 'SIM-B1-222222',
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($admin);

        // Same driver during overlapping window must fail validation
        $driverConflictResp = $this->post('/admin/schedules', [
            'route_id' => $this->schedule->route_id,
            'vehicle_id' => $otherVehicle->id,
            'driver_id' => $this->driver->id,
            'departure_time' => $this->schedule->departure_time->copy()->addHour()->format('Y-m-d H:i:s'),
            'price' => 200000,
        ]);
        $driverConflictResp->assertSessionHasErrors('driver_id');

        // Same vehicle during overlapping window must fail validation
        $vehicleConflictResp = $this->post('/admin/schedules', [
            'route_id' => $this->schedule->route_id,
            'vehicle_id' => $this->schedule->vehicle_id,
            'driver_id' => $otherDriver->id,
            'departure_time' => $this->schedule->departure_time->copy()->addHour()->format('Y-m-d H:i:s'),
            'price' => 200000,
        ]);
        $vehicleConflictResp->assertSessionHasErrors('vehicle_id');
    }
}
