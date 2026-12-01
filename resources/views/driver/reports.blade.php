@extends('layouts.driver')

@section('title', 'Laporan Pemesanan - SIPP Driver')

@section('content')
<div class="space-y-5">
    <!-- Page Header -->
    <div class="flex justify-between items-center flex-wrap gap-3">
        <div class="flex items-center space-x-3">
            <a href="{{ route('driver.dashboard') }}" class="inline-flex items-center text-xs font-bold text-gray-700 hover:text-gray-900 bg-white border border-gray-300 hover:bg-gray-50 px-3.5 py-2 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-arrow-left mr-1.5"></i> Dashboard
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-gray-900">Laporan Pemesanan</h1>
                <p class="text-xs text-gray-500">Riwayat tiket, manifes &amp; status perjalanan armada Anda</p>
            </div>
        </div>
        <a href="{{ route('driver.scan') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2 rounded-xl flex items-center shadow transition">
            <i class="fa-solid fa-qrcode mr-1.5"></i> Scan QR
        </a>
    </div>

    <!-- Summary Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => ''])) }}"
           class="bg-white border {{ !request('status') ? 'border-blue-600 ring-2 ring-blue-100' : 'border-gray-200' }} p-3.5 rounded-2xl flex items-center space-x-3 transition shadow-sm hover:border-blue-400">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-ticket text-base"></i>
            </div>
            <div>
                <span class="text-[10px] uppercase font-bold text-gray-500 tracking-wider block">Total Tiket</span>
                <span class="text-lg font-extrabold text-gray-900">{{ $totalTicketsCount }}</span>
            </div>
        </a>

        <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'checked_in'])) }}"
           class="bg-white border {{ request('status') === 'checked_in' ? 'border-blue-600 ring-2 ring-blue-100' : 'border-gray-200' }} p-3.5 rounded-2xl flex items-center space-x-3 transition shadow-sm hover:border-blue-400">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-user-check text-base"></i>
            </div>
            <div>
                <span class="text-[10px] uppercase font-bold text-gray-500 tracking-wider block">Sudah Naik</span>
                <span class="text-lg font-extrabold text-emerald-600">{{ $checkedInCount }}</span>
            </div>
        </a>

        <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'pending'])) }}"
           class="bg-white border {{ request('status') === 'pending' ? 'border-blue-600 ring-2 ring-blue-100' : 'border-gray-200' }} p-3.5 rounded-2xl flex items-center space-x-3 transition shadow-sm hover:border-blue-400">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-user-clock text-base"></i>
            </div>
            <div>
                <span class="text-[10px] uppercase font-bold text-gray-500 tracking-wider block">Belum Naik</span>
                <span class="text-lg font-extrabold text-amber-600">{{ $pendingCount }}</span>
            </div>
        </a>

        <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'trip_active'])) }}"
           class="bg-white border {{ request('status') === 'trip_active' ? 'border-blue-600 ring-2 ring-blue-100' : 'border-gray-200' }} p-3.5 rounded-2xl flex items-center space-x-3 transition shadow-sm hover:border-blue-400">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-van-shuttle text-base"></i>
            </div>
            <div>
                <span class="text-[10px] uppercase font-bold text-gray-500 tracking-wider block">Trip Berjalan</span>
                <span class="text-lg font-extrabold text-indigo-700">{{ $tripActiveCount }}</span>
            </div>
        </a>

        <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'trip_completed'])) }}"
           class="bg-white border {{ request('status') === 'trip_completed' ? 'border-blue-600 ring-2 ring-blue-100' : 'border-gray-200' }} p-3.5 rounded-2xl flex items-center space-x-3 col-span-2 sm:col-span-1 transition shadow-sm hover:border-blue-400">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-flag-checkered text-base"></i>
            </div>
            <div>
                <span class="text-[10px] uppercase font-bold text-gray-500 tracking-wider block">Trip Selesai</span>
                <span class="text-lg font-extrabold text-blue-700">{{ $tripCompletedCount }}</span>
            </div>
        </a>
    </div>

    <!-- Filter Form & Category Pills -->
    <div class="bg-white border border-gray-200 rounded-2xl p-4 space-y-3 shadow-sm">
        <form method="GET" action="{{ route('driver.reports') }}" class="space-y-3">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <div class="relative flex-grow">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-blue-600 text-xs">
                        <i class="fa-regular fa-calendar"></i>
                    </span>
                    <input type="date" name="date" value="{{ request('date') }}" class="w-full bg-gray-50 border border-gray-300 text-gray-800 text-xs font-semibold rounded-xl pl-9 pr-3 py-2.5 focus:ring-2 focus:ring-blue-500 focus:outline-none focus:bg-white">
                </div>
                <div class="flex items-center space-x-2">
                    <button type="submit" class="flex-1 sm:flex-none bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow flex items-center justify-center space-x-1.5">
                        <i class="fa-solid fa-filter text-[11px]"></i>
                        <span>Filter Tanggal</span>
                    </button>
                    @if(request('date') || request('status'))
                        <a href="{{ route('driver.reports') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs px-3 py-2.5 rounded-xl transition flex items-center justify-center" title="Reset Semua Filter">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="pt-1 overflow-x-auto">
                <div class="flex items-center space-x-2 pb-1 text-xs whitespace-nowrap min-w-max">
                    <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => ''])) }}"
                       class="px-3.5 py-1.5 rounded-xl font-bold transition flex items-center space-x-1.5 {{ !request('status') ? 'bg-blue-600 text-white shadow' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        <span>Semua</span>
                        <span class="text-[10px] px-1.5 rounded-full {{ !request('status') ? 'bg-blue-800 text-blue-100' : 'bg-white text-gray-600' }}">{{ $totalTicketsCount }}</span>
                    </a>

                    <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'checked_in'])) }}"
                       class="px-3.5 py-1.5 rounded-xl font-bold transition flex items-center space-x-1.5 {{ request('status') === 'checked_in' ? 'bg-blue-600 text-white shadow' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        <i class="fa-solid fa-circle-check text-[11px] {{ request('status') === 'checked_in' ? 'text-white' : 'text-emerald-600' }}"></i>
                        <span>Sudah Naik</span>
                        <span class="text-[10px] px-1.5 rounded-full {{ request('status') === 'checked_in' ? 'bg-blue-800 text-blue-100' : 'bg-white text-gray-600' }}">{{ $checkedInCount }}</span>
                    </a>

                    <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'pending'])) }}"
                       class="px-3.5 py-1.5 rounded-xl font-bold transition flex items-center space-x-1.5 {{ request('status') === 'pending' ? 'bg-blue-600 text-white shadow' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        <i class="fa-solid fa-clock text-[11px] {{ request('status') === 'pending' ? 'text-white' : 'text-amber-600' }}"></i>
                        <span>Belum Naik</span>
                        <span class="text-[10px] px-1.5 rounded-full {{ request('status') === 'pending' ? 'bg-blue-800 text-blue-100' : 'bg-white text-gray-600' }}">{{ $pendingCount }}</span>
                    </a>

                    <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'trip_active'])) }}"
                       class="px-3.5 py-1.5 rounded-xl font-bold transition flex items-center space-x-1.5 {{ request('status') === 'trip_active' ? 'bg-blue-600 text-white shadow' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        <i class="fa-solid fa-van-shuttle text-[11px] {{ request('status') === 'trip_active' ? 'text-white' : 'text-blue-600' }}"></i>
                        <span>Belum Selesai Trip</span>
                        <span class="text-[10px] px-1.5 rounded-full {{ request('status') === 'trip_active' ? 'bg-blue-800 text-blue-100' : 'bg-white text-gray-600' }}">{{ $tripActiveCount }}</span>
                    </a>

                    <a href="{{ route('driver.reports', array_merge(request()->query(), ['status' => 'trip_completed'])) }}"
                       class="px-3.5 py-1.5 rounded-xl font-bold transition flex items-center space-x-1.5 {{ request('status') === 'trip_completed' ? 'bg-blue-600 text-white shadow' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        <i class="fa-solid fa-flag-checkered text-[11px] {{ request('status') === 'trip_completed' ? 'text-white' : 'text-indigo-600' }}"></i>
                        <span>Sudah Selesai Trip</span>
                        <span class="text-[10px] px-1.5 rounded-full {{ request('status') === 'trip_completed' ? 'bg-blue-800 text-blue-100' : 'bg-white text-gray-600' }}">{{ $tripCompletedCount }}</span>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Ticket List -->
    <div class="space-y-3">
        @forelse($tickets as $ticket)
            @php
                $sch = $ticket->schedule;
                $isTripCompleted = ($sch?->status === 'COMPLETED');
                $isTripCancelled = ($sch?->status === 'CANCELLED');
            @endphp
            <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition">
                <div class="flex justify-between items-start border-b border-gray-100 pb-3 mb-3 flex-wrap gap-2">
                    <div>
                        <span class="text-xs font-mono text-blue-700 bg-blue-50 border border-blue-100 px-2.5 py-0.5 rounded-md font-bold tracking-wider inline-block">
                            {{ $ticket->ticket_code }}
                        </span>
                        <span class="text-[11px] text-gray-500 ml-2">
                            Booking: <strong class="text-gray-800">{{ $ticket->booking?->booking_code ?? '-' }}</strong>
                        </span>
                    </div>

                    <div class="flex items-center space-x-1.5 flex-wrap gap-y-1">
                        @if($isTripCompleted)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                <i class="fa-solid fa-flag-checkered mr-1 text-[9px]"></i> Trip Selesai
                            </span>
                            @if($ticket->is_checked_in)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-200">
                                    <i class="fa-solid fa-check-double mr-1 text-[9px]"></i> Riwayat Check-In
                                </span>
                            @endif
                        @elseif($isTripCancelled)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                <i class="fa-solid fa-ban mr-1 text-[9px]"></i> Trip Dibatalkan
                            </span>
                        @else
                            @if($ticket->is_checked_in)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check mr-1 text-[9px]"></i> Sudah Naik
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <i class="fa-solid fa-clock mr-1 text-[9px]"></i> Belum Naik
                                </span>
                            @endif

                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                <i class="fa-solid fa-van-shuttle mr-1 text-[9px]"></i> {{ $sch?->status ?? 'AKTIF' }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 mb-3 text-xs space-y-1.5">
                    <div class="flex justify-between items-center flex-wrap gap-1">
                        <span class="font-bold text-gray-900">
                            <i class="fa-solid fa-route text-blue-600 mr-1.5"></i>
                            {{ $sch?->route?->origin ?? '-' }} &rarr; {{ $sch?->route?->destination ?? '-' }}
                        </span>
                        <span class="bg-white text-blue-700 px-2.5 py-0.5 rounded-md text-[11px] font-bold border border-blue-200">
                            Kursi {{ $ticket->bookingSeat?->vehicleSeat?->seat_number ?? '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between text-gray-500 text-[11px] flex-wrap gap-1">
                        <span>
                            <i class="fa-regular fa-calendar-check mr-1 text-blue-600"></i>
                            {{ $sch?->departure_time ? $sch->departure_time->format('d M Y, H:i') : '-' }} WIB
                        </span>
                        <span>
                            <i class="fa-solid fa-van-shuttle mr-1 text-blue-600"></i>
                            {{ $sch?->vehicle?->name ?? 'Armada' }} ({{ $sch?->vehicle?->license_plate ?? '-' }})
                        </span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 text-xs pt-1">
                    <div>
                        <p class="font-bold text-gray-900 text-sm">
                            <i class="fa-solid fa-user text-blue-600 mr-1.5"></i>{{ $ticket->passenger?->name ?? 'Penumpang' }}
                        </p>
                        <p class="text-[11px] text-gray-500">
                            Pemesan: <span class="text-gray-700 font-medium">{{ $ticket->booking?->user?->name ?? '-' }}</span> | Tel: {{ $ticket->passenger?->phone ?? $ticket->booking?->user?->phone ?? '-' }}
                        </p>
                    </div>

                    <div class="flex items-center space-x-2 w-full sm:w-auto justify-end">
                        @php
                            $userPhone = $ticket->passenger?->phone ?? $ticket->booking?->user?->phone ?? null;
                            $waPhone = $userPhone ? preg_replace('/[^0-9]/', '', $userPhone) : null;
                            if ($waPhone && str_starts_with($waPhone, '0')) {
                                $waPhone = '62' . substr($waPhone, 1);
                            }
                        @endphp

                        @if($waPhone)
                            <a href="https://wa.me/{{ $waPhone }}?text=Halo%20{{ urlencode($ticket->passenger?->name ?? 'Penumpang') }},%20saya%20driver%20SIPP%20perjalanan%20{{ urlencode($sch?->route?->origin ?? '') }}%20ke%20{{ urlencode($sch?->route?->destination ?? '') }}."
                               target="_blank"
                               class="bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 font-bold text-xs px-3 py-2 rounded-xl flex items-center transition"
                               title="Hubungi Penumpang via WhatsApp">
                                <i class="fa-brands fa-whatsapp text-sm mr-1 text-emerald-600"></i> WA
                            </a>
                        @endif

                        @if(!$ticket->is_checked_in && !$isTripCompleted && !$isTripCancelled)
                            <form action="{{ route('driver.checkin', $ticket->id) }}" method="POST" onsubmit="return confirm('Validasi check-in untuk {{ $ticket->passenger?->name ?? 'Penumpang' }}?')">
                                @csrf
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-3.5 py-2 rounded-xl transition shadow flex items-center">
                                    <i class="fa-solid fa-check mr-1 text-[10px]"></i> Check-In
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('driver.schedules.show', $ticket->schedule_id) }}"
                           class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 font-bold text-xs px-3.5 py-2 rounded-xl flex items-center transition">
                            <i class="fa-solid fa-eye mr-1 text-blue-600"></i> Detail
                        </a>
                    </div>
                </div>

                @if($ticket->is_checked_in && $ticket->checked_in_at)
                    <div class="mt-3 pt-2.5 border-t border-gray-100 text-[11px] text-emerald-600 font-medium flex items-center justify-between">
                        <span><i class="fa-solid fa-circle-info mr-1"></i> Tervalidasi Naik oleh Pengemudi</span>
                        <span class="font-mono">{{ $ticket->checked_in_at->format('d/m/Y H:i') }} WIB</span>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center text-gray-500 space-y-2 shadow-sm">
                <i class="fa-solid fa-receipt text-3xl text-gray-300 mb-1"></i>
                <p class="text-sm font-semibold text-gray-700">Belum Ada Data Sesuai Filter</p>
                <p class="text-xs text-gray-500">Tidak ada tiket penumpang pada kategori filter yang dipilih.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
