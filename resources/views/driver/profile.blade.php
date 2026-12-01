@extends('layouts.driver')

@section('title', 'Profil Driver - SIPP Driver')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <a href="{{ route('driver.dashboard') }}" class="inline-flex items-center text-xs font-bold text-gray-700 hover:text-gray-900 bg-white border border-gray-300 hover:bg-gray-50 px-3.5 py-2 rounded-xl transition shadow-xs">
            <i class="fa-solid fa-arrow-left mr-1.5"></i> Dashboard
        </a>
    </div>

    <div class="bg-gradient-to-br from-sipp-900 via-blue-900 to-indigo-900 text-white rounded-2xl p-6 text-center shadow-xl">
        <div class="w-16 h-16 bg-blue-500 text-white rounded-full flex items-center justify-center font-extrabold text-2xl mx-auto mb-3 shadow-lg border-2 border-blue-300/40">
            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
        </div>
        <h1 class="text-lg font-extrabold text-white">{{ Auth::user()->name }}</h1>
        <p class="text-xs text-blue-200 font-medium mt-0.5">Pengemudi Resmi SIPP</p>
    </div>

    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm space-y-3 text-xs">
        <div class="flex justify-between py-2.5 border-b border-gray-100">
            <span class="text-gray-500">Email:</span>
            <span class="font-semibold text-gray-900">{{ Auth::user()->email }}</span>
        </div>
        <div class="flex justify-between py-2.5 border-b border-gray-100">
            <span class="text-gray-500">Nomor Telepon:</span>
            <span class="font-semibold text-gray-900">{{ Auth::user()->phone }}</span>
        </div>
        <div class="flex justify-between py-2.5 border-b border-gray-100">
            <span class="text-gray-500">Nomor SIM:</span>
            <span class="font-bold text-blue-700 font-mono">{{ $driver->driver?->license_number ?? 'B1-998877' }}</span>
        </div>
        <div class="flex justify-between py-2">
            <span class="text-gray-500">Status Operasional:</span>
            <span class="font-bold text-emerald-600 uppercase">{{ $driver->driver?->status ?? 'ACTIVE' }}</span>
        </div>
    </div>

    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit" class="w-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold py-3 rounded-xl text-xs transition shadow-xs">
            <i class="fa-solid fa-right-from-bracket mr-1.5"></i> Keluar Akun Driver
        </button>
    </form>
</div>
@endsection
