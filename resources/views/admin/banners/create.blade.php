@extends('layouts.app', ['title' => 'Tambah Banner Login'])

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-[#143e32]">Tambah Banner Login</h1>
        <p class="mt-1 text-xs text-slate-500">Banner ini akan tampil secara bergantian (slider) di card hijau halaman login.</p>
    </div>

    <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="card !rounded-2xl border border-slate-100 p-6 space-y-5 shadow-sm">
        @csrf

        <div>
            <label for="tag" class="form-label">Label Tag Atas</label>
            <input type="text" name="tag" id="tag" value="{{ old('tag', 'Belajar Tanpa Batas') }}" placeholder="Contoh: Belajar Tanpa Batas, Info Sekolah" class="form-input">
            @error('tag')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="title" class="form-label">Judul Utama <span class="text-rose-500">*</span></label>
                <input type="text" name="title" id="title" required value="{{ old('title') }}" placeholder="Contoh: Langkah kecil." class="form-input">
                @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="subtitle" class="form-label">Sub-Judul (Baris kedua)</label>
                <input type="text" name="subtitle" id="subtitle" value="{{ old('subtitle') }}" placeholder="Contoh: Prestasi besar." class="form-input">
                @error('subtitle')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="description" class="form-label">Pesan / Deskripsi</label>
            <textarea name="description" id="description" rows="3" placeholder="Ruang belajar, berlatih, dan bertumbuh..." class="form-input">{{ old('description') }}</textarea>
            @error('description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        @include('admin.banners._image-cropper', [
            'imagePath' => null,
            'imageRatio' => old('image_ratio', '16:9'),
        ])

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="order" class="form-label">Urutan Tampil (Nomor)</label>
                <input type="number" name="order" id="order" value="{{ old('order', 1) }}" class="form-input">
            </div>
            <div class="flex items-center pt-6">
                <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-[#17664e] focus:ring-[#17664e]">
                    Aktifkan di halaman login
                </label>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary !rounded-xl">Batal</a>
            <button type="submit" class="btn btn-primary !rounded-xl">Simpan banner</button>
        </div>
    </form>
</div>
@endsection
