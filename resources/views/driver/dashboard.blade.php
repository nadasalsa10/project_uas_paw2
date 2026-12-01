@extends('layouts.driver')

@section('title', 'Dashboard Driver - SIPP')

@section('content')
<div class="space-y-5" x-data="driverDashboard()" x-init="startPolling()">
    <!-- Driver Info Banner -->
    <div class="bg-gradient-to-br from-sipp-900 via-blue-900 to-indigo-900 text-white rounded-2xl p-5 shadow-xl">
        <div class="flex justify-between items-center">
            <div>
                <span class="text-[10px] text-blue-200 block uppercase font-bold tracking-wider">Pengemudi Resmi SIPP</span>
                <h1 class="text-lg font-extrabold text-white mt-0.5">{{ Auth::user()->name }}</h1>
                <p class="text-xs text-blue-200 font-mono mt-1"><i class="fa-solid fa-id-card text-[10px] mr-1"></i> SIM: {{ $driver->license_number }}</p>
            </div>
            <div class="text-right">
                <span class="text-xs bg-blue-600/50 text-white border border-blue-400/40 px-3 py-1 rounded-full font-bold inline-block">
                    {{ $driver->status }}
                </span>
                <span class="flex items-center justify-end text-[10px] text-blue-200 font-semibold mt-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping mr-1.5 inline-block"></span> Live Sync Aktif
                </span>
            </div>
        </div>
    </div>

    <!-- Live Customer Booking Alert (Real-Time Notification of New Customer Orders) -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
        <div class="flex justify-between items-center border-b border-gray-100 pb-3 mb-3">
            <span class="text-xs bg-blue-50 text-blue-700 border border-blue-200 px-3 py-1 rounded-full font-bold flex items-center">
                <i class="fa-solid fa-bell text-blue-600 mr-1.5"></i> Pesanan Penumpang Real-Time
            </span>
            <div class="flex items-center space-x-2">
                <span class="text-xs text-gray-500 font-semibold" x-text="bookings.length + ' Penumpang Masuk'">
                    {{ $recentCustomerBookings->count() }} Penumpang Masuk
                </span>
                <button @click="fetchBookings()" class="text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 p-1.5 rounded-lg text-xs transition" title="Refresh Live">
                    <i class="fa-solid fa-rotate" :class="{ 'fa-spin': isRefreshing }"></i>
                </button>
            </div>
        </div>

        <!-- Alpine Live Rendered Bookings -->
        <template x-if="bookings.length > 0">
            <div class="space-y-2.5">
                <template x-for="item in bookings" :key="item.id">
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 flex justify-between items-center text-xs transition hover:border-blue-300">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="bg-blue-600 text-white font-bold px-2.5 py-0.5 rounded-md text-[10px]" x-text="'Kursi ' + item.seat_number"></span>
                                <span class="font-bold text-gray-900" x-text="item.passenger_name"></span>
                            </div>
                            <span class="text-[11px] text-gray-500 block mt-1" x-text="item.origin + ' → ' + item.destination + ' | ' + item.departure_time + ' WIB'"></span>
                        </div>

                        <div class="text-right">
                            <span class="text-[10px] text-blue-700 font-mono font-bold block" x-text="item.booking_code"></span>
                            <template x-if="item.is_checked_in">
                                <span class="text-[11px] text-emerald-600 font-bold"><i class="fa-solid fa-check mr-0.5"></i> Checked-In</span>
                            </template>
                            <template x-if="!item.is_checked_in">
                                <span class="text-[11px] text-amber-600 font-bold">Siap Boarding</span>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <!-- Fallback if no bookings -->
        <template x-if="bookings.length === 0">
            <div class="text-center py-5 text-xs text-gray-500">
                <i class="fa-regular fa-clock text-lg text-gray-400 block mb-1"></i>
                Menunggu pesanan tiket dari penumpang baru...
            </div>
        </template>
    </div>

    <!-- Active Trip Banner (If any) -->
    @if($activeTrip)
        <div class="bg-gradient-to-r from-blue-900 to-indigo-900 text-white rounded-2xl p-5 shadow-xl border border-blue-700/50">
            <span class="text-[10px] bg-blue-500/40 text-blue-100 border border-blue-400/30 px-2.5 py-0.5 rounded-full font-bold uppercase tracking-wider mb-2 inline-block">
                Perjalanan Sedang Berjalan
            </span>
            <h3 class="text-lg font-extrabold text-white">
                {{ $activeTrip->route->origin }} <i class="fa-solid fa-arrow-right text-xs mx-1 text-blue-300"></i> {{ $activeTrip->route->destination }}
            </h3>
            <p class="text-xs text-blue-200 mt-1">
                Jam: {{ $activeTrip->departure_time->format('H:i') }} WIB | Armada: {{ $activeTrip->vehicle->name }} ({{ $activeTrip->vehicle->license_plate }})
            </p>

            <div class="mt-4 pt-3 border-t border-blue-800/70 flex justify-between items-center gap-2">
                <a href="{{ route('driver.schedules.show', $activeTrip->id) }}" class="bg-white text-blue-900 hover:bg-blue-50 font-bold text-xs px-4 py-2 rounded-xl transition shadow">
                    Buka Manifest &amp; Status
                </a>
                <a href="{{ route('driver.scan') }}" class="bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs px-4 py-2 rounded-xl transition shadow">
                    <i class="fa-solid fa-qrcode mr-1"></i> Scan QR
                </a>
            </div>
        </div>
    @endif

    <!-- Quick Actions -->
    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('driver.scan') }}" class="bg-blue-600 hover:bg-blue-700 text-white p-4 rounded-2xl shadow-lg text-center transition flex flex-col items-center justify-center">
            <i class="fa-solid fa-qrcode text-2xl mb-1.5"></i>
            <span class="text-xs font-extrabold">Scan QR Tiket</span>
            <span class="text-[10px] text-blue-100 font-medium">Validasi Check-In</span>
        </a>
        <a href="{{ route('driver.schedules') }}" class="bg-white hover:bg-blue-50/40 text-gray-800 border border-gray-200 p-4 rounded-2xl shadow-sm text-center transition flex flex-col items-center justify-center">
            <i class="fa-solid fa-calendar-days text-2xl text-blue-600 mb-1.5"></i>
            <span class="text-xs font-bold text-gray-900">Jadwal Tugas</span>
            <span class="text-[10px] text-gray-500">Daftar Trip Saya</span>
        </a>
    </div>

    <!-- Today's Schedule & Passenger Count Cards -->
    <div>
        <h2 class="text-base font-bold text-gray-900 mb-3 flex items-center">
            <i class="fa-solid fa-clipboard-list text-blue-600 mr-2"></i> Jadwal Penugasan &amp; Manifest Penumpang
        </h2>

        <div class="space-y-3">
            @forelse($todaySchedules as $sch)
                @php
                    $checkedInCount = $sch->tickets->where('is_checked_in', true)->count();
                    $totalBookedCount = $sch->tickets->count();
                @endphp
                <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition">
                    <div class="flex justify-between items-start border-b border-gray-100 pb-3 mb-3">
                        <div>
                            <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-md border border-blue-100 inline-block">
                                {{ $sch->route->origin }} &rarr; {{ $sch->route->destination }}
                            </span>
                            <h4 class="font-extrabold text-gray-900 text-base mt-1.5">{{ $sch->departure_time->format('d M - H:i') }} WIB</h4>
                        </div>
                        <span class="text-[11px] font-bold px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-800">
                            {{ $sch->status }}
                        </span>
                    </div>

                    <div class="text-xs text-gray-600 space-y-1 mb-3">
                        <p><i class="fa-solid fa-van-shuttle mr-1.5 text-blue-600"></i> Armada: <strong class="text-gray-900">{{ $sch->vehicle->name }}</strong> ({{ $sch->vehicle->license_plate }})</p>
                        <p><i class="fa-solid fa-users mr-1.5 text-blue-600"></i> Total Penumpang Memesan: <strong class="text-blue-700 font-bold text-sm">{{ $totalBookedCount }}</strong> / {{ $sch->vehicle->capacity }} Kursi</p>
                        <p><i class="fa-solid fa-circle-check mr-1.5 text-emerald-600"></i> Sudah Check-In: <strong class="text-gray-900">{{ $checkedInCount }} Penumpang</strong></p>
                    </div>

                    @if($totalBookedCount > 0)
                        <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 mb-3.5 space-y-1.5">
                            <span class="text-[10px] text-gray-500 uppercase font-bold tracking-wider block">Daftar Penumpang Mobil Ini:</span>
                            @foreach($sch->tickets as $tkt)
                                <div class="flex justify-between items-center text-xs py-1 border-b border-gray-200/70 last:border-0">
                                    <span class="text-gray-800 font-medium"><strong class="text-blue-700">[{{ $tkt->bookingSeat?->vehicleSeat?->seat_number ?? '-' }}]</strong> {{ $tkt->passenger?->name ?? 'Penumpang' }}</span>
                                    <span class="text-[11px] text-gray-500 font-mono">{{ $tkt->passenger?->phone ?? 'No HP' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <a href="{{ route('driver.schedules.show', $sch->id) }}" class="block w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-center text-xs py-2.5 rounded-xl transition shadow">
                        Buka Detail Manifest &amp; Update Status Trip
                    </a>
                </div>
            @empty
                <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center text-gray-500 text-xs shadow-sm">
                    <i class="fa-solid fa-calendar-check text-2xl mb-2 text-gray-400 block"></i>
                    Tidak ada jadwal penugasan perjalanan untuk Anda saat ini.
                </div>
            @endforelse
        </div>
    </div>
</div>

<script>
function driverDashboard() {
    return {
        bookings: @js($recentBookingsArray),
        isRefreshing: false,
        pollTimer: null,

        startPolling() {
            this.pollTimer = setInterval(() => {
                this.fetchBookings();
            }, 3000);
        },

        async fetchBookings() {
            this.isRefreshing = true;
            try {
                const res = await fetch("{{ route('driver.api.live_bookings') }}", {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.bookings) {
                        this.bookings = data.bookings;
                    }
                }
            } catch (err) {
                console.error("Live sync error:", err);
            } finally {
                this.isRefreshing = false;
            }
        }
    };
}
</script>
@endsection
