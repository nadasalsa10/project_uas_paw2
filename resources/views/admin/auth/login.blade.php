<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal Login - SIPP</title>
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gradient-to-br from-sipp-900 via-blue-900 to-indigo-900 text-gray-800 min-h-screen flex items-center justify-center p-4 py-8">
    <div x-data="{ showPassword: false }" class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden">
        <!-- Logo & Header Banner (Konsisten Dengan Tema Beranda SIPP) -->
        <div class="bg-gradient-to-br from-sipp-900 via-blue-900 to-indigo-900 p-6 text-center text-white">
            <a href="{{ route('customer.home') }}" class="w-14 h-14 bg-blue-500 rounded-2xl mx-auto flex items-center justify-center text-2xl mb-3 shadow-lg">
                <i class="fa-solid fa-shield-halved text-white"></i>
            </a>
            <h1 class="text-2xl font-extrabold tracking-wider">SIPP ADMIN</h1>
            <p class="text-xs text-blue-200 mt-1 font-medium">Portal Operasional Central Administrator</p>
        </div>

        <div class="p-6 md:p-8">
            <h2 class="text-xl font-bold text-gray-900 text-center mb-1">Masuk Administrator</h2>
            <p class="text-xs text-gray-500 text-center mb-6">Gunakan kredensial admin untuk mengelola operasional.</p>

            @if($errors->any())
                <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3 rounded-lg flex items-center">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 mr-2 text-base"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('admin.login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Email Administrator</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-blue-600">
                            <i class="fa-solid fa-envelope text-xs"></i>
                        </span>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="admin@example.com" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-blue-600">
                            <i class="fa-solid fa-lock text-xs"></i>
                        </span>
                        <input :type="showPassword ? 'text' : 'password'" name="password" required placeholder="••••••••" class="w-full pl-10 pr-10 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                        <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-blue-600 transition">
                            <i :class="showPassword ? 'fa-eye-slash' : 'fa-eye'" class="fa-solid text-sm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl shadow-lg hover:shadow-blue-500/25 transition duration-200 text-sm flex items-center justify-center space-x-2 mt-4">
                    <span>Masuk Ke Portal Admin</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-gray-100 text-center text-xs text-gray-500 flex items-center justify-between">
                <a href="{{ route('customer.home') }}" class="text-gray-500 hover:text-blue-600 font-medium transition">
                    <i class="fa-solid fa-arrow-left mr-1 text-[10px]"></i> Beranda
                </a>
                <a href="{{ route('login') }}" class="text-blue-600 font-bold hover:underline">Login Penumpang / Driver</a>
            </div>
        </div>
    </div>
    @include('partials.animations')
</body>
</html>
