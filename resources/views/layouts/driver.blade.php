<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIPP Driver Portal')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sipp: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <!-- FontAwesome & Alpine.js -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- HTML5 QRCode Scanner Library -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    @stack('styles')
</head>
<body class="bg-gray-50 text-gray-800 flex flex-col min-h-screen pb-24">
    <!-- Top Header Biru-Putih SIPP -->
    <header class="bg-sipp-900 text-white shadow-md sticky top-0 z-40 px-4 py-3">
        <div class="max-w-md md:max-w-2xl lg:max-w-4xl mx-auto flex justify-between items-center">
            <a href="{{ route('driver.dashboard') }}" class="flex items-center space-x-2.5">
                <div class="bg-blue-500 text-white p-2 rounded-lg text-base font-bold leading-none shadow-sm">
                    <i class="fa-solid fa-id-card-clip"></i>
                </div>
                <div>
                    <span class="font-extrabold text-lg text-white tracking-wider">SIPP Driver</span>
                    <span class="text-[10px] block text-blue-200 font-medium leading-tight uppercase tracking-wider">Aplikasi Pengemudi</span>
                </div>
            </a>
            <div class="flex items-center space-x-2">
                <span class="text-xs bg-blue-800/90 text-blue-100 border border-blue-400/30 px-3 py-1 rounded-full font-semibold flex items-center">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 mr-1.5 animate-pulse inline-block"></span>
                    {{ Auth::user()->name }}
                </span>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="text-blue-200 hover:text-white hover:bg-blue-800 p-2 rounded-lg text-sm transition" title="Keluar">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Global Alerts -->
    @if(session('success'))
        <div class="max-w-md md:max-w-2xl lg:max-w-4xl mx-auto w-full px-4 mt-4">
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs flex items-center shadow-sm">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-2.5 text-base"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="max-w-md md:max-w-2xl lg:max-w-4xl mx-auto w-full px-4 mt-4">
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs flex items-center shadow-sm">
                <i class="fa-solid fa-triangle-exclamation text-rose-500 mr-2.5 text-base"></i>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-grow max-w-md md:max-w-2xl lg:max-w-4xl mx-auto w-full px-4 pt-5">
        @yield('content')
    </main>

    <!-- Driver Bottom Navigation Bar -->
    <div class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 py-2 px-4 z-40 shadow-lg">
        <div class="max-w-md md:max-w-2xl lg:max-w-4xl mx-auto flex justify-around items-center">
            <a href="{{ route('driver.dashboard') }}" class="flex flex-col items-center {{ request()->routeIs('driver.dashboard') ? 'text-blue-600 font-bold' : 'text-gray-500 hover:text-blue-600' }} transition">
                <i class="fa-solid fa-gauge text-lg"></i>
                <span class="text-[10px] mt-1">Dashboard</span>
            </a>
            <a href="{{ route('driver.schedules') }}" class="flex flex-col items-center {{ request()->routeIs('driver.schedules*') ? 'text-blue-600 font-bold' : 'text-gray-500 hover:text-blue-600' }} transition">
                <i class="fa-solid fa-calendar-days text-lg"></i>
                <span class="text-[10px] mt-1">Jadwal</span>
            </a>
            <a href="{{ route('driver.scan') }}" class="flex flex-col items-center relative -top-3">
                <div class="w-12 h-12 bg-blue-600 hover:bg-blue-700 rounded-full flex items-center justify-center text-white shadow-lg border-4 border-gray-50 hover:scale-105 transition">
                    <i class="fa-solid fa-qrcode text-xl"></i>
                </div>
                <span class="text-[10px] mt-0.5 font-bold text-blue-600">Scan QR</span>
            </a>
            <a href="{{ route('driver.reports') }}" class="flex flex-col items-center {{ request()->routeIs('driver.reports') ? 'text-blue-600 font-bold' : 'text-gray-500 hover:text-blue-600' }} transition">
                <i class="fa-solid fa-file-invoice text-lg"></i>
                <span class="text-[10px] mt-1">Laporan</span>
            </a>
            <a href="{{ route('driver.profile') }}" class="flex flex-col items-center {{ request()->routeIs('driver.profile') ? 'text-blue-600 font-bold' : 'text-gray-500 hover:text-blue-600' }} transition">
                <i class="fa-solid fa-user-gear text-lg"></i>
                <span class="text-[10px] mt-1">Profil</span>
            </a>
        </div>
    </div>

    @include('partials.animations')
    @stack('scripts')
</body>
</html>
