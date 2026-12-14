@extends('layouts.app', ['title' => 'Manajemen Kelas'])

@section('content')
<div class="space-y-5">

    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Manajemen Kelas</h1>
            <p class="page-header-desc">Kelola rombongan belajar. Semua penempatan dan perpindahan siswa dikelola dari satu halaman.</p>
        </div>
        <a href="{{ route('admin.classes.create') }}" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Kelas
        </a>
    </div>

    @if($classes->isEmpty())
        <div class="card empty-state">
            <svg class="h-10 w-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            <p class="font-medium text-slate-500">Belum ada kelas terdaftar. Gunakan tombol <span class="font-semibold text-[#17664e]">Tambah Kelas</span> di atas untuk memulai.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
            @foreach($classes as $c)
            <div class="card flex flex-col justify-between p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $c->academic_year }}</span>
                        <span class="badge badge-green">{{ $c->students_count }} Siswa</span>
                    </div>
                    <h3 class="mt-2 text-xl font-bold text-slate-800">{{ $c->name }}</h3>
                    <p class="mt-1 text-xs text-slate-400">Rombel aktif SMKS GEMA BANGSA</p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
                    <a href="{{ route('admin.enrollments.index', ['class_id' => $c->id]) }}" class="flex items-center gap-1.5 font-semibold text-brand-700 hover:text-brand-900">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Kelola Penempatan
                    </a>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.classes.edit', $c) }}" class="font-semibold text-slate-500 hover:text-slate-800">Edit</a>
                        <form action="{{ route('admin.classes.destroy', $c) }}" method="POST"
                              data-confirm="Hapus kelas {{ $c->name }}?">
                            @csrf @method('DELETE')
                            <button type="submit" class="font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
