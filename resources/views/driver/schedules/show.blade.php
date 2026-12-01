@extends('layouts.driver')

@section('title', 'Manifest & Pantauan Trip ' . $schedule->route->origin . ' - SIPP Driver')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<style>
    .leaflet-container {
        font-family: inherit;
        z-index: 10;
    }
    @keyframes driver-pulse {
        0% { transform: scale(0.6); opacity: 0.9; }
        100% { transform: scale(2.2); opacity: 0; }
    }
    .driver-halo {
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background-color: rgba(37, 99, 235, 0.45);
        animation: driver-pulse 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
    }
</style>
@endpush

@section('content')
<div class="space-y-5" x-data="driverManifest()" x-init="initMapAndPolling()">
    <!-- Top Back Navigation -->
    <div class="flex items-center justify-between">
        <a href="{{ route('driver.reports') }}" class="inline-flex items-center text-xs font-bold text-gray-700 hover:text-gray-900 bg-white border border-gray-300 hover:bg-gray-50 px-3.5 py-2 rounded-xl transition shadow-xs">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Laporan
        </a>
        <div class="flex items-center space-x-2">
            <span class="flex items-center text-[11px] text-blue-700 font-bold bg-blue-50 px-3 py-1 rounded-full border border-blue-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping mr-1.5"></span> Live GPS Sync
            </span>
            <a href="{{ route('driver.dashboard') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-800">
                <i class="fa-solid fa-gauge mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Header Trip Card -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
        <div class="flex justify-between items-start border-b border-gray-100 pb-3 mb-3">
            <div>
                <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-lg border border-blue-200 inline-block">
                    {{ $schedule->route->origin }} &rarr; {{ $schedule->route->destination }}
                </span>
                <h1 class="text-lg font-extrabold text-gray-900 mt-2">{{ $schedule->departure_time->format('d M Y - H:i') }} WIB</h1>
            </div>
            <span class="text-xs font-bold px-3 py-1 rounded-full bg-blue-600 text-white shadow-xs" x-text="tripStatus">
                {{ $schedule->status }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-gray-600">
            <p><i class="fa-solid fa-van-shuttle text-blue-600 mr-1.5"></i> Armada: <strong class="text-gray-900">{{ $schedule->vehicle->name }}</strong> ({{ $schedule->vehicle->license_plate }})</p>
            <p><i class="fa-solid fa-clock text-blue-600 mr-1.5"></i> Estimasi Tiba: <strong class="text-gray-900">{{ $schedule->arrival_time->format('H:i') }} WIB</strong></p>
        </div>

        <!-- Trip Status Advance Controls -->
        <div class="mt-4 pt-4 border-t border-gray-100">
            <span class="text-[10px] text-gray-500 uppercase font-bold tracking-wider block mb-2.5">Kontrol Status Perjalanan (Sinkron Realtime ke Penumpang)</span>
            <form action="{{ route('driver.trip.status', $schedule->id) }}" method="POST" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @csrf
                <button type="submit" name="status" value="BOARDING" class="font-bold text-xs py-2.5 rounded-xl transition border {{ $schedule->status === 'BOARDING' ? 'bg-blue-600 text-white border-blue-700 shadow' : 'bg-blue-50 hover:bg-blue-100 text-blue-700 border-blue-200' }} flex items-center justify-center space-x-1">
                    <i class="fa-solid fa-users"></i>
                    <span>BOARDING</span>
                </button>
                <button type="submit" name="status" value="IN_TRANSIT" class="font-bold text-xs py-2.5 rounded-xl transition border {{ $schedule->status === 'IN_TRANSIT' ? 'bg-blue-600 text-white border-blue-700 shadow' : 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' }} flex items-center justify-center space-x-1">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span>IN TRANSIT</span>
                </button>
                <button type="submit" name="status" value="ARRIVED" class="font-bold text-xs py-2.5 rounded-xl transition border {{ $schedule->status === 'ARRIVED' ? 'bg-blue-600 text-white border-blue-700 shadow' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border-indigo-200' }} flex items-center justify-center space-x-1">
                    <i class="fa-solid fa-flag-checkered"></i>
                    <span>TIBA DI TUJUAN</span>
                </button>
                <button type="submit" name="status" value="COMPLETED" class="font-bold text-xs py-2.5 rounded-xl transition border {{ $schedule->status === 'COMPLETED' ? 'bg-emerald-600 text-white border-emerald-700 shadow' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }} flex items-center justify-center space-x-1">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>SELESAI TRIP</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Live Interactive Map & GPS Broadcaster Card -->
    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="bg-gradient-to-r from-sipp-900 to-indigo-900 text-white p-4 flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-location-crosshairs text-blue-300"></i>
                    Peta Pantauan GPS Armada Real-Time
                </h2>
                <p class="text-[11px] text-blue-200 mt-0.5">
                    Rute: <span class="font-semibold text-white">{{ $schedule->route->origin }} &rarr; {{ $schedule->route->destination }}</span>
                </p>
            </div>

            <div class="flex items-center space-x-2">
                <button type="button" @click="toggleGpsBroadcasting()"
                        :class="isGpsBroadcasting ? 'bg-emerald-500 hover:bg-emerald-600 text-white ring-2 ring-emerald-300' : 'bg-blue-600 hover:bg-blue-500 text-white'"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow">
                    <span class="w-2 h-2 rounded-full" :class="isGpsBroadcasting ? 'bg-white animate-ping' : 'bg-blue-200'"></span>
                    <span x-text="isGpsBroadcasting ? 'GPS Realtime Aktif' : 'Aktifkan GPS Perangkat'"></span>
                </button>
            </div>
        </div>

        <div class="relative w-full h-[300px] sm:h-[380px] bg-gray-100">
            <div id="driverLiveMap" class="w-full h-full"></div>

            <div class="absolute bottom-4 right-4 z-20 flex flex-col space-y-2">
                <button type="button" @click="toggleMapStyle()" class="bg-white hover:bg-gray-100 text-gray-800 font-bold p-2.5 rounded-xl shadow-lg border border-gray-200 transition text-xs flex items-center space-x-1.5">
                    <i class="fa-solid text-sm" :class="mapStyle === 'satellite' ? 'fa-map text-blue-600' : 'fa-satellite text-emerald-600'"></i>
                    <span class="hidden sm:inline text-[11px]" x-text="mapStyle === 'satellite' ? 'Mode Jalan' : 'Mode Satelit'"></span>
                </button>
                <button type="button" @click="centerOnDriverVehicle()" class="bg-white hover:bg-gray-100 text-gray-800 font-bold p-2.5 rounded-xl shadow-lg border border-gray-200 transition text-xs flex items-center space-x-1.5">
                    <i class="fa-solid fa-crosshairs text-blue-600 text-sm"></i>
                    <span class="hidden sm:inline text-[11px]">Pusatkan Armada</span>
                </button>
                <button type="button" @click="userAdjustedMap = false; fitDriverRouteBounds()" class="bg-white hover:bg-gray-100 text-gray-800 font-bold p-2.5 rounded-xl shadow-lg border border-gray-200 transition text-xs flex items-center space-x-1.5">
                    <i class="fa-solid fa-route text-indigo-600 text-sm"></i>
                    <span class="hidden sm:inline text-[11px]">Lihat Rute</span>
                </button>
                <a href="https://www.google.com/maps/dir/?api=1&origin={{ urlencode($schedule->route->origin . ', Indonesia') }}&destination={{ urlencode($schedule->route->destination . ', Indonesia') }}&travelmode=driving" target="_blank" rel="noopener noreferrer" class="bg-blue-600 hover:bg-blue-700 text-white font-bold p-2.5 rounded-xl shadow-lg border border-blue-500 transition text-xs flex items-center space-x-1.5">
                    <i class="fa-solid fa-diamond-turn-right text-sm"></i>
                    <span class="hidden sm:inline text-[11px]">Google Maps</span>
                </a>
            </div>

            <div class="absolute top-3 left-3 z-20 bg-white/95 backdrop-blur border border-gray-200 text-gray-800 px-3 py-1.5 rounded-xl shadow-md text-xs flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                <span class="font-semibold text-[11px]" x-text="trackingStatusText">{{ $initialTracking['status_text'] ?? 'Standby' }}</span>
                <span class="text-blue-700 font-bold ml-1" x-text="'(' + currentSpeed + ' km/h)'"></span>
            </div>
        </div>

        <div class="bg-gray-50 p-3.5 text-xs text-gray-600 grid grid-cols-2 sm:grid-cols-4 gap-3 border-t border-gray-200">
            <div>
                <span class="text-[10px] text-gray-400 block uppercase font-bold">Titik Keberangkatan</span>
                <span class="text-gray-900 font-bold truncate block">{{ $initialTracking['origin']['name'] }}</span>
            </div>
            <div>
                <span class="text-[10px] text-gray-400 block uppercase font-bold">Titik Kedatangan</span>
                <span class="text-gray-900 font-bold truncate block">{{ $initialTracking['destination']['name'] }}</span>
            </div>
            <div>
                <span class="text-[10px] text-gray-400 block uppercase font-bold">Status GPS</span>
                <span class="font-bold" :class="isGpsBroadcasting ? 'text-emerald-600' : 'text-gray-600'" x-text="gpsStatusMessage">Standby</span>
            </div>
            <div>
                <span class="text-[10px] text-gray-400 block uppercase font-bold">Terakhir Update</span>
                <span class="text-gray-900 font-mono font-semibold" x-text="lastGpsUpdate || '{{ now()->format('H:i:s') }} WIB'">-</span>
            </div>
        </div>
    </div>

    <!-- Passenger Manifest List -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
        <div class="flex justify-between items-center mb-3.5 pb-2.5 border-b border-gray-100">
            <h2 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                <i class="fa-solid fa-users text-blue-600 mr-1.5"></i> Manifest Penumpang
                <span class="text-blue-700 font-mono ml-1" x-text="'(' + tickets.length + ' Orang)'">({{ $schedule->tickets->count() }})</span>
            </h2>
            <a href="{{ route('driver.scan') }}" class="text-[11px] bg-blue-600 hover:bg-blue-700 text-white font-bold px-3.5 py-1.5 rounded-xl shadow transition">
                + Scan QR Check-in
            </a>
        </div>

        <template x-if="tickets.length > 0">
            <div class="space-y-2.5">
                <template x-for="tkt in tickets" :key="tkt.id">
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 flex justify-between items-center transition hover:border-blue-300">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="w-7 h-7 rounded-lg bg-blue-600 text-white font-extrabold text-xs flex items-center justify-center shadow-xs" x-text="tkt.seat_number"></span>
                                <span class="font-bold text-gray-900 text-sm" x-text="tkt.passenger_name"></span>
                            </div>
                            <span class="text-[11px] text-gray-500 block mt-1 ml-9" x-text="'Booking: ' + tkt.booking_code + ' | Tel: ' + tkt.passenger_phone"></span>
                        </div>

                        <div>
                            <template x-if="tkt.is_checked_in">
                                <span class="text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1 rounded-full flex items-center">
                                    <i class="fa-solid fa-circle-check mr-1.5"></i> Checked-In
                                </span>
                            </template>
                            <template x-if="!tkt.is_checked_in">
                                <form :action="'/driver/checkin/' + tkt.id" method="POST" @submit="return confirm('Validasi check-in untuk ' + tkt.passenger_name + '?')">
                                    @csrf
                                    <button type="submit" class="text-[10px] bg-blue-600 hover:bg-blue-700 text-white font-bold px-3.5 py-1.5 rounded-full shadow transition">
                                        Check-In
                                    </button>
                                </form>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="tickets.length === 0">
            <div class="text-center py-6 text-xs text-gray-500">
                Belum ada penumpang terdaftar di trip ini.
            </div>
        </template>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
function driverManifest() {
    return {
        tripStatus: @js($schedule->status),
        tickets: @js($manifestArray),
        tracking: @js($initialTracking),
        trackingStatusText: @js($initialTracking['status_text'] ?? 'Standby'),
        currentSpeed: @js($initialTracking['current_speed'] ?? 0),

        map: null,
        baseLayer: null,
        mapStyle: 'street',
        vehicleMarker: null,
        routePolyline: null,
        routeGlowPolyline: null,
        originMarker: null,
        destMarker: null,
        pollTimer: null,
        userAdjustedMap: false,

        isGpsBroadcasting: false,
        gpsWatchId: null,
        gpsStatusMessage: 'GPS Standby (Simulasi Otomatis)',
        lastGpsUpdate: null,

        initMapAndPolling() {
            this.$nextTick(() => {
                this.setupDriverMap();
                this.startPolling();
            });
        },

        setupDriverMap() {
            if (!this.tracking) return;
            const mapEl = document.getElementById('driverLiveMap');
            if (!mapEl) return;

            const originCoords = [this.tracking.origin.lat, this.tracking.origin.lng];
            const destCoords = [this.tracking.destination.lat, this.tracking.destination.lng];
            const vehicleCoords = [this.tracking.current_location.lat, this.tracking.current_location.lng];
            const waypoints = this.tracking.waypoints || [originCoords, destCoords];

            this.map = L.map('driverLiveMap', {
                zoomControl: false,
                attributionControl: false
            }).setView(vehicleCoords, 10);

            L.control.zoom({ position: 'topright' }).addTo(this.map);

            this.applyTileLayer('street');

            this.map.on('dragstart zoomstart', (e) => {
                if (e && e.originalEvent) {
                    this.userAdjustedMap = true;
                }
            });

            const createCustomIcon = (htmlContent, size = [36, 36]) => {
                return L.divIcon({
                    className: 'custom-driver-icon',
                    html: htmlContent,
                    iconSize: size,
                    iconAnchor: [size[0] / 2, size[1] / 2],
                    popupAnchor: [0, -size[1] / 2]
                });
            };

            const originIcon = createCustomIcon(`
                <div style="background-color: #2563eb; color: white; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(37,99,235,0.4); border: 2px solid white; font-size: 14px;">
                    <i class="fa-solid fa-location-dot"></i>
                </div>
            `);

            const destIcon = createCustomIcon(`
                <div style="background-color: #10b981; color: white; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(16,185,129,0.4); border: 2px solid white; font-size: 14px;">
                    <i class="fa-solid fa-flag-checkered"></i>
                </div>
            `);

            const vehicleIcon = createCustomIcon(`
                <div style="position: relative; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;">
                    <div class="driver-halo"></div>
                    <div style="background: linear-gradient(135deg, #1d4ed8, #4338ca); color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 14px rgba(30,58,138,0.5); border: 2px solid white; font-size: 15px; position: relative; z-index: 2;">
                        <i class="fa-solid fa-van-shuttle"></i>
                    </div>
                </div>
            `, [44, 44]);

            this.routeGlowPolyline = L.polyline(waypoints, {
                color: '#3b82f6',
                weight: 9,
                opacity: 0.35,
                lineJoin: 'round',
                lineCap: 'round'
            }).addTo(this.map);

            this.routePolyline = L.polyline(waypoints, {
                color: '#1d4ed8',
                weight: 5,
                opacity: 0.95,
                lineJoin: 'round',
                lineCap: 'round'
            }).addTo(this.map);

            this.originMarker = L.marker(originCoords, { icon: originIcon }).addTo(this.map)
                .bindPopup(`<strong>Titik Asal: ${this.tracking.origin.name}</strong><br><small>${this.tracking.origin.terminal}</small>`);

            this.destMarker = L.marker(destCoords, { icon: destIcon }).addTo(this.map)
                .bindPopup(`<strong>Titik Tujuan: ${this.tracking.destination.name}</strong><br><small>${this.tracking.destination.terminal}</small>`);

            this.vehicleMarker = L.marker(vehicleCoords, { icon: vehicleIcon, zIndexOffset: 1000 }).addTo(this.map)
                .bindPopup(`<strong>Armada Anda: ${this.tracking.vehicle.name}</strong><br>Plat: ${this.tracking.vehicle.plate}`);

            this.fitDriverRouteBounds();
            setTimeout(() => {
                if (this.map) {
                    this.map.invalidateSize();
                    if (!this.userAdjustedMap) {
                        this.fitDriverRouteBounds();
                    }
                }
            }, 300);
            this.fetchExactClientRoad(originCoords, destCoords);

            window.addEventListener('resize', () => {
                if (this.map) this.map.invalidateSize();
            });
        },

        applyTileLayer(style) {
            if (!this.map) return;
            if (this.baseLayer) {
                this.map.removeLayer(this.baseLayer);
            }

            const tileConfigs = {
                street: {
                    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
                    options: { maxZoom: 19 }
                },
                satellite: {
                    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                    options: { maxZoom: 19 }
                },
                osm: {
                    url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                    options: { maxZoom: 19 }
                }
            };

            const selected = tileConfigs[style] || tileConfigs.street;
            let errorCount = 0;

            this.baseLayer = L.tileLayer(selected.url, selected.options);
            this.baseLayer.on('tileerror', () => {
                errorCount++;
                if (errorCount >= 3 && style !== 'osm') {
                    this.applyTileLayer('osm');
                }
            });
            this.baseLayer.addTo(this.map);
        },

        toggleMapStyle() {
            this.mapStyle = this.mapStyle === 'street' ? 'satellite' : 'street';
            this.applyTileLayer(this.mapStyle);
        },

        async fetchExactClientRoad(origin, dest) {
            try {
                const url = `https://router.project-osrm.org/route/v1/driving/${origin[1]},${origin[0]};${dest[1]},${dest[0]}?overview=full&geometries=geojson`;
                const res = await fetch(url);
                if (res.ok) {
                    const data = await res.json();
                    if (data.routes && data.routes[0] && data.routes[0].geometry) {
                        const coords = data.routes[0].geometry.coordinates.map(c => [c[1], c[0]]);
                        if (coords.length > 0) {
                            this.routePolyline.setLatLngs(coords);
                            if (this.routeGlowPolyline) {
                                this.routeGlowPolyline.setLatLngs(coords);
                            }
                            this.tracking.waypoints = coords;
                            if (!this.userAdjustedMap) {
                                this.fitDriverRouteBounds();
                            }
                        }
                    }
                }
            } catch (e) {}
        },

        fitDriverRouteBounds() {
            if (this.map && this.routePolyline) {
                const bounds = this.routePolyline.getBounds();
                if (bounds && bounds.isValid()) {
                    this.map.fitBounds(bounds, { padding: [36, 36], maxZoom: 13 });
                }
            }
        },

        centerOnDriverVehicle() {
            if (this.map && this.vehicleMarker) {
                this.map.setView(this.vehicleMarker.getLatLng(), 13, { animate: true });
            }
        },

        toggleGpsBroadcasting() {
            if (this.isGpsBroadcasting) {
                if (this.gpsWatchId) {
                    navigator.geolocation.clearWatch(this.gpsWatchId);
                    this.gpsWatchId = null;
                }
                this.isGpsBroadcasting = false;
                this.gpsStatusMessage = 'GPS Dimatikan (Simulasi Otomatis)';
            } else {
                if (!navigator.geolocation) {
                    alert('Browser Anda tidak mendukung Geolocation GPS.');
                    return;
                }

                this.gpsStatusMessage = 'Mencari sinyal GPS perangkat...';
                this.gpsWatchId = navigator.geolocation.watchPosition(
                    (position) => {
                        this.isGpsBroadcasting = true;
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        const speed = Math.round((position.coords.speed || 0) * 3.6);

                        this.sendGpsLocationToServer(lat, lng, speed);
                        this.gpsStatusMessage = `GPS Terhubung (±${Math.round(position.coords.accuracy)}m)`;
                    },
                    (error) => {
                        console.error('GPS error:', error);
                        this.isGpsBroadcasting = false;
                        this.gpsStatusMessage = 'Gagal mengakses GPS: ' + error.message;
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            }
        },

        async sendGpsLocationToServer(latitude, longitude, speed) {
            try {
                const response = await fetch("{{ route('driver.trip.location', $schedule->id) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ latitude, longitude, speed })
                });

                if (response.ok) {
                    const resData = await response.json();
                    this.lastGpsUpdate = resData.timestamp;
                    if (this.vehicleMarker) {
                        this.vehicleMarker.setLatLng(L.latLng(latitude, longitude));
                    }
                }
            } catch (err) {
                console.error("Failed to transmit GPS:", err);
            }
        },

        startPolling() {
            this.pollTimer = setInterval(() => {
                this.fetchManifest();
            }, 3000);
        },

        async fetchManifest() {
            try {
                const res = await fetch("{{ route('driver.api.live_manifest', $schedule->id) }}", {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.success) {
                        this.tripStatus = data.status;
                        this.tickets = data.tickets;
                        if (data.tracking) {
                            this.tracking = data.tracking;
                            this.trackingStatusText = data.tracking.status_text;
                            this.currentSpeed = data.tracking.current_speed;
                            if (this.vehicleMarker && data.tracking.current_location && !this.isGpsBroadcasting) {
                                this.vehicleMarker.setLatLng(L.latLng(data.tracking.current_location.lat, data.tracking.current_location.lng));
                            }
                        }
                    }
                }
            } catch (err) {
                console.error("Manifest live sync error:", err);
            }
        }
    };
}
</script>
@endpush
@endsection
