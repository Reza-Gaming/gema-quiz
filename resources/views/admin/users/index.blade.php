@extends('layouts.app', ['title' => 'Manajemen Pengguna'])

@section('content')
<div class="space-y-5">

    {{-- Page header --}}
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Manajemen Pengguna</h1>
            <p class="page-header-desc">Kelola akun Admin, Guru, dan Siswa SMKS GEMA BANGSA.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.users.import.form') }}" class="btn btn-secondary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0 4-4m-4 4-4-4M4 20h16"/></svg>
                Impor siswa
            </a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Pengguna
            </a>
        </div>
    </div>

    @php
        $currentFilters = array_filter([
            'role' => $role ?: null,
            'search' => $search,
            'class_id' => $role === 'siswa' ? $classId : null,
            'semester_id' => $role === 'siswa' ? $selectedSemester?->id : null,
            'academic_year_id' => $role === 'siswa' ? $selectedYearId : null,
            'status' => $status,
        ]);
        // Tombol "Semua" status harus melepas parameter status agar bisa kembali tanpa filter.
        $statuslessFilters = array_diff_key($currentFilters, ['status' => true]);
    @endphp

    {{-- Filter & search --}}
    <div class="card space-y-4 p-4 sm:p-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Filter berdasarkan role</p>
            <div class="flex flex-wrap gap-2">
                @foreach([''=>'Semua', 'admin'=>'Admin', 'guru'=>'Guru', 'siswa'=>'Siswa'] as $val => $label)
                <a href="{{ route('admin.users.index', array_filter([
                    'role' => $val ?: null,
                    'search' => request('search'),
                    'class_id' => $val === 'siswa' && $role === 'siswa' ? $classId : null,
                    'semester_id' => $val === 'siswa' && $role === 'siswa' ? $selectedSemester?->id : null,
                    'academic_year_id' => $val === 'siswa' && $role === 'siswa' ? $selectedYearId : null,
                    'status' => $status,
                ])) }}"
                   class="rounded-lg px-3.5 py-2 text-xs font-semibold transition
                   {{ ($role ?? '') === $val ? 'bg-brand-700 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status akun</p>
            <div class="status-switch" role="group" aria-label="Filter status akun">
                <a href="{{ route('admin.users.index', $statuslessFilters) }}"
                   class="{{ $status === null ? 'is-active' : '' }}"
                   @if($status === null) aria-current="true" @endif>Semua</a>
                <a href="{{ route('admin.users.index', array_merge($currentFilters, ['status' => 'aktif'])) }}"
                   class="{{ $status === 'aktif' ? 'is-active' : '' }}"
                   @if($status === 'aktif') aria-current="true" @endif>Aktif</a>
                <a href="{{ route('admin.users.index', array_merge($currentFilters, ['status' => 'nonaktif'])) }}"
                   class="{{ $status === 'nonaktif' ? 'is-active' : '' }}"
                   @if($status === 'nonaktif') aria-current="true" @endif>Non-aktif</a>
            </div>
        </div>

        <div class="border-t border-slate-100 pt-4">
            <form action="{{ route('admin.users.index') }}" method="GET"
                  class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $role === 'siswa' ? 'xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.25fr)_auto]' : 'xl:grid-cols-[minmax(0,1fr)_auto]' }}">
                @if(!empty($role))
                    <input type="hidden" name="role" value="{{ $role }}">
                @endif
                @if($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                @if($role === 'siswa')
                    <div>
                        <label for="user-class-filter" class="mb-1.5 block text-[11px] font-semibold text-slate-600">Kelas siswa</label>
                        <select id="user-class-filter" name="class_id" aria-label="Filter kelas" class="form-select h-10">
                            <option value="">Semua kelas</option>
                            @foreach($filterClasses as $class)
                                <option value="{{ $class->id }}"
                                        data-academic-year="{{ $class->academic_year_id }}"
                                        @selected((string) $classId === (string) $class->id)>
                                    {{ $class->name }}@if($class->academic_year) ({{ $class->academic_year }})@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="user-semester-filter" class="mb-1.5 block text-[11px] font-semibold text-slate-600">Semester</label>
                        <select id="user-semester-filter" name="semester_id" class="form-select h-10">
                            <option value="">Semua semester</option>
                            @foreach($semesters as $semesterOption)
                                <option value="{{ $semesterOption->id }}"
                                        data-academic-year="{{ $semesterOption->academic_year_id }}"
                                        @selected((string) $selectedSemester?->id === (string) $semesterOption->id)>
                                    {{ $semesterOption->name }}@if($semesterOption->academicYear) &bull; {{ $semesterOption->academicYear->name }}@endif @if($semesterOption->is_active) (aktif)@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="user-year-filter" class="mb-1.5 block text-[11px] font-semibold text-slate-600">Angkatan</label>
                        <select id="user-year-filter" name="academic_year_id" class="form-select h-10">
                            <option value="">Semua angkatan</option>
                            @foreach($academicYears as $year)
                                <option value="{{ $year->id }}" @selected((string) $selectedYearId === (string) $year->id)>
                                    {{ $year->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="user-search" class="mb-1.5 block text-[11px] font-semibold text-slate-600">Cari pengguna</label>
                    <input id="user-search" type="text" name="search" value="{{ $search }}"
                           placeholder="Nama, username, NIS, atau NISM"
                           class="form-input h-10">
                </div>
                <button type="submit" class="btn btn-secondary h-10 w-full sm:w-auto sm:self-end">Cari</button>
            </form>
            @if($role === 'siswa')
                <p class="mt-2 text-[11px] text-slate-400">Pilih Angkatan untuk melihat siswa lintas tahun ajaran, lalu pilih Semester untuk melihat penempatan kelas pada semester tersebut.</p>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="table-scroll" role="region" aria-label="Daftar pengguna, geser untuk melihat kolom lainnya" tabindex="0">
            <table class="data-table min-w-[900px]">
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>NIS</th>
                        <th>NISM</th>
                        <th>Role</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    <tr>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $user->name }}</p>
                            @if($user->email)
                                <p class="text-xs text-slate-400">{{ $user->email }}</p>
                            @endif
                        </td>
                        <td class="font-mono text-xs text-slate-600">{{ $user->username }}</td>
                        <td class="font-mono text-xs text-slate-600">{{ $user->nis ?: '—' }}</td>
                        <td class="font-mono text-xs text-slate-600">{{ $user->nism ?: '—' }}</td>
                        <td>
                            @if($user->role === 'admin')
                                <span class="badge badge-purple">Admin</span>
                            @elseif($user->role === 'guru')
                                <span class="badge badge-green">Guru</span>
                            @else
                                <span class="badge badge-blue">Siswa</span>
                            @endif
                        </td>
                        <td class="text-xs text-slate-500">
                            @if($user->isSiswa())
                                {{ $user->classEnrollments->pluck('schoolClass.name')->filter()->unique()->join(', ')
                                    ?: ($user->classes->pluck('name')->join(', ') ?: '—') }}
                            @else
                                <span class="text-slate-300">—</span>
                            @endif
                        </td>
                        <td>
                            @if($user->is_active)
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>Non-aktif
                                </span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-3">
                                <button type="button"
                                        data-edit-user="{{ $user->id }}"
                                        aria-haspopup="dialog"
                                        aria-controls="edit-user-modal-{{ $user->id }}"
                                        class="text-xs font-semibold text-brand-700 hover:text-brand-900">Edit</button>
                                @if(auth()->id() !== $user->id)
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                          data-confirm="Hapus pengguna {{ $user->name }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <svg class="h-8 w-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Tidak ada pengguna ditemukan.
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
        <div class="border-t border-slate-100 px-5 py-3">
            {{ $users->links() }}
        </div>
        @endif
    </div>

    {{-- Modal edit pengguna --}}
    @foreach($users as $user)
        @php
            $isEditedUser = (string) old('edit_user_id') === (string) $user->id;
            $currentClassId = $user->classEnrollments->first()?->class_id
                ?? $user->classes->first()?->id;
            $selectedRole = $isEditedUser ? old('role', $user->role) : $user->role;
            $selectedClassId = $isEditedUser ? old('class_id', $currentClassId) : $currentClassId;
            $isActive = $isEditedUser ? (bool) old('is_active') : (bool) $user->is_active;
        @endphp
        <dialog id="edit-user-modal-{{ $user->id }}"
                class="edit-user-dialog"
                data-edit-user-dialog
                aria-labelledby="edit-user-title-{{ $user->id }}"
                @if($isEditedUser && $errors->any()) data-auto-open="true" @endif>
            <div class="edit-user-dialog-card">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#17664e]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <div>
                            <h2 id="edit-user-title-{{ $user->id }}" class="text-base font-extrabold text-slate-800">Edit Pengguna</h2>
                            <p class="mt-0.5 text-[11px] text-slate-400">{{ $user->name }} &bull; {{ $user->username }}</p>
                        </div>
                    </div>
                    <button type="button" data-close-edit-user class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup pop up edit pengguna">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form action="{{ route('admin.users.update', $user) }}" method="POST" class="mt-4 space-y-4"
                      x-data="userRoleForm" data-role="{{ $selectedRole }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_user_id" value="{{ $user->id }}">

                    @if($isEditedUser && $errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                            <ul class="list-inside list-disc space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edit-role-{{ $user->id }}" class="form-label">Peran (Role) <span class="text-rose-500">*</span></label>
                            <select id="edit-role-{{ $user->id }}" name="role" x-model="role" required class="form-select">
                                <option value="siswa" @selected($selectedRole === 'siswa')>Siswa</option>
                                <option value="guru" @selected($selectedRole === 'guru')>Guru</option>
                                <option value="admin" @selected($selectedRole === 'admin')>Administrator</option>
                            </select>
                        </div>
                        <div>
                            <label for="edit-active-{{ $user->id }}" class="form-label">Status akun</label>
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-700">
                                <input id="edit-active-{{ $user->id }}" type="checkbox" name="is_active" value="1" @checked($isActive)
                                       class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                                <span>Akun aktif (dapat login)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="edit-name-{{ $user->id }}" class="form-label">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input id="edit-name-{{ $user->id }}" type="text" name="name" required maxlength="255"
                               value="{{ $isEditedUser ? old('name', $user->name) : $user->name }}" class="form-input">
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edit-username-{{ $user->id }}" class="form-label">Username <span class="text-rose-500">*</span></label>
                            <input id="edit-username-{{ $user->id }}" type="text" name="username" required maxlength="50"
                                   value="{{ $isEditedUser ? old('username', $user->username) : $user->username }}" class="form-input">
                        </div>
                        <div>
                            <label for="edit-email-{{ $user->id }}" class="form-label">Email</label>
                            <input id="edit-email-{{ $user->id }}" type="email" name="email" maxlength="255"
                                   value="{{ $isEditedUser ? old('email', $user->email) : $user->email }}" class="form-input">
                        </div>
                        <div>
                            <label for="edit-nis-{{ $user->id }}" class="form-label">NIS <span class="text-slate-400 font-normal normal-case text-xs">(opsional)</span></label>
                            <input id="edit-nis-{{ $user->id }}" type="text" name="nis" inputmode="numeric" pattern="[0-9]*" maxlength="30"
                                   value="{{ $isEditedUser ? old('nis', $user->nis) : $user->nis }}" placeholder="Contoh: 2026001" class="form-input">
                        </div>
                        <div>
                            <label for="edit-nism-{{ $user->id }}" class="form-label">NISM <span class="text-slate-400 font-normal normal-case text-xs">(opsional)</span></label>
                            <input id="edit-nism-{{ $user->id }}" type="text" name="nism" inputmode="numeric" pattern="[0-9]*" maxlength="30"
                                   value="{{ $isEditedUser ? old('nism', $user->nism) : $user->nism }}" placeholder="Contoh: 0012345678" class="form-input">
                        </div>
                    </div>

                    <div x-show="isStudent" x-cloak>
                        <label for="edit-class-{{ $user->id }}" class="form-label">Kelas Siswa</label>
                        <select id="edit-class-{{ $user->id }}" name="class_id" class="form-select">
                            <option value="">-- Tidak Terhubung ke Kelas --</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) $selectedClassId === (string) $class->id)>
                                    {{ $class->name }} ({{ $class->academic_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="edit-password-{{ $user->id }}" class="form-label">Password Baru <span class="text-slate-400 font-normal normal-case text-xs">(kosongkan jika tidak diubah)</span></label>
                            <input id="edit-password-{{ $user->id }}" type="password" name="password" autocomplete="new-password"
                                   placeholder="Biarkan kosong jika tidak diubah" class="form-input">
                        </div>
                        <div>
                            <label for="edit-password-confirmation-{{ $user->id }}" class="form-label">Konfirmasi Password Baru</label>
                            <input id="edit-password-confirmation-{{ $user->id }}" type="password" name="password_confirmation" autocomplete="new-password"
                                   placeholder="Ulangi password baru" class="form-input">
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                        <button type="button" data-close-edit-user class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </dialog>
    @endforeach
</div>

<script nonce="{{ Vite::cspNonce() }}">
(function () {
    var dialogs = Array.prototype.slice.call(document.querySelectorAll('[data-edit-user-dialog]'));

    dialogs.forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        dialog.querySelectorAll('[data-close-edit-user]').forEach(function (button) {
            button.addEventListener('click', function () {
                dialog.close();
            });
        });

        if (dialog.getAttribute('data-auto-open') === 'true') {
            dialog.showModal();
        }
    });

    document.querySelectorAll('[data-edit-user]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = document.getElementById('edit-user-modal-' + button.getAttribute('data-edit-user'));

            if (dialog && !dialog.open) {
                dialog.showModal();
            }
        });
    });

    var yearSelect = document.getElementById('user-year-filter');
    var semesterSelect = document.getElementById('user-semester-filter');
    var classSelect = document.getElementById('user-class-filter');

    if (yearSelect && semesterSelect && classSelect) {
        var filterOptionsByYear = function (select) {
            Array.prototype.forEach.call(select.options, function (option) {
                if (!option.value) {
                    return;
                }

                var matches = !yearSelect.value
                    || option.getAttribute('data-academic-year') === yearSelect.value;

                option.hidden = !matches;
                option.disabled = !matches;
            });

            var selected = select.options[select.selectedIndex];
            if (selected && selected.value && selected.disabled) {
                select.value = '';
            }
        };

        var syncFilters = function () {
            filterOptionsByYear(semesterSelect);
            filterOptionsByYear(classSelect);
        };

        yearSelect.addEventListener('change', syncFilters);

        semesterSelect.addEventListener('change', function () {
            var option = semesterSelect.options[semesterSelect.selectedIndex];

            if (option && option.value && option.getAttribute('data-academic-year')) {
                yearSelect.value = option.getAttribute('data-academic-year');
            }

            syncFilters();
        });

        syncFilters();
    }
})();
</script>
@endsection
