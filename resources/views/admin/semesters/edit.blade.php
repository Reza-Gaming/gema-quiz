@extends('layouts.app', ['title' => 'Edit Semester'])

@section('content')
<div class="mx-auto max-w-xl space-y-5">
    <div><h1 class="page-header-title">Edit semester</h1><p class="page-header-desc">Perbarui periode {{ $semester->academicYear->name }} • {{ $semester->name }}.</p></div>
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
    <div class="card p-6">
        <form action="{{ route('admin.semesters.update', $semester) }}" method="POST" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label for="academic-year" class="form-label">Tahun ajaran</label>
                <select id="academic-year" name="academic_year_id" required class="form-select">
                    @foreach($academicYears as $year)<option value="{{ $year->id }}" @selected(old('academic_year_id', $semester->academic_year_id) == $year->id)>{{ $year->name }}</option>@endforeach
                </select>
                @error('academic_year_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div><label for="semester-name" class="form-label">Nama semester</label><input id="semester-name" name="name" value="{{ old('name', $semester->name) }}" required maxlength="30" class="form-input">@error('name')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="starts-on" class="form-label">Tanggal mulai</label><input id="starts-on" type="date" name="starts_on" value="{{ old('starts_on', $semester->starts_on?->format('Y-m-d')) }}" class="form-input"></div>
                <div><label for="ends-on" class="form-label">Tanggal selesai</label><input id="ends-on" type="date" name="ends_on" value="{{ old('ends_on', $semester->ends_on?->format('Y-m-d')) }}" class="form-input">@error('ends_on')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror</div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><a href="{{ route('admin.semesters.index') }}" class="btn btn-secondary">Batal</a><button type="submit" class="btn btn-primary">Simpan perubahan</button></div>
        </form>
    </div>
</div>
@endsection