@extends('layouts.driver')

@section('title', 'Jadwal Penugasan - SIPP Driver')

@section('content')
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <h1 class="text-lg font-extrabold text-gray-900">Semua Penugasan Perjalanan</h1>
        <a href="{{ route('driver.dashboard') }}" class="inline-flex items-center text-xs font-bold text-gray-700 hover:text-gray-900 bg-white border border-gray-300 hover:bg-gray-50 px-3.5 py-2 rounded-xl transition shadow-xs">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Dashboard
        </a>
    </div>

    <div class="space-y-3">
        @forelse($schedules as $sch)
            <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex justify-between items-start border-b border-gray-100 pb-3 mb-3">
                    <div>
                        <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-md border border-blue-100 inline-block">
                            {{ $sch->route->origin }} &rarr; {{ $sch->route->destination }}
                        </span>
                        <h3 class="font-extrabold text-gray-900 text-base mt-1.5">{{ $sch->departure_time->format('d M Y - H:i') }} WIB</h3>
                    </div>
                    <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-blue-50 text-blue-800 border border-blue-200">
                        {{ $sch->status }}
                    </span>
                </div>

                <div class="text-xs text-gray-600 mb-4">
                    <p><i class="fa-solid fa-van-shuttle text-blue-600 mr-1.5"></i> Armada: <strong class="text-gray-900">{{ $sch->vehicle->name }}</strong> ({{ $sch->vehicle->license_plate }})</p>
                </div>

                <a href="{{ route('driver.schedules.show', $sch->id) }}" class="block w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-center text-xs py-2.5 rounded-xl shadow transition">
                    Buka Manifest Trip
                </a>
            </div>
        @empty
            <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center text-gray-500 text-xs shadow-sm">
                Belum ada penugasan perjalanan.
            </div>
        @endforelse
    </div>
</div>
@endsection
