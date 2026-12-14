@extends('layouts.app', ['title' => 'Edit Pengguna'])

@section('content')
<div class="mx-auto max-w-2xl space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-header-title">Edit Pengguna</h1>
            <p class="page-header-desc">Perbarui profil, peran, atau reset kata sandi pengguna.</p>
        </div>
    </div>

    <div class="card p-6">
        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-5"
              x-data="userRoleForm" data-role="{{ old('role', $user->role) }}">
            @csrf @method('PUT')

            <div>
                <label class="form-label">Peran (Role) <span class="text-rose-500">*</span></label>
                <select name="role" x-model="role" required class="form-select">
                    <option value="siswa"  {{ old('role', $user->role) === 'siswa'  ? 'selected' : '' }}>Siswa</option>
                    <option value="guru"   {{ old('role', $user->role) === 'guru'   ? 'selected' : '' }}>Guru</option>
                    <option value="admin"  {{ old('role', $user->role) === 'admin'  ? 'selected' : '' }}>Administrator</option>
                </select>
            </div>

            <div>
                <label class="form-label">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-input">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label">Username <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" required class="form-input">
                </div>
                <div>
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">NIS <span class="text-slate-400 font-normal normal-case text-xs">(opsional)</span></label>
                    <input type="text" name="nis" value="{{ old('nis', $user->nis) }}" inputmode="numeric" pattern="[0-9]*" maxlength="30"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')" title="Masukkan angka saja"
                           placeholder="Contoh: 2026001" class="form-input">
                </div>
                <div>
                    <label class="form-label">NISM <span class="text-slate-400 font-normal normal-case text-xs">(opsional)</span></label>
                    <input type="text" name="nism" value="{{ old('nism', $user->nism) }}" inputmode="numeric" pattern="[0-9]*" maxlength="30"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')" title="Masukkan angka saja"
                           placeholder="Contoh: 0012345678" class="form-input">
                </div>
            </div>

            <div>
                <label for="password" class="form-label">Password Baru <span class="text-slate-400 font-normal normal-case text-xs">(kosongkan jika tidak diubah)</span></label>
                <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Biarkan kosong jika tidak diubah" class="form-input">
            </div>

            <div>
                <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi password baru" class="form-input">
                @error('password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div x-show="isStudent" x-cloak>
                <label class="form-label">Kelas Siswa</label>
                <select name="class_id" class="form-select">
                    <option value="">-- Tidak Terhubung ke Kelas --</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ old('class_id', $currentClassId) == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                           class="h-4 w-4 rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                    <span>Akun Aktif (dapat login)</span>
                </label>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
