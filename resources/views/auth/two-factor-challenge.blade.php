<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0c4736">
    <title>Verifikasi Dua Faktor - GemaQuiz</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style nonce="{{ Vite::cspNonce() }}">
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="flex min-h-screen items-center justify-center bg-[#f8faf9] px-4 py-10 font-jakarta text-slate-800 antialiased">
    <main class="w-full max-w-md">
        <div class="mb-6 flex items-center justify-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#edf4eb] p-2 ring-1 ring-[#dce9dd]">
                <img src="{{ asset('images/logo.png') }}" alt="Logo SMKS Gema Bangsa" class="h-full w-full object-contain">
            </span>
            <div>
                <span class="block text-lg font-extrabold tracking-tight text-[#143e32]">GemaQuiz</span>
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">SMKS Gema Bangsa</span>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8">
            <div class="mb-5">
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#17664e]">Keamanan akun</p>
                <h1 class="mt-1 text-xl font-extrabold tracking-tight text-[#143e32]">Verifikasi dua faktor</h1>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
                    Buka aplikasi authenticator Anda dan masukkan kode 6 digit. Anda juga dapat memakai salah satu kode pemulihan.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('two-factor.verify') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="code" class="form-label">Kode verifikasi</label>
                    <input id="code" name="code" type="text" inputmode="text" autocomplete="one-time-code" autofocus required
                           placeholder="123456 atau kode pemulihan"
                           class="form-input text-center text-lg font-bold tracking-[0.3em]">
                </div>
                <button type="submit" class="btn btn-primary w-full !rounded-xl !py-3 !text-sm">Verifikasi dan masuk</button>
            </form>

            <div class="mt-5 border-t border-slate-100 pt-4">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-center text-[11px] font-semibold text-slate-400 hover:text-slate-600">
                        Batalkan dan kembali ke halaman masuk
                    </button>
                </form>
            </div>
        </div>

        <p class="mt-5 text-center text-[10px] text-slate-400">
            Kehilangan akses ke aplikasi authenticator? Hubungi administrator sekolah untuk memulihkan akun.
        </p>
    </main>
</body>
</html>
