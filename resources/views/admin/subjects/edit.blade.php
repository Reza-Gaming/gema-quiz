@extends('layouts.app', ['title' => 'Edit Mata Pelajaran'])

@section('content')
<div class="mx-auto max-w-md space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-header-title">Edit Mata Pelajaran</h1>
            <p class="page-header-desc">Perbarui data mata pelajaran {{ $subject->code }}.</p>
        </div>
    </div>

    <div class="card p-6">
        <form action="{{ route('admin.subjects.update', $subject) }}" method="POST" class="space-y-5">
            @csrf @method('PUT')
            <div>
                <label class="form-label">Kode Mata Pelajaran <span class="text-rose-500">*</span></label>
                <input type="text" name="code" value="{{ old('code', $subject->code) }}" required
                       class="form-input font-mono uppercase">
            </div>
            <div>
                <label class="form-label">Nama Mata Pelajaran <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $subject->name) }}" required
                       class="form-input">
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.subjects.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
