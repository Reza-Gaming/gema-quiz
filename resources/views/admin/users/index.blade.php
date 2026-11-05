@extends('layouts.app', ['title' => 'Manajemen Pengguna'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Manajemen Pengguna</h1>
            <p class="text-slate-500 text-sm">Kelola akun Admin, Guru, dan Siswa SMKS GEMA BANGSA.</p>
        </div>
        <div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Pengguna</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="flex items-center space-x-2 overflow-x-auto w-full md:w-auto">
            <a href="{{ route('admin.users.index', ['search' => request('search')]) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ empty($role) ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua Role
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'admin', 'search' => request('search')]) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $role === 'admin' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Admin
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'guru', 'search' => request('search')]) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $role === 'guru' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Guru
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'siswa', 'search' => request('search')]) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $role === 'siswa' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Siswa
            </a>
        </div>

        <form action="{{ route('admin.users.index') }}" method="GET" class="w-full md:w-72 flex items-center space-x-2">
            @if($role)
                <input type="hidden" name="role" value="{{ $role }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / username..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 outline-none">
            <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white text-xs font-semibold rounded-lg hover:bg-slate-900 transition">Cari</button>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Nama Lengkap</th>
                        <th class="py-3.5 px-4">Username / ID</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Kelas (Siswa)</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-semibold text-slate-800">
                            {{ $user->name }}
                            @if($user->email)
                                <div class="text-xs font-normal text-slate-400">{{ $user->email }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono text-xs text-slate-600">{{ $user->username }}</td>
                        <td class="py-3.5 px-4">
                            @if($user->role === 'admin')
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-purple-100 text-purple-800">Admin</span>
                            @elseif($user->role === 'guru')
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-100 text-emerald-800">Guru</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-blue-100 text-blue-800">Siswa</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-xs text-slate-600">
                            @if($user->isSiswa())
                                {{ $user->classes->pluck('name')->join(', ') ?: '-' }}
                            @else
                                <span class="text-slate-300">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($user->is_active)
                                <span class="inline-flex items-center text-xs font-medium text-emerald-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mr-1.5"></span> Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center text-xs font-medium text-slate-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1.5"></span> Non-aktif
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-2">
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800">Edit</a>
                            @if(auth()->id() !== $user->id)
                                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-slate-400 text-sm">Tidak ada data pengguna ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $users->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

