<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index()
    {
        $schedules = Schedule::with(['route', 'vehicle', 'driver.user'])
            ->withCount(['waitingLists' => function ($q) {
                $q->where('status', 'WAITING');
            }])
            ->orderBy('departure_time', 'desc')
            ->get();

        $routes = Route::where('is_active', true)->get();
        $vehicles = Vehicle::where('status', 'ACTIVE')->get();
        $drivers = Driver::where('status', '!=', 'INACTIVE')->with('user')->get();

        return view('admin.schedules.index', compact('schedules', 'routes', 'vehicles', 'drivers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'route_id' => ['required', 'exists:routes,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_id' => ['required', 'exists:drivers,id'],
            'departure_time' => ['required', 'date', 'after:now'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_extra' => ['nullable', 'boolean'],
        ]);

        $route = Route::findOrFail($validated['route_id']);
        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $driver = Driver::findOrFail($validated['driver_id']);

        if (! $route->is_active) {
            throw ValidationException::withMessages(['route_id' => 'Rute ini sedang non-aktif.']);
        }
        if ($vehicle->status !== 'ACTIVE') {
            throw ValidationException::withMessages(['vehicle_id' => 'Armada sedang dalam status maintenance dan tidak dapat dijadwalkan.']);
        }
        if ($driver->status === 'INACTIVE') {
            throw ValidationException::withMessages(['driver_id' => 'Driver berstatus non-aktif dan tidak dapat ditugaskan.']);
        }

        $departure = Carbon::parse($validated['departure_time']);
        $arrival = $departure->copy()->addMinutes($route->duration_minutes);

        $this->ensureNoScheduleConflict($validated['driver_id'], $validated['vehicle_id'], $departure, $arrival);

        Schedule::create([
            'route_id' => $validated['route_id'],
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'],
            'departure_time' => $departure,
            'arrival_time' => $arrival,
            'price' => $validated['price'],
            'status' => 'WAITING',
            'is_extra' => $request->boolean('is_extra'),
        ]);

        return back()->with('success', 'Jadwal perjalanan baru berhasil diterbitkan.');
    }

    public function update(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'route_id' => ['required', 'exists:routes,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'driver_id' => ['required', 'exists:drivers,id'],
            'departure_time' => ['required', 'date'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:WAITING,BOARDING,IN_TRANSIT,ARRIVED,COMPLETED,CANCELLED'],
            'is_extra' => ['nullable', 'boolean'],
        ]);

        $route = Route::findOrFail($validated['route_id']);
        $departure = Carbon::parse($validated['departure_time']);
        $arrival = $departure->copy()->addMinutes($route->duration_minutes);

        if ($validated['status'] !== 'CANCELLED') {
            $this->ensureNoScheduleConflict($validated['driver_id'], $validated['vehicle_id'], $departure, $arrival, $schedule->id);
        }

        $schedule->update([
            'route_id' => $validated['route_id'],
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'],
            'departure_time' => $departure,
            'arrival_time' => $arrival,
            'price' => $validated['price'],
            'status' => $validated['status'],
            'is_extra' => $request->boolean('is_extra'),
        ]);

        return back()->with('success', 'Jadwal perjalanan berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule)
    {
        if ($schedule->bookingTrips()->exists() || $schedule->tickets()->exists() || $schedule->waitingLists()->exists()) {
            return back()->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki pemesanan, tiket, atau daftar tunggu penumpang.');
        }

        $schedule->delete();

        return back()->with('success', 'Jadwal perjalanan berhasil dihapus.');
    }

    private function ensureNoScheduleConflict(int|string $driverId, int|string $vehicleId, Carbon $departure, Carbon $arrival, ?int $ignoreScheduleId = null): void
    {
        if (Schedule::hasDriverConflict($driverId, $departure, $arrival, $ignoreScheduleId)) {
            throw ValidationException::withMessages([
                'driver_id' => 'Driver ini sudah memiliki jadwal perjalanan lain yang waktunya bertabrakan.',
            ]);
        }

        if (Schedule::hasVehicleConflict($vehicleId, $departure, $arrival, $ignoreScheduleId)) {
            throw ValidationException::withMessages([
                'vehicle_id' => 'Armada kendaraan ini sedang digunakan pada jadwal lain di rentang waktu tersebut.',
            ]);
        }
    }
}
