<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Platform Kuis Online SMKS GEMA BANGSA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md">
        <!-- Logo & School Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-white font-black text-2xl shadow-xl mb-3">
                GB
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight">SMKS GEMA BANGSA</h1>
            <p class="text-emerald-200 text-sm mt-1">Platform Kuis & Evaluasi Pembelajaran Online</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-8 border border-white/20">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-slate-800">Masuk ke Akun</h2>
                <p class="text-xs text-slate-500 mt-1">Gunakan Username atau Email sekolah beserta password Anda.</p>
            </div>

            @if(session('success'))
                <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->has('login'))
                <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs">
                    {{ $errors->first('login') }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-4" id="loginForm">
                @csrf
                <div>
                    <label for="login" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                        Username / Email
                    </label>
                    <input type="text" name="login" id="login" required autofocus
                        value="{{ old('login') }}"
                        placeholder="Contoh: admin, guru1, atau siswa1"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                        Password
                    </label>
                    <input type="password" name="password" id="password" required
                        placeholder="••••••••"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition text-sm">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center space-x-2 cursor-pointer text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl shadow-md hover:shadow-lg transition duration-200 text-sm">
                    Masuk Sekarang
                </button>
            </form>

            <!-- Quick Demo Helper -->
            <div class="mt-8 pt-6 border-t border-slate-200">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2 text-center">
                    Akses Cepat Pengujian Akun (Demo)
                </p>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="fillLogin('admin', 'password')" class="px-2 py-1.5 text-xs bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 font-medium transition text-center">
                        Admin
                    </button>
                    <button type="button" onclick="fillLogin('guru1', 'password')" class="px-2 py-1.5 text-xs bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 font-medium transition text-center">
                        Guru (PWPB)
                    </button>
                    <button type="button" onclick="fillLogin('siswa1', 'password')" class="px-2 py-1.5 text-xs bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700 font-medium transition text-center">
                        Siswa (X RPL 1)
                    </button>
                </div>
            </div>
        </div>

        <p class="text-center text-xs text-emerald-200/80 mt-6">
            &copy; 2026 SMKS GEMA BANGSA &bull; Hak Cipta Dilindungi
        </p>
    </div>

    <script>
        function fillLogin(username, password) {
            document.getElementById('login').value = username;
            document.getElementById('password').value = password;
        }
    </script>
</body>
</html>

