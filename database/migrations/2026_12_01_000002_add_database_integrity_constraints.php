<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unique('user_id', 'customers_user_id_unique');
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->unique('user_id', 'drivers_user_id_unique');
        });

        Schema::table('routes', function (Blueprint $table) {
            $table->unique(['origin', 'destination'], 'routes_origin_destination_unique');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->index(['driver_id', 'departure_time', 'arrival_time'], 'schedules_driver_time_idx');
            $table->index(['vehicle_id', 'departure_time', 'arrival_time'], 'schedules_vehicle_time_idx');
            $table->index(['route_id', 'departure_time'], 'schedules_route_time_idx');
        });

        Schema::table('booking_trips', function (Blueprint $table) {
            $table->unique(['booking_id', 'direction'], 'booking_trips_booking_id_direction_unique');
        });

        Schema::table('booking_seats', function (Blueprint $table) {
            $table->unique(['booking_trip_id', 'passenger_id'], 'booking_seats_trip_passenger_unique');
            $table->unique(['booking_trip_id', 'vehicle_seat_id'], 'booking_seats_trip_seat_unique');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->unique('booking_seat_id', 'tickets_booking_seat_id_unique');
        });

        if (DB::getDriverName() === 'sqlite') {
            $this->createSqliteTriggers();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $triggers = [
                'trg_routes_distinct_cities_insert',
                'trg_routes_distinct_cities_update',
                'trg_schedules_valid_times_insert',
                'trg_schedules_valid_times_update',
                'trg_schedules_no_driver_overlap_insert',
                'trg_schedules_no_driver_overlap_update',
                'trg_schedules_no_vehicle_overlap_insert',
                'trg_schedules_no_vehicle_overlap_update',
                'trg_booking_seats_seat_matches_vehicle_insert',
                'trg_booking_seats_seat_matches_vehicle_update',
                'trg_booking_seats_no_double_seat_insert',
                'trg_booking_seats_no_double_seat_update',
                'trg_tickets_match_booking_seat_insert',
            ];
            foreach ($triggers as $trg) {
                DB::unprepared("DROP TRIGGER IF EXISTS {$trg}");
            }
        }

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropUnique('tickets_booking_seat_id_unique');
        });

        Schema::table('booking_seats', function (Blueprint $table) {
            $table->dropUnique('booking_seats_trip_passenger_unique');
            $table->dropUnique('booking_seats_trip_seat_unique');
        });

        Schema::table('booking_trips', function (Blueprint $table) {
            $table->dropUnique('booking_trips_booking_id_direction_unique');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex('schedules_driver_time_idx');
            $table->dropIndex('schedules_vehicle_time_idx');
            $table->dropIndex('schedules_route_time_idx');
        });

        Schema::table('routes', function (Blueprint $table) {
            $table->dropUnique('routes_origin_destination_unique');
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropUnique('drivers_user_id_unique');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_user_id_unique');
        });
    }

    private function createSqliteTriggers(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_routes_distinct_cities_insert
BEFORE INSERT ON routes
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Kota asal dan tujuan harus berbeda serta durasi/harga valid')
    WHERE LOWER(TRIM(NEW.origin)) = LOWER(TRIM(NEW.destination))
       OR NEW.duration_minutes <= 0
       OR NEW.base_price < 0;
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_routes_distinct_cities_update
BEFORE UPDATE ON routes
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Kota asal dan tujuan harus berbeda serta durasi/harga valid')
    WHERE LOWER(TRIM(NEW.origin)) = LOWER(TRIM(NEW.destination))
       OR NEW.duration_minutes <= 0
       OR NEW.base_price < 0;
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_schedules_valid_times_insert
BEFORE INSERT ON schedules
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Waktu tiba harus setelah waktu berangkat dan harga tidak boleh negatif')
    WHERE NEW.arrival_time <= NEW.departure_time OR NEW.price < 0;
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_schedules_valid_times_update
BEFORE UPDATE ON schedules
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Waktu tiba harus setelah waktu berangkat dan harga tidak boleh negatif')
    WHERE NEW.arrival_time <= NEW.departure_time OR NEW.price < 0;
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_schedules_no_driver_overlap_insert
BEFORE INSERT ON schedules
WHEN NEW.driver_id IS NOT NULL AND NEW.status != 'CANCELLED'
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Driver sudah memiliki jadwal aktif yang bertabrakan')
    WHERE EXISTS (
        SELECT 1 FROM schedules
        WHERE driver_id = NEW.driver_id
          AND status != 'CANCELLED'
          AND departure_time < NEW.arrival_time
          AND arrival_time > NEW.departure_time
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_schedules_no_driver_overlap_update
BEFORE UPDATE OF driver_id, departure_time, arrival_time, status ON schedules
WHEN NEW.driver_id IS NOT NULL AND NEW.status != 'CANCELLED'
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Driver sudah memiliki jadwal aktif yang bertabrakan')
    WHERE EXISTS (
        SELECT 1 FROM schedules
        WHERE id != NEW.id
          AND driver_id = NEW.driver_id
          AND status != 'CANCELLED'
          AND departure_time < NEW.arrival_time
          AND arrival_time > NEW.departure_time
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_schedules_no_vehicle_overlap_insert
BEFORE INSERT ON schedules
WHEN NEW.status != 'CANCELLED'
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Armada kendaraan sudah digunakan pada jadwal aktif lain')
    WHERE EXISTS (
        SELECT 1 FROM schedules
        WHERE vehicle_id = NEW.vehicle_id
          AND status != 'CANCELLED'
          AND departure_time < NEW.arrival_time
          AND arrival_time > NEW.departure_time
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_schedules_no_vehicle_overlap_update
BEFORE UPDATE OF vehicle_id, departure_time, arrival_time, status ON schedules
WHEN NEW.status != 'CANCELLED'
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Armada kendaraan sudah digunakan pada jadwal aktif lain')
    WHERE EXISTS (
        SELECT 1 FROM schedules
        WHERE id != NEW.id
          AND vehicle_id = NEW.vehicle_id
          AND status != 'CANCELLED'
          AND departure_time < NEW.arrival_time
          AND arrival_time > NEW.departure_time
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_booking_seats_seat_matches_vehicle_insert
BEFORE INSERT ON booking_seats
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Kursi yang dipilih tidak berasal dari armada pada jadwal ini')
    WHERE NOT EXISTS (
        SELECT 1
        FROM booking_trips bt
        JOIN schedules s ON s.id = bt.schedule_id
        JOIN vehicle_seats vs ON vs.id = NEW.vehicle_seat_id
        WHERE bt.id = NEW.booking_trip_id
          AND vs.vehicle_id = s.vehicle_id
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_booking_seats_seat_matches_vehicle_update
BEFORE UPDATE OF booking_trip_id, vehicle_seat_id ON booking_seats
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Kursi yang dipilih tidak berasal dari armada pada jadwal ini')
    WHERE NOT EXISTS (
        SELECT 1
        FROM booking_trips bt
        JOIN schedules s ON s.id = bt.schedule_id
        JOIN vehicle_seats vs ON vs.id = NEW.vehicle_seat_id
        WHERE bt.id = NEW.booking_trip_id
          AND vs.vehicle_id = s.vehicle_id
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_booking_seats_no_double_seat_insert
BEFORE INSERT ON booking_seats
WHEN NEW.status IN ('RESERVED', 'BOOKED')
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Kursi ini sudah dipesan pada jadwal perjalanan yang sama')
    WHERE EXISTS (
        SELECT 1
        FROM booking_seats bs
        JOIN booking_trips bt_existing ON bt_existing.id = bs.booking_trip_id
        JOIN booking_trips bt_new ON bt_new.id = NEW.booking_trip_id
        WHERE bt_existing.schedule_id = bt_new.schedule_id
          AND bs.vehicle_seat_id = NEW.vehicle_seat_id
          AND bs.status IN ('RESERVED', 'BOOKED')
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_booking_seats_no_double_seat_update
BEFORE UPDATE OF booking_trip_id, vehicle_seat_id, status ON booking_seats
WHEN NEW.status IN ('RESERVED', 'BOOKED')
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Kursi ini sudah dipesan pada jadwal perjalanan yang sama')
    WHERE EXISTS (
        SELECT 1
        FROM booking_seats bs
        JOIN booking_trips bt_existing ON bt_existing.id = bs.booking_trip_id
        JOIN booking_trips bt_new ON bt_new.id = NEW.booking_trip_id
        WHERE bs.id != NEW.id
          AND bt_existing.schedule_id = bt_new.schedule_id
          AND bs.vehicle_seat_id = NEW.vehicle_seat_id
          AND bs.status IN ('RESERVED', 'BOOKED')
    );
END;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_tickets_match_booking_seat_insert
BEFORE INSERT ON tickets
BEGIN
    SELECT RAISE(ABORT, 'DB Constraint: Data tiket tidak konsisten dengan kursi dan jadwal booking')
    WHERE NOT EXISTS (
        SELECT 1
        FROM booking_seats bs
        JOIN booking_trips bt ON bt.id = bs.booking_trip_id
        WHERE bs.id = NEW.booking_seat_id
          AND bs.passenger_id = NEW.passenger_id
          AND bt.booking_id = NEW.booking_id
          AND bt.schedule_id = NEW.schedule_id
    );
END;
SQL);
    }
};
