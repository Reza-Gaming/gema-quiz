<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f8f6">
    <title>{{ $title ?? 'GemaQuiz' }} - SMKS GEMA BANGSA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ui-assets')
    @stack('styles')
</head>
@php
    $authUser = Auth::user();
    $roleLabel = match ($authUser?->role) {
        'admin' => 'Admin',
        'guru' => 'Guru',
        'siswa' => 'Siswa',
        default => 'Pengguna',
    };
    $roomLabel = match ($authUser?->role) {
        'admin' => 'Ruang admin',
        'guru' => 'Ruang guru',
        'siswa' => 'Ruang siswa',
        default => 'GemaQuiz',
    };
    $initials = collect(explode(' ', (string) $authUser?->name))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<body class="min-h-screen bg-[#f5f8f6] font-sans text-slate-800 antialiased" x-data="appLayout">
    <div x-show="mobileNav" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden" @click="closeMobileNav"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-[260px] -translate-x-full flex-col overflow-y-auto border-r border-slate-100 bg-white px-5 py-6 transition-transform duration-200 lg:translate-x-0"
        :class="mobileNavClasses"
        @click="closeMobileNavAfterLink">
        <a href="{{ url('/') }}" class="flex items-center gap-3 px-1">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-8 w-8 object-contain">
            </span>
            <span>
                <span class="block text-lg font-extrabold tracking-tight text-[#0e5c45]">GemaQuiz</span>
                <span class="block text-[9px] font-medium tracking-wide text-slate-500">SMKS GEMA BANGSA</span>
            </span>
        </a>

        <a href="{{ route('account.edit') }}" class="mt-7 flex items-center gap-3 border-y border-slate-100 py-5 transition hover:opacity-80">
            <span class="relative flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#e5f1e7] text-sm font-bold text-[#17664e]">
                {{ $initials }}
                <img src="{{ route('account.avatar') }}" alt="" class="absolute inset-0 h-full w-full object-cover" data-remove-on-error>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-xs font-bold text-slate-800">{{ $authUser?->name }}</span>
                <span class="mt-1 block truncate text-[10px] text-slate-500">{{ $roleLabel }} • SMKS Gema Bangsa</span>
            </span>
            <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.6 2.77-.08-.02a1.7 1.7 0 0 0-1.72.56l-.06.07h-3.2l-.04-.08a1.7 1.7 0 0 0-1.5-.94h-.1l-.08.02-1.6-2.77.06-.06A1.7 1.7 0 0 0 9.8 15l-.09-.04v-3.2l.08-.04a1.7 1.7 0 0 0 .94-1.5v-.1l-.02-.08 2.77-1.6.06.06a1.7 1.7 0 0 0 1.88.34l.04-.09h3.2l.04.08a1.7 1.7 0 0 0 1.5.94h.1l.08-.02 1.6 2.77-.06.06A1.7 1.7 0 0 0 21.6 15l-.09.04z" transform="translate(-2 -2)"/></svg>
        </a>

        <div class="mt-5 rounded-lg bg-[#edf4eb] px-3 py-2 text-[11px] font-semibold text-[#17664e]">{{ $roomLabel }}</div>
        <p class="mb-2 mt-6 px-2 text-[9px] font-bold uppercase tracking-[0.12em] text-slate-400">Menu utama</p>

        <nav class="space-y-1" aria-label="Menu utama">
            @if($authUser?->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Pengguna
                </a>
                <a href="{{ route('admin.classes.index') }}" class="sidebar-link {{ request()->routeIs('admin.classes.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 21h18M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16M9 7h2m2 0h2M9 11h2m2 0h2M9 15h2m2 0h2"/></svg>
                    Kelas & jurusan
                </a>
                <a href="{{ route('admin.subjects.index') }}" class="sidebar-link {{ request()->routeIs('admin.subjects.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                    Mata pelajaran
                </a>
                <a href="{{ route('admin.academic-years.index') }}" class="sidebar-link {{ request()->routeIs('admin.academic-years.*', 'admin.semesters.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    Tahun & semester
                </a>
                <a href="{{ route('admin.enrollments.index') }}" class="sidebar-link {{ request()->routeIs('admin.enrollments.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2m4-13v6m3-3h-6"/></svg>
                    Penempatan siswa
                </a>
                <a href="{{ route('admin.promotions.index') }}" class="sidebar-link {{ request()->routeIs('admin.promotions.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/><path d="M4 20h16"/></svg>
                    Kenaikan kelas
                </a>
                <a href="{{ route('admin.class-subjects.index') }}" class="sidebar-link {{ request()->routeIs('admin.class-subjects.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M9 7h7M9 11h5"/></svg>
                    Mapel per kelas
                </a>
                <a href="{{ route('admin.banners.index') }}" class="sidebar-link {{ request()->routeIs('admin.banners.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                    Banner login
                </a>
                <a href="{{ route('admin.settings.contact.edit') }}" class="sidebar-link {{ request()->routeIs('admin.settings.contact.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/></svg>
                    Kontak bantuan
                </a>
                <a href="{{ route('admin.activity.index') }}" class="sidebar-link {{ request()->routeIs('admin.activity.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
                    Audit aktivitas
                </a>
                <a href="{{ route('admin.backups.index') }}" class="sidebar-link {{ request()->routeIs('admin.backups.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></svg>
                    Backup database
                </a>
            @elseif($authUser?->isGuru())
                <a href="{{ route('guru.dashboard') }}" class="sidebar-link {{ request()->routeIs('guru.dashboard') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('guru.quizzes.index') }}" class="sidebar-link {{ request()->routeIs('guru.quizzes.*', 'guru.questions.*', 'guru.attempts.*') && !request()->routeIs('guru.quizzes.recap') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>
                    Kuis saya
                </a>
                <a href="{{ route('guru.bank.index') }}" class="sidebar-link {{ request()->routeIs('guru.bank.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M9 7h7M9 11h5"/></svg>
                    Bank soal
                </a>
                <a href="{{ route('guru.statistics.index') }}" class="sidebar-link {{ request()->routeIs('guru.statistics.*', 'guru.quizzes.recap') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 19V5m0 14h17"/><path d="m7 15 4-4 3 2 5-6"/></svg>
                    Statistik nilai
                </a>
            @elseif($authUser?->isSiswa())
                <a href="{{ route('siswa.dashboard') }}" class="sidebar-link {{ request()->routeIs('siswa.dashboard') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('siswa.quizzes.index') }}" class="sidebar-link {{ request()->routeIs('siswa.quizzes.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>
                    Kuis saya
                </a>
                <a href="{{ route('siswa.remedial.index') }}" class="sidebar-link {{ request()->routeIs('siswa.remedial.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="8" cy="15" r="4"/><path d="m10.85 12.15 7.4-7.4a2.1 2.1 0 0 1 3 3l-7.4 7.4M17 7l2 2"/></svg>
                    Ujian susulan
                </a>
                <a href="{{ route('siswa.results.index') }}" class="sidebar-link {{ request()->routeIs('siswa.results.*', 'siswa.statistics.*', 'siswa.attempts.result') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5m4-1v5l3 2"/></svg>
                    Hasil & nilai
                </a>
                <a href="{{ route('siswa.statistics.index') }}" class="sidebar-link {{ request()->routeIs('siswa.statistics.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 19V5m0 14h17"/><path d="m7 15 4-4 3 2 5-6"/></svg>
                    Statistik nilai
                </a>
                <a href="{{ route('siswa.schedule.index') }}" class="sidebar-link {{ request()->routeIs('siswa.schedule.*') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                    Jadwal kuis
                </a>
            @endif
            <a href="{{ route('account.edit') }}" class="sidebar-link {{ request()->routeIs('account.*') ? 'is-active' : '' }}" @click="closeMobileNav">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.6 2.77-.08-.02a1.7 1.7 0 0 0-1.72.56l-.06.07h-3.2l-.04-.08a1.7 1.7 0 0 0-1.5-.94h-.1l-.08.02-1.6-2.77.06-.06A1.7 1.7 0 0 0 9.8 15l-.09-.04v-3.2l.08-.04a1.7 1.7 0 0 0 .94-1.5v-.1l-.02-.08 2.77-1.6.06.06a1.7 1.7 0 0 0 1.88.34l.04-.09h3.2l.04.08a1.7 1.7 0 0 0 1.5.94h.1l.08-.02 1.6 2.77-.06.06A1.7 1.7 0 0 0 21.6 15l-.09.04z" transform="translate(-2 -2)"/></svg>
                Pengaturan akun
            </a>
        </nav>

        <div class="mt-auto">
            @if($supportContactCardVisible && !$authUser?->isAdmin())
                <div class="mb-5 rounded-xl bg-[#f0f6ed] p-3.5">
                    <p class="text-xs font-bold text-[#174c3c]">Butuh bantuan?</p>
                    <p class="mt-1 text-[10px] leading-relaxed text-slate-500">Admin sekolah siap membantu Anda.</p>
                    <p class="mt-2 text-[10px] font-semibold text-[#17664e]"><a href="{{ $supportContactUrl }}" target="_blank" rel="noopener noreferrer" class="hover:underline">Hubungi admin ↗</a></p>
                </div>
            @endif
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold text-slate-500 transition hover:bg-rose-50 hover:text-rose-700" data-confirm-click="Apakah Anda yakin ingin keluar?">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-[260px]">
        <header class="sticky top-0 z-30 flex h-[68px] items-center justify-between border-b border-slate-100 bg-white/95 px-4 backdrop-blur sm:px-7 lg:px-9">
            <div class="flex items-center gap-3">
                <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 lg:hidden" @click="toggleMobileNav" :aria-expanded="mobileNav" aria-label="Buka menu">
                    <svg x-show="mobileNavClosed" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="mobileNav" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                @if($semesterFilterEnabled)
                    <form method="GET" action="{{ url()->current() }}" class="header-semester-form">
                        @foreach(request()->query() as $queryKey => $queryValue)
                            @continue(in_array($queryKey, ['semester_id', 'page'], true))
                            @if(is_array($queryValue))
                                @foreach($queryValue as $queryItem)
                                    @continue(! is_scalar($queryItem))
                                    <input type="hidden" name="{{ $queryKey }}[]" value="{{ $queryItem }}">
                                @endforeach
                            @elseif(is_scalar($queryValue))
                                <input type="hidden" name="{{ $queryKey }}" value="{{ $queryValue }}">
                            @endif
                        @endforeach

                        <label for="header-semester" class="header-semester-label">
                            Tahun ajaran <span>{{ $academicYear }}</span>
                        </label>
                        <div class="header-semester-select-wrap">
                            <select
                                id="header-semester"
                                name="semester_id"
                                class="header-semester-select"
                                aria-label="Filter semester"
                                @change="$el.form.requestSubmit()"
                            >
                                <option value="" @selected($semesterFilterAllSelected || $semesterFilterId === null)>Semua periode</option>
                                @foreach($semesterFilterOptions as $semesterOption)
                                    <option value="{{ $semesterOption['id'] }}" @selected((string) $semesterFilterId === (string) $semesterOption['id'])>
                                        {{ $semesterOption['label'] }}{{ $semesterOption['is_active'] ? ' (aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <svg class="header-semester-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 8 4 4 4-4"/>
                            </svg>
                        </div>
                        <noscript>
                            <button type="submit" class="header-semester-submit">Terapkan</button>
                        </noscript>
                    </form>
                @else
                    <div class="hidden text-xs text-slate-500 sm:block">Tahun ajaran <span class="font-semibold text-slate-700">{{ $academicYear }}</span></div>
                    <span class="hidden rounded-md bg-[#edf4eb] px-2.5 py-1 text-[10px] font-semibold text-[#17664e] sm:inline-flex">Semester {{ $academicSemester?->name ?? 'Belum diatur' }}</span>
                @endif
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2.5">
                <a href="{{ route('notifications.index') }}" class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-50 hover:text-[#17664e]" aria-label="Notifikasi{{ $unreadNotifications > 0 ? ' ('.$unreadNotifications.' belum dibaca)' : '' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                    @if($unreadNotifications > 0)
                        <span class="absolute -right-0.5 -top-0.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-[18px] text-white">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                    @endif
                </a>
                <div class="relative" @click.outside="userMenu = false">
                <button type="button" @click="toggleUserMenu" class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 transition hover:bg-slate-50" aria-haspopup="true" :aria-expanded="userMenu">
                    <span class="hidden text-right sm:block">
                        <span class="block max-w-[12rem] truncate text-xs font-bold text-slate-800">{{ $authUser?->name }}</span>
                        <span class="mt-0.5 block text-[10px] text-slate-500">{{ $roleLabel }} • SMKS Gema Bangsa</span>
                    </span>
                    <span class="relative flex h-9 w-9 items-center justify-center overflow-hidden rounded-full bg-[#e5f1e7] text-xs font-bold text-[#17664e]">
                        {{ $initials }}
                        <img src="{{ route('account.avatar') }}" alt="" class="absolute inset-0 h-full w-full object-cover" data-remove-on-error>
                    </span>
                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 10 5 5 5-5"/></svg>
                </button>
                <div x-show="userMenu" x-cloak x-transition class="absolute right-0 mt-2 w-52 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-slate-700 shadow-xl">
                    <div class="border-b border-slate-100 px-3.5 py-2.5">
                        <p class="truncate text-sm font-bold text-slate-900">{{ $authUser?->name }}</p>
                        <p class="truncate text-[11px] text-slate-500">{{ $authUser?->username }}</p>
                    </div>
                    <a href="{{ route('account.edit') }}" class="block px-3.5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Pengaturan akun</a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50">Keluar dari akun</button>
                    </form>
                </div>
            </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[1320px] flex-1 px-4 py-6 sm:px-7 sm:py-8 lg:px-9">
            @if (session('success'))
                <div class="alert alert-success mb-5" role="status">
                    <span class="text-sm font-medium">{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-error mb-5" role="alert">
                    <span class="text-sm font-medium">{{ session('error') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error mb-5" role="alert">
                    <div>
                        <p class="mb-1 text-sm font-semibold">Terjadi beberapa kesalahan:</p>
                        <ul class="ml-1 list-inside list-disc space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
        <footer class="mt-auto border-t border-slate-100 bg-white px-4 py-3 text-center text-[10px] text-slate-400 sm:px-7 lg:px-9">
            &copy; {{ date('Y') }} SMKS GEMA BANGSA • Platform kuis sekolah
        </footer>
    </div>
    @stack('scripts')
</body>
</html>
