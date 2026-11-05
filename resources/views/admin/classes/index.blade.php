@extends('layouts.app', ['title' => 'Manajemen Kelas'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Manajemen Kelas</h1>
            <p class="text-slate-500 text-sm">Kelola daftar rombongan belajar (rombel) dan penempatan siswa per kelas.</p>
        </div>
        <div>
            <a href="{{ route('admin.classes.create') }}" class="inline-flex items-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Kelas Baru</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @forelse($classes as $c)
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 flex flex-col justify-between hover:shadow-md transition">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Tahun Ajaran {{ $c->academic_year }}</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                        {{ $c->students_count }} Siswa
                    </span>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mt-2">{{ $c->name }}</h3>
                <p class="text-xs text-slate-500 mt-1">Rombel aktif SMKS GEMA BANGSA</p>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="{{ route('admin.classes.students', $c) }}" class="inline-flex items-center space-x-1 font-semibold text-emerald-600 hover:text-emerald-800">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Atur Siswa ({{ $c->students_count }})</span>
                </a>

                <div class="flex items-center space-x-2">
                    <a href="{{ route('admin.classes.edit', $c) }}" class="font-semibold text-slate-500 hover:text-slate-800">Edit</a>
                    <form action="{{ route('admin.classes.destroy', $c) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus kelas {{ $c->name }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-3 text-center py-12 bg-white rounded-2xl border border-slate-200 text-slate-400">
            Belum ada kelas terdaftar. Klik tombol Tambah Kelas Baru untuk membuat.
        </div>
        @endforelse
    </div>
</div>
@endsection

