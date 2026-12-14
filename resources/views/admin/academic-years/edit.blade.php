@extends('layouts.app', ['title' => 'Edit Tahun Ajaran'])

@section('content')
<div class="mx-auto max-w-xl space-y-5">
    <div>
        <h1 class="page-header-title">Edit tahun ajaran {{ $academicYear->name }}</h1>
        <p class="page-header-desc">Perubahan nama tidak menghapus riwayat kuis atau nilai.</p>
    </div>
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
    <div class="card p-6">
        <form action="{{ route('admin.academic-years.update', $academicYear) }}" method="POST" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label for="year-name" class="form-label">Nama tahun ajaran</label>
                <input id="year-name" name="name" value="{{ old('name', $academicYear->name) }}" required maxlength="20" class="form-input">
                @error('name')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="starts-on" class="form-label">Tanggal mulai</label>
                    <input id="starts-on" type="date" name="starts_on" value="{{ old('starts_on', $academicYear->starts_on?->format('Y-m-d')) }}" class="form-input">
                </div>
                <div>
                    <label for="ends-on" class="form-label">Tanggal selesai</label>
                    <input id="ends-on" type="date" name="ends_on" value="{{ old('ends_on', $academicYear->ends_on?->format('Y-m-d')) }}" class="form-input">
                    @error('ends_on')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('admin.academic-years.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection