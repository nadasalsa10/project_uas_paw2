@extends('layouts.app')

@section('title', 'E-Ticket ' . $ticket->ticket_code . ' - SIPP')

@push('styles')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        html, body {
            background: #ffffff !important;
            color: #0f172a !important;
            margin: 0 !important;
            padding: 0 !important;
            height: auto !important;
            min-height: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        main {
            padding: 0 !important;
            margin: 0 !important;
        }

        .ticket-print-wrapper {
            max-width: 100% !important;
            padding: 0 !important;
            margin: 0 auto !important;
        }

        .ticket-print-sheet {
            max-width: 680px !important;
            width: 100% !important;
            margin: 0 auto !important;
            box-shadow: none !important;
            border: 1.5px solid #1e293b !important;
            border-radius: 12px !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
            opacity: 1 !important;
            transform: none !important;
        }

        .ticket-print-sheet * {
            opacity: 1 !important;
            transform: none !important;
            transition: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $route = $ticket->schedule?->route;
    $vehicle = $ticket->schedule?->vehicle;
    $driverUser = $ticket->schedule?->driver?->user;
    $seatNumber = $ticket->bookingSeat?->vehicleSeat?->seat_number ?? '-';
    $depTime = $ticket->schedule?->departure_time;
    $arrTime = $ticket->schedule?->arrival_time;
    $durationMinutes = (int) ($route?->duration_minutes ?? 0);
    $durationText = $durationMinutes > 0
        ? floor($durationMinutes / 60) . 'j ' . ($durationMinutes % 60) . 'm'
        : null;
    $qrPayload = $ticket->qr_code_hash ?? $ticket->ticket_code;
@endphp

<div class="ticket-print-wrapper max-w-2xl mx-auto px-4 py-8">
    <!-- Screen Action Bar (Tidak Ikut Tercetak) -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ $ticket->booking_id ? route('customer.orders.show', $ticket->booking_id) : route('customer.orders.index') }}"
           class="inline-flex items-center text-xs font-bold text-gray-700 hover:text-gray-900 bg-white border border-gray-300 hover:bg-gray-50 px-3.5 py-2 rounded-xl transition shadow-xs">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Detail Pesanan
        </a>

        <button type="button" onclick="window.print()"
                class="inline-flex items-center space-x-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow transition">
            <i class="fa-solid fa-print"></i>
            <span>Cetak Tiket / Simpan PDF</span>
        </button>
    </div>

    <!-- Boarding Pass E-Ticket Sheet -->
    <article class="ticket-print-sheet bg-white rounded-3xl border-2 border-blue-900 shadow-2xl overflow-hidden">
        <!-- Header Banner (Kontras Tinggi Saat Layar & Cetak) -->
        <div class="bg-gradient-to-r from-blue-900 to-indigo-900 text-white px-6 py-5 print:bg-none print:bg-white print:text-slate-900 print:border-b-2 print:border-slate-800 print:py-4">
            <div class="flex flex-wrap justify-between items-start gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] bg-blue-500/40 border border-blue-300/40 px-2.5 py-0.5 rounded-full font-bold uppercase tracking-wider text-blue-100 print:bg-slate-100 print:text-slate-800 print:border-slate-400">
                            Official E-Ticket SIPP
                        </span>
                        @if($ticket->schedule?->is_extra)
                            <span class="text-[10px] bg-amber-400/20 border border-amber-300/40 px-2 py-0.5 rounded-full font-bold uppercase tracking-wider text-amber-200 print:bg-amber-50 print:text-amber-800 print:border-amber-400">
                                Extra Mudik
                            </span>
                        @endif
                    </div>
                    <h1 class="text-2xl font-black mt-2 tracking-wider leading-none print:text-slate-900">
                        <i class="fa-solid fa-van-shuttle mr-1.5 text-blue-300 print:text-blue-900"></i>SIPP TRAVEL
                    </h1>
                    <p class="text-xs text-blue-200 mt-1 print:text-slate-600">Sistem Informasi Pulang Pergi &bull; Boarding Pass Resmi</p>
                </div>

                <div class="text-left sm:text-right print:text-right">
                    <span class="text-[10px] uppercase tracking-wider text-blue-200 block font-semibold print:text-slate-500">Kode Tiket</span>
                    <span class="font-mono font-black text-base text-yellow-300 tracking-wide block print:text-slate-900">{{ $ticket->ticket_code }}</span>
                    @if($ticket->booking?->booking_code)
                        <span class="text-[11px] font-mono text-blue-100 block mt-0.5 print:text-slate-700">
                            Booking: <strong>{{ $ticket->booking->booking_code }}</strong>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Route Summary Banner -->
        <div class="px-6 py-5 bg-slate-50/70 border-b border-gray-200 print:bg-white print:py-4">
            <div class="grid grid-cols-3 items-center gap-3">
                <div class="text-left">
                    <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider block print:text-slate-600">Kota Asal</span>
                    <span class="text-base sm:text-xl font-black text-blue-950 leading-tight block mt-0.5 print:text-slate-900">
                        {{ $route?->origin ?? 'Asal' }}
                    </span>
                    <span class="text-xs font-bold text-blue-700 block mt-1 print:text-slate-800">
                        {{ $depTime ? $depTime->format('H:i') . ' WIB' : '-' }}
                    </span>
                </div>

                <div class="text-center px-1">
                    <div class="flex items-center justify-center gap-1.5 text-blue-600 print:text-slate-800">
                        <span class="w-2 h-2 rounded-full bg-blue-600 print:bg-slate-800"></span>
                        <span class="flex-1 border-t-2 border-dashed border-blue-300 print:border-slate-500"></span>
                        <i class="fa-solid fa-van-shuttle text-base"></i>
                        <span class="flex-1 border-t-2 border-dashed border-blue-300 print:border-slate-500"></span>
                        <span class="w-2 h-2 rounded-full bg-emerald-600 print:bg-slate-800"></span>
                    </div>
                    @if($durationText)
                        <span class="inline-block mt-1.5 text-[10px] font-bold text-gray-600 bg-white border border-gray-200 px-2 py-0.5 rounded-full print:text-slate-700 print:border-slate-400">
                            Estimasi {{ $durationText }}
                        </span>
                    @endif
                </div>

                <div class="text-right">
                    <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider block print:text-slate-600">Kota Tujuan</span>
                    <span class="text-base sm:text-xl font-black text-blue-950 leading-tight block mt-0.5 print:text-slate-900">
                        {{ $route?->destination ?? 'Tujuan' }}
                    </span>
                    <span class="text-xs font-bold text-gray-700 block mt-1 print:text-slate-800">
                        {{ $arrTime ? 'Tiba ' . $arrTime->format('H:i') . ' WIB' : 'Sesuai Rute' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Perforation Divider (Garis Sobek Boarding Pass) -->
        <div class="relative flex items-center bg-white">
            <div class="w-4 h-7 bg-gray-50 border-r border-y border-gray-300 rounded-r-full -ml-px print:bg-white print:border-slate-800"></div>
            <div class="flex-1 border-t-2 border-dashed border-gray-300 mx-2 print:border-slate-400"></div>
            <div class="w-4 h-7 bg-gray-50 border-l border-y border-gray-300 rounded-l-full -mr-px print:bg-white print:border-slate-800"></div>
        </div>

        <!-- Main Body: Detail Penumpang + QR Code -->
        <div class="p-6 print:p-5">
            <div class="grid grid-cols-1 md:grid-cols-12 print:grid-cols-12 gap-5 items-stretch">
                <!-- Left: Structured Detail Grid -->
                <div class="md:col-span-7 print:col-span-7 grid grid-cols-2 gap-3 text-xs">
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 print:bg-white print:border-slate-300">
                        <span class="text-[10px] uppercase tracking-wider text-gray-500 font-bold block print:text-slate-600">Nama Penumpang</span>
                        <span class="font-bold text-gray-900 text-sm block mt-0.5 leading-snug">{{ $ticket->passenger?->name ?? 'Penumpang' }}</span>
                        <span class="text-gray-600 block text-[11px] mt-0.5">{{ $ticket->passenger?->phone ?? '-' }}</span>
                    </div>

                    <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-3 flex flex-col justify-between print:bg-white print:border-slate-300">
                        <span class="text-[10px] uppercase tracking-wider text-emerald-800 font-bold block print:text-slate-600">Nomor Kursi</span>
                        <div class="mt-1">
                            <span class="font-black text-xl text-emerald-700 tracking-wide print:text-slate-900">
                                {{ $seatNumber }}
                            </span>
                            <span class="text-[10px] text-gray-500 block print:text-slate-600">
                                {{ $ticket->booking?->trip_type === 'ROUND_TRIP' ? 'Pulang-Pergi' : 'Sekali Jalan' }}
                            </span>
                        </div>
                    </div>

                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 print:bg-white print:border-slate-300">
                        <span class="text-[10px] uppercase tracking-wider text-gray-500 font-bold block print:text-slate-600">Tanggal &amp; Jam</span>
                        <span class="font-bold text-gray-900 block mt-0.5">
                            {{ $depTime ? $depTime->format('d M Y') : '-' }}
                        </span>
                        <span class="font-black text-blue-700 text-sm block print:text-slate-900">
                            {{ $depTime ? $depTime->format('H:i') . ' WIB' : '-' }}
                        </span>
                    </div>

                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 print:bg-white print:border-slate-300">
                        <span class="text-[10px] uppercase tracking-wider text-gray-500 font-bold block print:text-slate-600">Armada &amp; Plat</span>
                        <span class="font-bold text-gray-900 block mt-0.5 leading-snug">{{ $vehicle?->name ?? 'Armada Travel' }}</span>
                        <span class="text-gray-700 font-mono font-semibold block text-[11px] mt-0.5">{{ $vehicle?->license_plate ?? '-' }}</span>
                    </div>

                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 print:bg-white print:border-slate-300">
                        <span class="text-[10px] uppercase tracking-wider text-gray-500 font-bold block print:text-slate-600">Pengemudi / Driver</span>
                        <span class="font-bold text-gray-900 block mt-0.5">{{ $driverUser?->name ?? 'TBA' }}</span>
                    </div>

                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 print:bg-white print:border-slate-300">
                        <span class="text-[10px] uppercase tracking-wider text-gray-500 font-bold block print:text-slate-600">Status Boarding</span>
                        @if($ticket->is_checked_in)
                            <span class="mt-1 inline-flex items-center font-bold text-emerald-700 bg-emerald-100 border border-emerald-300 px-2 py-0.5 rounded text-[11px] print:bg-white print:text-slate-900 print:border-slate-700">
                                <i class="fa-solid fa-check mr-1"></i> Checked-In
                            </span>
                            @if($ticket->checked_in_at)
                                <span class="block text-[10px] text-gray-500 mt-0.5">{{ $ticket->checked_in_at->format('d/m H:i') }}</span>
                            @endif
                        @else
                            <span class="mt-1 inline-flex items-center font-bold text-amber-700 bg-amber-100 border border-amber-300 px-2 py-0.5 rounded text-[11px] print:bg-white print:text-slate-900 print:border-slate-500">
                                Siap Boarding
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Right: QR Code Verification Panel -->
                <div class="md:col-span-5 print:col-span-5 bg-blue-50/50 rounded-2xl border border-blue-200 p-4 flex flex-col items-center justify-center text-center print:bg-white print:border-slate-400">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-900 mb-2 print:text-slate-800">
                        Scan QR Saat Boarding
                    </span>
                    <div class="bg-white p-2.5 rounded-xl shadow-sm border border-gray-200 print:shadow-none print:border-slate-400">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={{ urlencode($qrPayload) }}"
                             alt="QR Code {{ $ticket->ticket_code }}"
                             loading="eager"
                             class="w-36 h-36 object-contain mx-auto">
                    </div>
                    <span class="font-mono font-black text-xs text-blue-900 mt-2.5 tracking-wide print:text-slate-900">
                        {{ $ticket->ticket_code }}
                    </span>
                    <span class="text-[10px] text-gray-500 font-mono mt-1 break-all leading-tight print:text-slate-600">
                        Verifikasi: {{ substr($qrPayload, 0, 16) }}
                    </span>
                </div>
            </div>

            <!-- Footer / Panduan Penumpang -->
            <div class="mt-5 pt-4 border-t border-dashed border-gray-300 flex flex-col sm:flex-row print:flex-row justify-between items-start sm:items-end gap-3 text-[11px] text-gray-600 print:text-slate-700">
                <ul class="space-y-1 list-disc list-inside leading-snug">
                    <li>Harap tiba di titik kumpul minimal <strong>30 menit</strong> sebelum keberangkatan.</li>
                    <li>Tunjukkan E-Ticket ini (cetak/HP) beserta identitas penumpang saat check-in.</li>
                </ul>
                <div class="text-left sm:text-right print:text-right shrink-0 text-[10px] text-gray-500 print:text-slate-600">
                    <span class="block font-semibold">SIPP Travel Indonesia</span>
                    <span>Dicetak: {{ now()->format('d M Y, H:i') }} WIB</span>
                </div>
            </div>

            <!-- Bottom Screen Print Action (Tidak Ikut Tercetak) -->
            <div class="mt-6 pt-4 border-t border-gray-100 flex justify-between items-center print:hidden">
                <button type="button" onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition flex items-center space-x-1.5 shadow">
                    <i class="fa-solid fa-print"></i>
                    <span>Cetak Tiket</span>
                </button>
                @if($ticket->booking_id)
                    <a href="{{ route('customer.orders.show', $ticket->booking_id) }}" class="text-xs text-blue-600 font-bold hover:underline">
                        Kembali Ke Detail Pesanan
                    </a>
                @endif
            </div>
        </div>
    </article>
</div>
@endsection
