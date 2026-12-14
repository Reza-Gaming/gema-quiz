@extends('layouts.app', ['title' => 'Tambah Tahun Ajaran'])

@section('content')
<div class="mx-auto max-w-xl space-y-5">
    <div>
        <h1 class="page-header-title">Tambah tahun ajaran</h1>
        <p class="page-header-desc">Setelah dibuat, tambahkan semester lalu aktifkan periode yang sedang berjalan.</p>
    </div>
    <div class="card p-6">
        <form action="{{ route('admin.academic-years.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="year-name" class="form-label">Nama tahun ajaran</label>
                <input id="year-name" name="name" value="{{ old('name') }}" required maxlength="20" placeholder="2027/2028" class="form-input">
                @error('name')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="starts-on" class="form-label">Tanggal mulai (opsional)</label>
                    <input id="starts-on" type="date" name="starts_on" value="{{ old('starts_on') }}" class="form-input">
                </div>
                <div>
                    <label for="ends-on" class="form-label">Tanggal selesai (opsional)</label>
                    <input id="ends-on" type="date" name="ends_on" value="{{ old('ends_on') }}" class="form-input">
                    @error('ends_on')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('admin.academic-years.index') }}" class="btn btn-secondary">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan tahun ajaran</button>
            </div>
        </form>
    </div>
</div>
@endsection