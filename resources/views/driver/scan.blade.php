@extends('layouts.driver')

@section('title', 'Scan QR Tiket - SIPP Driver')

@section('content')
<div class="space-y-4" x-data="{
    scanResult: null,
    errorMessage: '',
    loading: false,
    manualCode: '',
    validateCode(codeToValidate) {
        if (!codeToValidate) return;
        this.loading = true;
        this.errorMessage = '';
        this.scanResult = null;

        fetch('{{ route('driver.scan.validate') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ code: codeToValidate })
        })
        .then(res => res.json())
        .then(data => {
            this.loading = false;
            if (data.valid) {
                this.scanResult = data;
            } else {
                this.errorMessage = data.message || 'Tiket Tidak Valid!';
            }
        })
        .catch(() => {
            this.loading = false;
            this.errorMessage = 'Terjadi kesalahan koneksi server.';
        });
    },
    doCheckIn(ticketId) {
        fetch('/driver/checkin/' + ticketId, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('CHECK-IN BERHASIL!');
                this.scanResult = null;
                window.location.reload();
            } else {
                alert(data.message);
            }
        });
    }
}" x-init="
    const html5QrCode = new Html5Qrcode('qr-reader');
    html5QrCode.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: 250 },
        (decodedText) => {
            validateCode(decodedText);
        },
        () => {}
    ).catch(() => {
        console.log('Kamera tidak aktif atau tidak diizinkan, gunakan input manual.');
    });
">
    <!-- Top Back Navigation & Title -->
    <div class="flex items-center justify-between">
        <a href="{{ route('driver.dashboard') }}" class="inline-flex items-center text-xs font-bold text-gray-700 hover:text-gray-900 bg-white border border-gray-300 hover:bg-gray-50 px-3.5 py-2 rounded-xl transition shadow-xs">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Dashboard
        </a>
        <span class="text-xs font-bold text-blue-700 bg-blue-50 border border-blue-200 px-3 py-1 rounded-full">Scanner Tiket SIPP</span>
    </div>

    <div class="bg-gradient-to-r from-sipp-900 to-indigo-900 text-white rounded-2xl p-5 text-center shadow-lg">
        <h1 class="text-lg font-extrabold">Scanner QR Tiket Penumpang</h1>
        <p class="text-xs text-blue-200 mt-1">Arahkan kamera ke QR Code Tiket Customer atau ketik Kode Tiket</p>
    </div>

    <!-- Camera Reader Area -->
    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm p-3">
        <div class="bg-gray-900 rounded-xl overflow-hidden min-h-[260px]">
            <div id="qr-reader" class="w-full"></div>
        </div>
    </div>

    <!-- Manual Code Input -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
        <label class="block text-xs font-bold text-gray-700 mb-2">Atau Masukkan Kode Tiket / Hash Manual</label>
        <div class="flex space-x-2">
            <input type="text" x-model="manualCode" placeholder="Contoh: TKT-20260917-ABC12" class="flex-1 bg-gray-50 border border-gray-300 rounded-xl px-3.5 py-2.5 text-xs text-gray-900 uppercase font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
            <button type="button" @click="validateCode(manualCode)" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl transition shadow">
                Validasi
            </button>
        </div>
    </div>

    <!-- Loading Indicator -->
    <div x-show="loading" class="text-center py-4 text-xs text-blue-600 font-bold" style="display: none;">
        <i class="fa-solid fa-spinner fa-spin mr-2"></i> Memvalidasi Ke Backend...
    </div>

    <!-- Error Result Alert -->
    <div x-show="errorMessage" class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-2xl text-xs flex items-center" style="display: none;">
        <i class="fa-solid fa-circle-xmark text-rose-500 text-xl mr-3"></i>
        <span x-text="errorMessage"></span>
    </div>

    <!-- Valid Ticket Result -->
    <template x-if="scanResult">
        <div class="bg-white border-2 border-blue-600 rounded-2xl p-5 shadow-lg space-y-3">
            <div class="flex justify-between items-center border-b border-gray-100 pb-2.5">
                <span class="text-xs font-extrabold text-blue-700 uppercase tracking-wider"><i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i> TIKET VALID</span>
                <span class="text-xs font-mono font-bold text-gray-500" x-text="scanResult.ticket.ticket_code"></span>
            </div>

            <div class="space-y-1 text-xs">
                <p class="text-gray-500">Nama Penumpang: <strong class="text-gray-900 text-sm" x-text="scanResult.ticket.passenger_name"></strong></p>
                <p class="text-gray-500">Nomor Kursi: <strong class="text-blue-700 text-base" x-text="scanResult.ticket.seat_number"></strong></p>
                <p class="text-gray-500">Rute: <strong class="text-gray-900" x-text="scanResult.ticket.route"></strong></p>
            </div>

            <template x-if="scanResult.already_checked_in">
                <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs p-3 rounded-xl font-medium">
                    Penumpang ini sudah melakukan Check-In sebelumnya.
                </div>
            </template>

            <template x-if="!scanResult.already_checked_in">
                <button type="button" @click="doCheckIn(scanResult.ticket.id)" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold py-3 rounded-xl text-sm shadow-lg transition">
                    Verifikasi &amp; Check-In Penumpang
                </button>
            </template>
        </div>
    </template>
</div>
@endsection
