<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'route_id',
        'vehicle_id',
        'driver_id',
        'departure_time',
        'arrival_time',
        'price',
        'status',
        'is_extra',
        'current_latitude',
        'current_longitude',
        'current_speed',
        'last_location_update',
    ];

    protected function casts(): array
    {
        return [
            'departure_time' => 'datetime',
            'arrival_time' => 'datetime',
            'last_location_update' => 'datetime',
            'price' => 'decimal:2',
            'is_extra' => 'boolean',
            'current_latitude' => 'float',
            'current_longitude' => 'float',
            'current_speed' => 'integer',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function bookingTrips(): HasMany
    {
        return $this->hasMany(BookingTrip::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function waitingLists(): HasMany
    {
        return $this->hasMany(WaitingList::class);
    }

    public function getAvailableSeatsCountAttribute(): int
    {
        $totalCapacity = $this->vehicle ? $this->vehicle->capacity : 12;

        $bookedSeats = BookingSeat::whereHas('bookingTrip', function ($q) {
            $q->where('schedule_id', $this->id)
                ->whereHas('booking', function ($bq) {
                    $bq->whereIn('status', Booking::ACTIVE_STATUSES);
                });
        })->whereIn('status', ['RESERVED', 'BOOKED'])->count();

        return max(0, $totalCapacity - $bookedSeats);
    }

    public function isFull(): bool
    {
        return $this->available_seats_count <= 0;
    }

    public static function intervalsOverlap(Carbon|string $depA, Carbon|string $arrA, Carbon|string $depB, Carbon|string $arrB): bool
    {
        $startA = $depA instanceof Carbon ? $depA : Carbon::parse($depA);
        $endA = $arrA instanceof Carbon ? $arrA : Carbon::parse($arrA);
        $startB = $depB instanceof Carbon ? $depB : Carbon::parse($depB);
        $endB = $arrB instanceof Carbon ? $arrB : Carbon::parse($arrB);

        return $startA->lt($endB) && $endA->gt($startB);
    }

    public static function hasConflict(string $column, int|string $ownerId, Carbon|string $departure, Carbon|string $arrival, ?int $ignoreScheduleId = null): bool
    {
        $start = $departure instanceof Carbon ? $departure : Carbon::parse($departure);
        $end = $arrival instanceof Carbon ? $arrival : Carbon::parse($arrival);

        return self::where($column, $ownerId)
            ->where('status', '!=', 'CANCELLED')
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->where('departure_time', '<', $end)
            ->where('arrival_time', '>', $start)
            ->exists();
    }

    public static function hasDriverConflict(int|string $driverId, Carbon|string $departure, Carbon|string $arrival, ?int $ignoreScheduleId = null): bool
    {
        return self::hasConflict('driver_id', $driverId, $departure, $arrival, $ignoreScheduleId);
    }

    public static function hasVehicleConflict(int|string $vehicleId, Carbon|string $departure, Carbon|string $arrival, ?int $ignoreScheduleId = null): bool
    {
        return self::hasConflict('vehicle_id', $vehicleId, $departure, $arrival, $ignoreScheduleId);
    }

    public static function findAvailableDriver(Carbon|string $departure, Carbon|string $arrival, int $rotationOffset = 0, ?int $ignoreScheduleId = null): ?Driver
    {
        $drivers = Driver::where('status', '!=', 'INACTIVE')->orderBy('id', 'asc')->get();
        if ($drivers->isEmpty()) {
            return null;
        }

        $count = $drivers->count();
        for ($i = 0; $i < $count; $i++) {
            $candidate = $drivers[($i + $rotationOffset) % $count];
            if (! self::hasDriverConflict($candidate->id, $departure, $arrival, $ignoreScheduleId)) {
                return $candidate;
            }
        }

        return null;
    }

    public static function findAvailableVehicle(Carbon|string $departure, Carbon|string $arrival, int $rotationOffset = 0, ?int $ignoreScheduleId = null): ?Vehicle
    {
        $vehicles = Vehicle::where('status', 'ACTIVE')->orderBy('id', 'asc')->get();
        if ($vehicles->isEmpty()) {
            return null;
        }

        $count = $vehicles->count();
        for ($i = 0; $i < $count; $i++) {
            $candidate = $vehicles[($i + $rotationOffset) % $count];
            if (! self::hasVehicleConflict($candidate->id, $departure, $arrival, $ignoreScheduleId)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Rebalance unassigned or conflicting upcoming WAITING schedules across active drivers
     * without ever double-booking the same driver on overlapping time intervals.
     */
    public static function rebalanceDriverAssignments(): void
    {
        $drivers = Driver::where('status', '!=', 'INACTIVE')->orderBy('id', 'asc')->get();
        if ($drivers->isEmpty()) {
            return;
        }

        $driverIntervals = [];
        foreach ($drivers as $driver) {
            $driverIntervals[$driver->id] = [];
        }

        $activeSchedules = self::where('status', '!=', 'CANCELLED')
            ->where('arrival_time', '>=', now())
            ->withCount(['bookingTrips', 'tickets'])
            ->orderBy('departure_time', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $needsAssignment = new Collection;

        foreach ($activeSchedules as $schedule) {
            $hasPassengers = ($schedule->booking_trips_count > 0) || ($schedule->tickets_count > 0);
            $driverId = $schedule->driver_id;

            $driverIsValid = $driverId && isset($driverIntervals[$driverId]);
            $driverIsBusy = false;

            if ($driverIsValid) {
                foreach ($driverIntervals[$driverId] as [$existingDep, $existingArr]) {
                    if (self::intervalsOverlap($schedule->departure_time, $schedule->arrival_time, $existingDep, $existingArr)) {
                        $driverIsBusy = true;
                        break;
                    }
                }
            }

            if ($driverIsValid && (! $driverIsBusy || $hasPassengers || $schedule->status !== 'WAITING')) {
                $driverIntervals[$driverId][] = [$schedule->departure_time, $schedule->arrival_time];
            } elseif ($schedule->status === 'WAITING') {
                $needsAssignment->push($schedule);
            }
        }

        foreach ($needsAssignment as $schedule) {
            $bestDriver = null;
            $lowestLoad = PHP_INT_MAX;

            foreach ($drivers as $driver) {
                $intervals = $driverIntervals[$driver->id];
                $conflict = false;
                foreach ($intervals as [$existingDep, $existingArr]) {
                    if (self::intervalsOverlap($schedule->departure_time, $schedule->arrival_time, $existingDep, $existingArr)) {
                        $conflict = true;
                        break;
                    }
                }

                if (! $conflict && count($intervals) < $lowestLoad) {
                    $lowestLoad = count($intervals);
                    $bestDriver = $driver;
                }
            }

            if ($bestDriver) {
                if ($schedule->driver_id !== $bestDriver->id) {
                    $schedule->update(['driver_id' => $bestDriver->id]);
                }
                $driverIntervals[$bestDriver->id][] = [$schedule->departure_time, $schedule->arrival_time];
            } elseif ($schedule->driver_id !== null) {
                $schedule->update(['driver_id' => null]);
            }
        }
    }
}
