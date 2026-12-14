@extends('layouts.app', ['title' => 'Tambah Kelas Baru'])

@section('content')
<div class="mx-auto max-w-md space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-header-title">Tambah Kelas Baru</h1>
            <p class="page-header-desc">Buat rombongan belajar baru.</p>
        </div>
    </div>

    <div class="card p-6">
        <form action="{{ route('admin.classes.store') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label class="form-label">Nama Kelas <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       placeholder="Contoh: X RPL 1 atau XI TKJ 2" class="form-input">
            </div>
            <div>
                <label class="form-label">Tahun Ajaran <span class="text-rose-500">*</span></label>
                <select name="academic_year" required class="form-select">
                    <option value="">Pilih tahun ajaran</option>
                    @foreach($academicYears as $year)
                        <option value="{{ $year->name }}" @selected(old('academic_year', $academicYears->firstWhere('is_active', true)?->name) === $year->name)>{{ $year->name }}</option>
                    @endforeach
                </select>
                @error('academic_year')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.classes.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Kelas
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
