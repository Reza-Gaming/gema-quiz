@extends('layouts.app', ['title' => 'Edit Kelas'])

@section('content')
<div class="max-w-md mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Kelas: {{ $class->name }}</h1>
            <p class="text-slate-500 text-sm">Perbarui informasi rombel kelas.</p>
        </div>
        <a href="{{ route('admin.classes.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <form action="{{ route('admin.classes.update', $class) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Kelas *</label>
                <input type="text" name="name" value="{{ old('name', $class->name) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tahun Ajaran *</label>
                <input type="text" name="academic_year" value="{{ old('academic_year', $class->academic_year) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="pt-4 flex justify-end space-x-2">
                <a href="{{ route('admin.classes.index') }}" class="px-4 py-2 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

