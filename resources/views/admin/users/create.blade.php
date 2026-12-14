@extends('layouts.app', ['title' => 'Tambah Pengguna Baru'])

@section('content')
<div class="mx-auto max-w-2xl space-y-5">

    {{-- Back & title --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-header-title">Tambah Pengguna Baru</h1>
            <p class="page-header-desc">Tambahkan akun Admin, Guru, atau Siswa ke dalam sistem.</p>
        </div>
    </div>

    {{-- Form card --}}
    <div class="card p-6">
        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5"
              x-data="userRoleForm" data-role="{{ old('role', 'siswa') }}">
            @csrf

            <div>
                <label class="form-label">Peran (Role) <span class="text-rose-500">*</span></label>
                <select name="role" x-model="role" required class="form-select">
                    <option value="siswa">Siswa</option>
                    <option value="guru">Guru</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>

            <div>
                <label class="form-label">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       placeholder="Contoh: Budi Santoso" class="form-input">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username') }}" required
                           placeholder="Contoh: budi.santoso" class="form-input">
                </div>
                <div>
                    <label class="form-label">Email <span class="text-slate-400 font-normal normal-case text-xs">(opsional)</span></label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           placeholder="nama@gemabangsa.sch.id" class="form-input">
                </div>
                <div>
                    <label class="form-label">NIS <span class="text-slate-400 font-normal normal-case text-xs">(opsional)</span></label>
                    <input type="text" name="nis" value="{{ old('nis') }}" inputmode="numeric" pattern="[0-9]*" maxlength="30"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')" title="Masukkan angka saja"
                           placeholder="Contoh: 2026001" class="form-input">
                </div>
                <div>
                    <label class="form-label">NISM <span class="text-slate-400 font-normal normal-case text-xs">(opsional)</span></label>
                    <input type="text" name="nism" value="{{ old('nism') }}" inputmode="numeric" pattern="[0-9]*" maxlength="30"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')" title="Masukkan angka saja"
                           placeholder="Contoh: 0012345678" class="form-input">
                </div>
            </div>

            <div>
                <label class="form-label">Password <span class="text-rose-500">*</span></label>
                <input type="password" name="password" required
                       placeholder="Minimal 6 karakter" class="form-input">
            </div>

            <div x-show="isStudent" x-cloak>
                <label class="form-label">Kelas Siswa</label>
                <select name="class_id" class="form-select">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ old('class_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->academic_year }})
                        </option>
                    @endforeach
                </select>
                <p class="form-hint">Siswa dapat langsung dihubungkan ke kelas sasaran.</p>
            </div>

            <div>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', true) ? 'checked' : '' }}
                           class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                    <span>Akun Aktif (dapat login)</span>
                </label>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
