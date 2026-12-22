<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0c4736">
    <meta name="description" content="Masuk ke GemaQuiz, platform kuis sekolah SMKS GEMA BANGSA.">
    <title>Masuk - GemaQuiz SMKS GEMA BANGSA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style nonce="{{ Vite::cspNonce() }}">
        [x-cloak] { display: none !important; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .001ms !important; transition-duration: .001ms !important; }
        }

        /* Area klik banner: separuh kiri untuk slide sebelumnya, separuh kanan untuk berikutnya. */
        .banner-nav {
            position: absolute;
            top: 0;
            bottom: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            width: 50%;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
        }
        .banner-nav:focus { outline: none; }
        .banner-nav--prev { left: 0; justify-content: flex-start; }
        .banner-nav--next { right: 0; justify-content: flex-end; }
        .banner-nav__icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            margin: 0 .25rem;
            border-radius: 9999px;
            color: #fff;
            background: rgba(0, 0, 0, .25);
            -webkit-backdrop-filter: blur(4px);
            backdrop-filter: blur(4px);
            opacity: 0;
            transition: opacity .2s ease;
        }
        .banner-nav:hover .banner-nav__icon,
        .banner-nav:focus-visible .banner-nav__icon { opacity: 1; }
        @media (hover: none) {
            .banner-nav__icon { opacity: .5; }
        }

        /* Gambar banner bisa diklik untuk diperbesar. */
        .banner-image-button {
            position: relative;
            z-index: 25;
            display: block;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: zoom-in;
        }
        .banner-image-button img { transition: transform .25s ease; }
        .banner-image-button:hover img { transform: scale(1.01); }

        /* Pratinjau gambar banner (lightbox). */
        .banner-lightbox {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            max-width: none;
            max-height: none;
            margin: 0;
            padding: 1.5rem;
            border: 0;
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .banner-lightbox:not([open]) { display: none; }
        .banner-lightbox::backdrop {
            background: rgba(6, 24, 18, .85);
            -webkit-backdrop-filter: blur(2px);
            backdrop-filter: blur(2px);
        }
        .banner-lightbox__image {
            display: block;
            width: auto;
            height: auto;
            max-width: 92vw;
            max-height: 86vh;
            border-radius: 1rem;
            box-shadow: 0 30px 80px rgba(0, 0, 0, .45);
        }
        .banner-lightbox__close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.5rem;
            height: 2.5rem;
            border: 0;
            border-radius: 9999px;
            background: rgba(12, 30, 24, .65);
            color: #fff;
            cursor: pointer;
            transition: background .2s ease;
        }
        .banner-lightbox__close:hover { background: rgba(12, 30, 24, .9); }
        .banner-lightbox__close:focus-visible {
            outline: 2px solid #fff;
            outline-offset: 2px;
        }
        .banner-lightbox:focus { outline: none; }
    </style>
</head>
<body class="min-h-screen bg-[#f8faf9] font-jakarta text-slate-800 antialiased selection:bg-[#17664e] selection:text-white">
    <div class="grid min-h-screen w-full grid-cols-1 lg:grid-cols-[1.1fr_1fr] xl:grid-cols-[1.15fr_1fr]">

        <!-- Left Banner: Menempel penuh di sisi kiri, atas, dan bawah (Edge-to-Edge) -->
        @php
            $bannerList = isset($banners) && $banners->isNotEmpty() ? $banners : collect([
                (object)[
                    'title' => 'Langkah kecil.',
                    'subtitle' => 'Prestasi besar.',
                    'description' => 'Ruang belajar, berlatih, dan bertumbuh. Satu platform untuk seluruh warga sekolah.',
                    'tag' => 'Belajar Tanpa Batas',
                    'image_path' => null
                ],
                (object)[
                    'title' => 'Ujian Digital.',
                    'subtitle' => 'Jujur & Terpercaya.',
                    'description' => 'Didukung sistem anti-kecurangan modern dan pengacakan soal cerdas.',
                    'tag' => 'SMK Pusat Keunggulan',
                    'image_path' => null
                ]
            ]);
        @endphp

        <aside x-data="loginBanner" data-total="{{ $bannerList->count() }}"
            class="relative hidden min-h-screen flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0c4736] via-[#125843] to-[#1c6e51] p-10 text-white lg:flex lg:p-12 xl:p-16">

            <!-- Background subtle glow & overlays -->
            <div class="pointer-events-none absolute -right-24 top-10 h-[500px] w-[500px] rounded-full bg-emerald-400/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -left-20 bottom-0 h-[450px] w-[450px] rounded-full bg-lime-300/10 blur-3xl"></div>

            <!-- Logo & School Brand -->
            <a href="{{ route('home') }}" class="relative z-10 flex items-center gap-3.5 transition hover:opacity-95">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/10 p-2 shadow-inner ring-1 ring-white/20 backdrop-blur-md">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo SMKS Gema Bangsa" class="h-full w-full object-contain">
                </span>
                <div>
                    <span class="block text-xl font-extrabold tracking-tight text-white">GemaQuiz</span>
                    <span class="block text-[11px] font-semibold tracking-wider text-emerald-100/75">SMKS GEMA BANGSA</span>
                </div>
            </a>

            <!-- Hero Content Slides (Auto-slide terus menerus) -->
            <div class="relative z-10 my-auto py-12">
                @foreach($bannerList as $index => $b)
                    <div x-show="isCurrentSlide" data-slide-index="{{ $loop->index }}"
                         @unless($loop->first) x-cloak @endunless
                         x-transition:enter="transition ease-out duration-700 delay-100"
                         x-transition:enter-start="opacity-0 translate-y-4"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-400 absolute inset-0"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-4"
                         class="w-full">
                        <div class="max-w-2xl">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-lime-200 ring-1 ring-white/15 backdrop-blur-md">
                                <span class="h-2 w-2 rounded-full bg-lime-400 animate-pulse"></span> {{ $b->tag ?? 'Belajar Tanpa Batas' }}
                            </span>
                            <h1 class="mt-8 text-4xl font-black leading-[1.15] tracking-tight text-white xl:text-5xl">
                                {{ $b->title }}<br>
                                @if($b->subtitle)
                                    <span class="text-emerald-200">{{ $b->subtitle }}</span>
                                @endif
                            </h1>
                            <p class="mt-6 max-w-md text-base leading-relaxed text-emerald-50/85">
                                {{ $b->description ?? 'Ruang belajar, berlatih, dan bertumbuh. Satu platform untuk seluruh warga sekolah.' }}
                            </p>
                        </div>

                        @if($b->image_path)
                            @php
                                $frames = [
                                    '16:9' => 'aspect-video w-[640px] max-w-full',
                                    '4:3'  => 'aspect-[4/3] w-[600px] max-w-full',
                                    '1:1'  => 'aspect-square w-[480px] max-w-full',
                                    '4:5'  => 'aspect-[4/5] h-[500px] max-h-[60vh] max-w-full',
                                    '3:4'  => 'aspect-[3/4] h-[520px] max-h-[60vh] max-w-full',
                                    '9:16' => 'aspect-[9/16] h-[520px] max-h-[60vh] max-w-full',
                                ];
                                $frameClass = $frames[$b->image_ratio ?? '16:9'] ?? $frames['16:9'];
                            @endphp
                            <div class="mt-8 flex w-full justify-center">
                                <button type="button" class="banner-image-button"
                                    @click="openPreview($event)"
                                    aria-label="Perbesar gambar banner {{ $b->title }}">
                                    <img src="{{ asset('storage/' . $b->image_path) }}"
                                         alt="{{ $b->title }}"
                                         class="{{ $frameClass }} rounded-2xl object-cover shadow-lg ring-1 ring-white/15">
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach

                @if($bannerList->count() > 1)
                    <!-- Area klik: sisi kiri untuk banner sebelumnya, sisi kanan untuk banner berikutnya -->
                    <button type="button" @click="previous" class="banner-nav banner-nav--prev" aria-label="Banner sebelumnya">
                        <span class="banner-nav__icon">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </span>
                    </button>
                    <button type="button" @click="next" class="banner-nav banner-nav--next" aria-label="Banner berikutnya">
                        <span class="banner-nav__icon">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    </button>
                @endif
            </div>

            <!-- Footer Banner with Auto-slide Indicator Dots -->
            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-6">
                <p class="text-xs text-emerald-100/80">Didesain untuk semangat belajar yang lebih baik.</p>

                @if($bannerList->count() > 1)
                    <div class="flex items-center gap-2">
                        @foreach($bannerList as $index => $b)
                            <button type="button" @click="selectSlide" data-slide-index="{{ $loop->index }}"
                                class="h-2.5 rounded-full transition-all duration-500 {{ $loop->first ? 'w-8 bg-lime-300' : 'w-2.5 bg-white/30 hover:bg-white/60' }}"
                                :class="slideDotClass"
                                aria-label="Slide {{ $loop->iteration }}"></button>
                        @endforeach
                    </div>
                @else
                    <span class="text-xs font-semibold text-emerald-200/70">SMK Pusat Keunggulan</span>
                @endif
            </div>

            {{-- Pratinjau gambar banner berukuran besar --}}
            <dialog x-ref="preview" class="banner-lightbox" aria-label="Pratinjau gambar banner"
                @close="onPreviewClosed" @click="onPreviewBackdrop">
                <img :src="previewSrc" :alt="previewAlt" class="banner-lightbox__image">
                <button type="button" class="banner-lightbox__close" @click="closePreview" aria-label="Tutup pratinjau">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </dialog>
        </aside>

        <!-- Right Form Section: Besar, Nyaman, Proporsional -->
        <main class="flex min-h-screen flex-col justify-between px-6 py-8 sm:px-12 lg:px-12 xl:px-16">
            <!-- Mobile Logo Header -->
            <div class="flex items-center justify-center gap-3 pt-2 lg:hidden">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white p-2 shadow-sm ring-1 ring-slate-200/60">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-full w-full object-contain">
                </span>
                <div>
                    <span class="block text-xl font-extrabold text-[#0e5c45]">GemaQuiz</span>
                    <span class="block text-xs font-medium text-slate-500">SMKS GEMA BANGSA</span>
                </div>
            </div>

            <!-- Form Card Center Area -->
            <div class="my-auto mx-auto w-full max-w-[460px] py-10">
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.16em] text-[#17664e]">Selamat datang kembali</span>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-[36px]">Masuk ke GemaQuiz</h2>
                    <p class="mt-2.5 text-sm leading-relaxed text-slate-500">Gunakan akun sekolah Anda untuk melanjutkan proses pembelajaran.</p>
                </div>

                @if(session('success'))
                    <div class="mt-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50/90 p-4 text-xs font-medium text-emerald-900 shadow-sm" role="status">
                        <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if($errors->has('login'))
                    <div class="mt-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50/90 p-4 text-xs font-medium text-rose-900 shadow-sm" role="alert">
                        <svg class="h-5 w-5 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>{{ $errors->first('login') }}</span>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="mt-8 space-y-5" id="loginForm">
                    @csrf
                    <div>
                        <label for="login" class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-700">Username</label>
                        <input type="text" name="login" id="login" required autofocus value="{{ old('login') }}"
                            autocomplete="username" placeholder="Masukkan username"
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3.5 text-base text-slate-800 placeholder-slate-400 shadow-sm transition hover:border-slate-300 focus:border-[#17664e] focus:outline-none focus:ring-4 focus:ring-emerald-700/10">
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label for="password" class="block text-xs font-bold uppercase tracking-wide text-slate-700">Kata Sandi</label>
                        </div>
                        <div class="relative">
                            <input type="password" name="password" id="password" required autocomplete="current-password"
                                placeholder="Masukkan kata sandi akun Anda"
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3.5 pr-12 text-base text-slate-800 placeholder-slate-400 shadow-sm transition hover:border-slate-300 focus:border-[#17664e] focus:outline-none focus:ring-4 focus:ring-emerald-700/10">
                            <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-400 hover:text-slate-700 transition" aria-label="Tampilkan kata sandi">
                                <svg id="iconEye" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg id="iconEyeOff" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="flex cursor-pointer items-center gap-2.5 text-xs font-medium text-slate-600 selection:bg-none">
                            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-[#17664e] focus:ring-[#17664e]">
                            Ingat saya di perangkat ini
                        </label>
                    </div>

                    <div class="pt-2">
                        <button type="submit" id="submitBtn" class="flex w-full items-center justify-center gap-2.5 rounded-xl bg-[#17664e] px-5 py-4 text-base font-bold text-white shadow-lg shadow-emerald-900/15 transition hover:bg-[#104a39] active:scale-[0.99] disabled:cursor-wait disabled:opacity-75">
                            <span id="submitLabel">Masuk ke akun</span>
                            <svg id="submitArrow" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            <svg id="submitSpinner" class="hidden h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"/></svg>
                        </button>
                    </div>
                </form>

                <p class="mt-8 text-center text-xs text-slate-500">
                    Kesulitan masuk? <a href="{{ $supportContactUrl }}" target="_blank" rel="noopener noreferrer" class="font-bold text-[#17664e] hover:underline">Hubungi admin sekolah</a>.
                </p>
            </div>

            <!-- Footer Copyright -->
            <p class="pb-2 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} SMKS Gema Bangsa • Platform kuis sekolah
            </p>
        </main>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const submitLabel = document.getElementById('submitLabel');

        togglePassword.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            document.getElementById('iconEye').classList.toggle('hidden', showPassword);
            document.getElementById('iconEyeOff').classList.toggle('hidden', !showPassword);
            passwordInput.focus();
        });

        loginForm.addEventListener('submit', () => {
            submitBtn.disabled = true;
            document.getElementById('submitSpinner').classList.remove('hidden');
            document.getElementById('submitArrow').classList.add('hidden');
            submitLabel.textContent = 'Memeriksa akun...';
        });

        window.addEventListener('pageshow', () => {
            submitBtn.disabled = false;
            document.getElementById('submitSpinner').classList.add('hidden');
            document.getElementById('submitArrow').classList.remove('hidden');
            submitLabel.textContent = 'Masuk ke akun';
        });
    </script>

    {{-- Slider banner: berganti otomatis tiap 6 detik, bisa diklik kiri/kanan. --}}
    <script nonce="{{ Vite::cspNonce() }}">
        document.addEventListener('alpine:init', () => {
            Alpine.data('loginBanner', () => ({
                active: 0,
                total: 1,
                timer: null,
                intervalMs: 6000,
                init() {
                    this.total = Number(this.$el.dataset.total) || 1;
                    this.start();
                },
                start() {
                    this.stop();
                    if (this.total > 1) {
                        this.timer = window.setInterval(() => this.advance(1), this.intervalMs);
                    }
                },
                stop() {
                    if (this.timer !== null) {
                        window.clearInterval(this.timer);
                        this.timer = null;
                    }
                },
                destroy() {
                    this.stop();
                },
                advance(step) {
                    this.active = ((this.active + step) % this.total + this.total) % this.total;
                },
                next() {
                    this.advance(1);
                    this.start();
                },
                previous() {
                    this.advance(-1);
                    this.start();
                },
                selectSlide(event) {
                    this.active = Number(event.currentTarget.dataset.slideIndex);
                    this.start();
                },
                previewSrc: '',
                previewAlt: '',
                openPreview(event) {
                    const img = event.currentTarget.querySelector('img');
                    if (!img) return;

                    this.previewSrc = img.currentSrc || img.src;
                    this.previewAlt = img.alt || 'Gambar banner';
                    this.stop();

                    const dialog = this.$refs.preview;
                    if (!dialog) return;

                    if (typeof dialog.showModal === 'function') {
                        dialog.showModal();
                    } else {
                        dialog.setAttribute('open', '');
                    }
                },
                closePreview() {
                    const dialog = this.$refs.preview;
                    if (!dialog) return;

                    if (typeof dialog.close === 'function') {
                        dialog.close();
                    } else {
                        dialog.removeAttribute('open');
                        this.start();
                    }
                },
                onPreviewClosed() {
                    this.start();
                },
                onPreviewBackdrop(event) {
                    if (event.target === this.$refs.preview) {
                        this.closePreview();
                    }
                },
                get isCurrentSlide() {
                    return this.active === Number(this.$el.dataset.slideIndex);
                },
                get slideDotClass() {
                    return this.isCurrentSlide ? 'w-8 bg-lime-300' : 'w-2.5 bg-white/30 hover:bg-white/60';
                },
            }));
        });
    </script>
</body>
</html>
