@extends('layouts.app', ['title' => 'Pengaturan Akun'])

@section('content')
@php
    $initials = collect(explode(' ', $user->name))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
    $hasPasswordErrors = $errors->has('current_password') || $errors->has('password') || $errors->has('password_confirmation');
@endphp

<div class="mx-auto max-w-3xl space-y-6" x-data="accountSettings" data-open-password-modal="{{ $hasPasswordErrors ? 'true' : 'false' }}">
    <header>
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#17664e]">Profil saya</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#143e32] sm:text-[28px]">Pengaturan akun</h1>
        <p class="mt-1.5 text-xs text-slate-500">Kelola informasi profil, foto, dan keamanan akses akun Anda.</p>
    </header>

    @if(session('success'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-sm">
            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('account.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <!-- Foto Profil -->
        <section class="card !rounded-2xl border border-slate-100 p-5 sm:p-6 shadow-sm">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <div class="relative flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#e5f1e7] text-xl font-bold text-[#17664e] ring-4 ring-emerald-50">
                    <span id="avatarFallback">{{ $initials }}</span>
                    <img id="avatarPreview" src="{{ route('account.avatar') }}" alt="Foto profil" class="absolute inset-0 hidden h-full w-full object-cover" data-avatar-preview data-avatar-fallback="avatarFallback" data-remove-on-error>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-bold text-[#143e32]">Foto profil</h2>
                    <p class="mt-1 text-xs text-slate-500">Gunakan foto JPG, PNG, atau WEBP maksimal 2 MB.</p>
                    <div class="mt-3.5 flex items-center gap-3">
                        <label for="avatar" class="inline-flex cursor-pointer items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 active:scale-[0.98]">
                            Pilih foto
                            <input id="avatar" name="avatar" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        <span id="avatarFilename" class="hidden truncate text-xs text-slate-500"></span>
                    </div>
                    @error('avatar')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <!-- Informasi Akun -->
        <section class="card !rounded-2xl border border-slate-100 p-5 sm:p-6 shadow-sm">
            <h2 class="text-sm font-bold text-[#143e32]">Informasi Akun</h2>
            <p class="mt-0.5 text-xs text-slate-400">Data identitas utama yang terdaftar di sekolah.</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="form-label">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" class="form-input">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="username" class="form-label">Username</label>
                    <input id="username" type="text" value="{{ $user->username }}" readonly class="form-input cursor-not-allowed bg-slate-50 text-slate-500">
                    <p class="mt-1 text-[11px] text-slate-400">Username hanya dapat diubah oleh admin.</p>
                </div>
                <div>
                    <label for="email" class="form-label">Email sekolah</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" class="form-input">
                    @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                @if($user->isGuru())
                    <div class="sm:col-span-2">
                        <label for="kkm" class="form-label">KKM (standar ketuntasan)</label>
                        <input id="kkm" name="kkm" type="number" inputmode="numeric" min="1" max="100" step="1"
                               value="{{ old('kkm', $user->kkm ?? 75) }}" class="form-input">
                        <p class="mt-1 text-[11px] text-slate-400">Nilai minimum agar siswa dianggap tuntas. Berlaku untuk kuis yang Anda ampu.</p>
                        @error('kkm')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endif
                @if($user->isSiswa())
                    <div>
                        <label for="nis" class="form-label">NIS</label>
                        <input id="nis" name="nis" type="text" inputmode="numeric" pattern="[0-9]*" value="{{ old('nis', $user->nis) }}" maxlength="30"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" title="Masukkan angka saja" class="form-input">
                        @error('nis')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="nism" class="form-label">NISM</label>
                        <input id="nism" name="nism" type="text" inputmode="numeric" pattern="[0-9]*" value="{{ old('nism', $user->nism) }}" maxlength="30"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" title="Masukkan angka saja" class="form-input">
                        @error('nism')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endif
            </div>
        </section>

        <!-- Keamanan Akun (Sekarang Menggunakan Tombol Pop-up Modal) -->
        <section class="card !rounded-2xl border border-slate-100 p-5 sm:p-6 shadow-sm">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-sm font-bold text-[#143e32]">Keamanan Kata Sandi</h2>
                    <p class="mt-1 text-xs text-slate-500">Perbarui kata sandi secara berkala untuk menjaga keamanan akun Anda.</p>
                </div>
                <button type="button" @click="showPasswordModal" class="btn btn-secondary !rounded-xl !px-4 !py-2.5 !text-xs font-bold shrink-0">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    Ganti Kata Sandi
                </button>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end pt-2">
            <a href="{{ route('home') }}" class="btn btn-secondary !rounded-xl">Batal</a>
            <button type="submit" class="btn btn-primary !rounded-xl">Simpan pengaturan profil</button>
        </div>
    </form>

        @if($user->canUseTwoFactor())
            @php
                $twoFactorSetup = session('two_factor_setup');
                $recoveryCodes = session('two_factor_recovery_codes');
            @endphp
            <section class="card !rounded-2xl border border-slate-100 p-5 sm:p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-[#143e32]">Autentikasi dua faktor (2FA)</h2>
                        <p class="mt-1 max-w-xl text-xs leading-relaxed text-slate-500">
                            Lapisan keamanan tambahan untuk akun admin dan guru. Setelah aktif, Anda perlu memasukkan kode dari aplikasi authenticator setiap kali masuk.
                        </p>
                    </div>
                    @if($user->hasTwoFactorEnabled())
                        <span class="badge badge-green shrink-0">Aktif</span>
                    @else
                        <span class="badge badge-slate shrink-0">Belum aktif</span>
                    @endif
                </div>

                @error('two_factor_code')
                    <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ $message }}</p>
                @enderror

                @if($recoveryCodes)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="text-xs font-bold text-amber-800">Simpan kode pemulihan ini sekarang</p>
                        <p class="mt-1 text-[11px] text-amber-700">Setiap kode hanya dapat dipakai satu kali. Kode tidak akan ditampilkan lagi.</p>
                        <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-[11px] text-amber-900">
                            @foreach($recoveryCodes as $recoveryCode)
                                <span class="rounded-lg bg-white/70 px-2 py-1 text-center">{{ $recoveryCode }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($twoFactorSetup)
                    <div class="mt-4 space-y-4 rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                        <div>
                            <p class="text-xs font-bold text-emerald-900">1. Masukkan kunci ini ke aplikasi authenticator</p>
                            <p class="mt-1 text-[11px] text-emerald-700">Pilih "masukkan kunci secara manual", lalu tempel kode di bawah.</p>
                            <div class="two-factor-secret-field">
                                <div class="two-factor-secret-value select-all break-all font-mono text-sm font-bold tracking-wider text-[#17664e]">
                                    <span data-two-factor-secret>{{ $twoFactorSetup['secret'] }}</span>
                                </div>
                                <button type="button" id="copyTwoFactorSecret" class="two-factor-copy-btn" aria-label="Salin kunci rahasia authenticator" title="Salin kunci rahasia">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                    <span data-copy-label>Salin</span>
                                </button>
                                <span id="twoFactorCopyStatus" class="sr-only" aria-live="polite"></span>
                            </div>
                            <p class="mt-2 break-all text-[10px] text-slate-400">{{ $twoFactorSetup['uri'] }}</p>
                        </div>
                        <form action="{{ route('account.two-factor.confirm') }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="two_factor_code" class="form-label">2. Masukkan kode 6 digit yang muncul</label>
                                <input id="two_factor_code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required maxlength="6"
                                       class="form-input text-center text-lg font-bold tracking-[0.3em]">
                            </div>
                            <button type="submit" class="btn btn-primary !rounded-xl !px-4 !py-2.5 !text-xs">Aktifkan 2FA</button>
                        </form>
                    </div>
                @endif

                @if($user->hasTwoFactorEnabled())
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <form action="{{ route('account.two-factor.recovery-codes') }}" method="POST" class="rounded-xl border border-slate-200 p-4">
                            @csrf
                            <p class="text-xs font-bold text-slate-700">Buat ulang kode pemulihan</p>
                            <p class="mt-1 text-[11px] text-slate-400">Kode lama akan langsung tidak berlaku.</p>
                            <label for="recovery_password" class="form-label mt-3 !text-[10px]">Konfirmasi kata sandi</label>
                            <input id="recovery_password" name="password" type="password" required autocomplete="current-password" class="form-input !text-xs">
                            <button type="submit" class="btn btn-secondary mt-2 w-full !py-2 !text-[11px]">Buat kode baru</button>
                        </form>
                        <form action="{{ route('account.two-factor.disable') }}" method="POST" class="rounded-xl border border-rose-200 bg-rose-50/40 p-4">
                            @csrf
                            <p class="text-xs font-bold text-rose-700">Nonaktifkan 2FA</p>
                            <p class="mt-1 text-[11px] text-rose-600">Akun Anda akan kembali hanya dilindungi kata sandi.</p>
                            <label for="disable_password" class="form-label mt-3 !text-[10px]">Konfirmasi kata sandi</label>
                            <input id="disable_password" name="password" type="password" required autocomplete="current-password" class="form-input !text-xs">
                            <button type="submit" class="btn mt-2 w-full border border-rose-300 bg-white !py-2 !text-[11px] font-bold text-rose-700 hover:bg-rose-50">Nonaktifkan</button>
                        </form>
                    </div>
                @elseif(! $twoFactorSetup)
                    <form action="{{ route('account.two-factor.enable') }}" method="POST" class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1">
                            <label for="enable_password" class="form-label !text-[10px]">Konfirmasi kata sandi untuk memulai</label>
                            <input id="enable_password" name="password" type="password" required autocomplete="current-password" class="form-input !text-xs">
                        </div>
                        <button type="submit" class="btn btn-primary shrink-0 !rounded-xl !px-4 !py-2.5 !text-xs">Aktifkan 2FA</button>
                    </form>
                @endif
            </section>
        @endif

    <!-- Modal Pop-up Ganti Password -->
    <div x-show="openPasswordModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
        <!-- Backdrop -->
        <div x-show="openPasswordModal" x-transition.opacity class="fixed inset-0 bg-slate-950/50 backdrop-blur-sm" @click="hidePasswordModal"></div>

        <!-- Modal Box -->
        <div x-show="openPasswordModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95 translate-y-3"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-3"
             class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-900/10">

            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-[#17664e]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-800">Ganti Kata Sandi</h3>
                        <p class="text-[11px] text-slate-400">Masukkan kata sandi lama dan baru</p>
                    </div>
                </div>
                <button type="button" @click="hidePasswordModal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('account.password.update') }}" method="POST" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="form-label">Kata Sandi Saat Ini</label>
                    <div class="relative">
                        <input id="current_password" name="current_password" type="password" :type="currentPasswordType" required autocomplete="current-password" placeholder="••••••••" class="form-input pr-12">
                        <button type="button" @click="toggleCurrentPassword" :aria-label="currentPasswordLabel" :aria-pressed="showCurrentPassword" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-[#17664e]">
                            <svg x-show="hideCurrentPasswordIcon" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="showCurrentPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10.8 10.8 0 0 1 12 4.9c5.5 0 9.5 7.1 9.5 7.1a16 16 0 0 1-3.3 4.2M6.2 6.2C3.9 7.9 2.5 12 2.5 12s4 7.1 9.5 7.1a10 10 0 0 0 4.6-1.1"/></svg>
                        </button>
                    </div>
                    @error('current_password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="form-label">Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" :type="newPasswordType" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="form-input pr-12">
                        <button type="button" @click="toggleNewPassword" :aria-label="newPasswordLabel" :aria-pressed="showNewPassword" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-[#17664e]">
                            <svg x-show="hideNewPasswordIcon" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="showNewPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10.8 10.8 0 0 1 12 4.9c5.5 0 9.5 7.1 9.5 7.1a16 16 0 0 1-3.3 4.2M6.2 6.2C3.9 7.9 2.5 12 2.5 12s4 7.1 9.5 7.1a10 10 0 0 0 4.6-1.1"/></svg>
                        </button>
                    </div>
                    @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="password_confirmation" name="password_confirmation" type="password" :type="confirmationPasswordType" required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="form-input pr-12">
                        <button type="button" @click="toggleConfirmationPassword" :aria-label="confirmationPasswordLabel" :aria-pressed="showPasswordConfirmation" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-[#17664e]">
                            <svg x-show="hideConfirmationPasswordIcon" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="showPasswordConfirmation" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10.8 10.8 0 0 1 12 4.9c5.5 0 9.5 7.1 9.5 7.1a16 16 0 0 1-3.3 4.2M6.2 6.2C3.9 7.9 2.5 12 2.5 12s4 7.1 9.5 7.1a10 10 0 0 0 4.6-1.1"/></svg>
                        </button>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" @click="hidePasswordModal" class="btn btn-secondary !rounded-xl !px-4 !py-2.5 !text-xs">Batal</button>
                    <button type="submit" class="btn btn-primary !rounded-xl !px-4 !py-2.5 !text-xs">Perbarui kata sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script nonce="{{ Vite::cspNonce() }}">
    const avatarInput = document.getElementById('avatar');
    const avatarPreview = document.getElementById('avatarPreview');
    const avatarFallback = document.getElementById('avatarFallback');
    const avatarFilename = document.getElementById('avatarFilename');
    let previewUrl = null;

    avatarInput.addEventListener('change', () => {
        const file = avatarInput.files[0];
        if (!file) return;

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        avatarPreview.src = previewUrl;
        avatarPreview.classList.remove('hidden');
        avatarFallback.classList.add('hidden');
        avatarFilename.textContent = file.name;
        avatarFilename.classList.remove('hidden');
    });

    const copySecretButton = document.getElementById('copyTwoFactorSecret');
    if (copySecretButton) {
        const secretField = copySecretButton.closest('.two-factor-secret-field');
        const secretValue = secretField.querySelector('[data-two-factor-secret]');
        const copyLabel = copySecretButton.querySelector('[data-copy-label]');
        const copyStatus = document.getElementById('twoFactorCopyStatus');
        let copyResetTimer = null;

        const markSecretCopied = () => {
            clearTimeout(copyResetTimer);
            copySecretButton.classList.add('is-copied');
            copyLabel.textContent = 'Tersalin';
            copyStatus.textContent = 'Kunci rahasia berhasil disalin.';
            copyResetTimer = setTimeout(() => {
                copySecretButton.classList.remove('is-copied');
                copyLabel.textContent = 'Salin';
                copyStatus.textContent = '';
            }, 2000);
        };

        const fallbackCopySecret = (text) => {
            const helper = document.createElement('textarea');
            helper.value = text;
            helper.setAttribute('readonly', '');
            helper.className = 'sr-only';
            document.body.appendChild(helper);
            helper.select();
            let copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (error) {
                copied = false;
            }
            helper.remove();
            return copied;
        };

        copySecretButton.addEventListener('click', async () => {
            const text = (secretValue?.textContent || '').trim();
            if (!text) return;

            let copied = false;
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    copied = true;
                } catch (error) {
                    copied = false;
                }
            }
            if (!copied) copied = fallbackCopySecret(text);

            if (copied) {
                markSecretCopied();
            } else {
                copyLabel.textContent = 'Gagal';
                copyStatus.textContent = 'Gagal menyalin kunci. Silakan salin secara manual.';
                clearTimeout(copyResetTimer);
                copyResetTimer = setTimeout(() => {
                    copyLabel.textContent = 'Salin';
                    copyStatus.textContent = '';
                }, 2000);
            }
        });
    }
</script>
@endsection
