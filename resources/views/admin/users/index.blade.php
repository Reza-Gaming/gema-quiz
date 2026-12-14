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
                ])) }}"
                   class="rounded-lg px-3.5 py-2 text-xs font-semibold transition
                   {{ ($role ?? '') === $val ? 'bg-brand-700 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
                @endforeach
            </div>
        </div>

        <div class="border-t border-slate-100 pt-4">
            <form action="{{ route('admin.users.index') }}" method="GET"
                  class="grid grid-cols-1 gap-3 {{ $role === 'siswa' ? 'sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]' : 'sm:grid-cols-[minmax(0,1fr)_auto]' }}">
                @if(!empty($role))
                    <input type="hidden" name="role" value="{{ $role }}">
                @endif
                @if($role === 'siswa')
                    <div>
                        <label for="user-class-filter" class="mb-1.5 block text-[11px] font-semibold text-slate-600">Kelas siswa</label>
                        <select id="user-class-filter" name="class_id" aria-label="Filter kelas" class="form-select h-10">
                            <option value="">Semua kelas</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) $classId === (string) $class->id)>
                                    {{ $class->name }}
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
                                {{ $semester
                                    ? $user->classEnrollments->pluck('schoolClass.name')->filter()->join(', ')
                                    : ($user->classes->pluck('name')->join(', ') ?: '—') }}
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
                                <a href="{{ route('admin.users.edit', $user) }}" class="text-xs font-semibold text-brand-700 hover:text-brand-900">Edit</a>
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
</div>
@endsection
