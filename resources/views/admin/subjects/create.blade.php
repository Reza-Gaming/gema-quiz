@extends('layouts.app', ['title' => 'Tambah Mata Pelajaran'])

@section('content')
<div class="max-w-md mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Tambah Mata Pelajaran</h1>
            <p class="text-slate-500 text-sm">Masukkan kode dan nama mapel.</p>
        </div>
        <a href="{{ route('admin.subjects.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <form action="{{ route('admin.subjects.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kode Mata Pelajaran *</label>
                <input type="text" name="code" value="{{ old('code') }}" required placeholder="Contoh: PWPB, PBO, MAT" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 font-mono uppercase">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Mata Pelajaran *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Pemrograman Web dan Perangkat Bergerak" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="pt-4 flex justify-end space-x-2">
                <a href="{{ route('admin.subjects.index') }}" class="px-4 py-2 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-sm transition">
                    Simpan Mapel
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

