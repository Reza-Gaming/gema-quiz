@extends('layouts.app', ['title' => 'Edit Kelas'])

@section('content')
<div class="mx-auto max-w-md space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-header-title">Edit Kelas</h1>
            <p class="page-header-desc">Perbarui informasi rombel kelas.</p>
        </div>
    </div>

    <div class="card p-6">
        <form action="{{ route('admin.classes.update', $class) }}" method="POST" class="space-y-5">
            @csrf @method('PUT')
            <div>
                <label class="form-label">Nama Kelas <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $class->name) }}" required class="form-input">
            </div>
            <div>
                <label class="form-label">Tahun Ajaran <span class="text-rose-500">*</span></label>
                <select name="academic_year" required class="form-select">
                    @foreach($academicYears as $year)
                        <option value="{{ $year->name }}" @selected(old('academic_year', $class->academic_year) === $year->name)>{{ $year->name }}</option>
                    @endforeach
                </select>
                @error('academic_year')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.classes.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
