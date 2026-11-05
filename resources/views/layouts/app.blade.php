<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Platform Kuis Online' }} - SMKS GEMA BANGSA</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col font-sans">

    <!-- Top Navigation Bar -->
    <header class="bg-emerald-800 text-white shadow-md sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center space-x-3">
                    <a href="{{ url('/') }}" class="flex items-center space-x-3 group">
                        <div class="w-10 h-10 rounded-lg bg-white/10 flex items-center justify-center font-bold text-xl border border-white/20 text-white group-hover:bg-white/20 transition">
                            GB
                        </div>
                        <div>
                            <span class="font-bold text-lg tracking-tight block">SMKS GEMA BANGSA</span>
                            <span class="text-xs text-emerald-200 block -mt-1 font-medium">Platform Kuis & Evaluasi Pembelajaran</span>
                        </div>
                    </a>
                </div>

                <!-- Navigation Links for Auth Users -->
                @auth
                <nav class="hidden md:flex items-center space-x-1">
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium hover:bg-emerald-700 transition {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-900 text-white' : 'text-emerald-100' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="px-3 py-2 rounded-md text-sm font-medium hover:bg-emerald-700 transition {{ request()->routeIs('admin.users.*') ? 'bg-emerald-900 text-white' : 'text-emerald-100' }}">
                            Pengguna
                        </a>
                        <a href="{{ route('admin.classes.index') }}" class="px-3 py-2 rounded-md text-sm font-medium hover:bg-emerald-700 transition {{ request()->routeIs('admin.classes.*') ? 'bg-emerald-900 text-white' : 'text-emerald-100' }}">
                            Kelas & Siswa
                        </a>
                        <a href="{{ route('admin.subjects.index') }}" class="px-3 py-2 rounded-md text-sm font-medium hover:bg-emerald-700 transition {{ request()->routeIs('admin.subjects.*') ? 'bg-emerald-900 text-white' : 'text-emerald-100' }}">
                            Mata Pelajaran
                        </a>
                    @elseif(Auth::user()->isGuru())
                        <a href="{{ route('guru.dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium hover:bg-emerald-700 transition {{ request()->routeIs('guru.dashboard') ? 'bg-emerald-900 text-white' : 'text-emerald-100' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('guru.quizzes.index') }}" class="px-3 py-2 rounded-md text-sm font-medium hover:bg-emerald-700 transition {{ request()->routeIs('guru.quizzes.*') ? 'bg-emerald-900 text-white' : 'text-emerald-100' }}">
                            Kelola Kuis
                        </a>
                    @elseif(Auth::user()->isSiswa())
                        <a href="{{ route('siswa.dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium hover:bg-emerald-700 transition {{ request()->routeIs('siswa.dashboard') ? 'bg-emerald-900 text-white' : 'text-emerald-100' }}">
                            Dashboard Ujian
                        </a>
                    @endif
                </nav>

                <!-- User profile & Logout -->
                <div class="flex items-center space-x-3">
                    <div class="text-right hidden sm:block">
                        <div class="text-sm font-semibold leading-tight">{{ Auth::user()->name }}</div>
                        <span class="inline-block text-[11px] uppercase tracking-wider font-bold px-2 py-0.5 rounded bg-emerald-950/60 text-emerald-200">
                            {{ Auth::user()->role }}
                        </span>
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Keluar" class="p-2 text-emerald-200 hover:text-white hover:bg-emerald-700 rounded-lg transition" onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Flash Alert Messages -->
        @if (session('success'))
            <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start space-x-3 shadow-sm">
                <svg class="w-5 h-5 text-emerald-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start space-x-3 shadow-sm">
                <svg class="w-5 h-5 text-rose-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <div class="text-sm font-medium">{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
                <div class="flex items-center space-x-2 font-semibold text-sm mb-1 text-rose-900">
                    <svg class="w-5 h-5 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <span>Terjadi beberapa kesalahan:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 ml-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 mt-auto py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-500">
            &copy; 2026 SMKS GEMA BANGSA &bull; Platform Evaluasi & Kuis Online Terpadu
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

