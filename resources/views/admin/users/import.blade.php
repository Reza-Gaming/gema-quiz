@extends('layouts.app', ['title' => 'Impor Siswa Massal'])

@section('content')
<div class="space-y-5">
    <section class="page-header">
        <div>
            <p class="page-header-eyebrow">Ruang admin</p>
            <h1 class="page-header-title">Impor siswa massal</h1>
            <p class="page-header-desc">Tambahkan banyak akun siswa sekaligus dari berkas CSV.</p>
        </div>
        <a href="{{ route('admin.users.index', ['role' => 'siswa']) }}" class="btn btn-secondary">Kembali ke daftar siswa</a>
    </section>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="card p-5 sm:p-6">
            <form action="{{ route('admin.users.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label for="import-file" class="form-label">Berkas CSV *</label>
                    <input id="import-file" type="file" name="file" accept=".csv,text/csv" required class="form-input">
                    @error('file')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-[11px] text-slate-400">Maksimal 2 MB. Pemisah koma atau titik koma (;).</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="import-class" class="form-label">Kelas tujuan (opsional)</label>
                        <select id="import-class" name="class_id" class="form-select">
                            <option value="">Ikuti kolom "kelas" pada CSV</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                        @error('class_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="import-password" class="form-label">Password awal (opsional)</label>
                        <input id="import-password" type="text" name="default_password" value="{{ old('default_password') }}" placeholder="Kosongkan untuk memakai NIS/username" class="form-input">
                        @error('default_password')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 pt-1">
                    <button type="submit" class="btn btn-primary">Impor sekarang</button>
                    <a href="{{ route('admin.users.index', ['role' => 'siswa']) }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>

            @if(session('import_errors'))
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-xs font-bold text-amber-800">Sebagian baris dilewati:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1 text-[11px] text-amber-700">
                        @foreach(session('import_errors') as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <aside class="card h-fit p-5 text-xs text-slate-600">
            <p class="text-sm font-bold text-slate-800">Format CSV</p>
            <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">Baris pertama boleh berupa judul kolom. Urutan kolom yang didukung:</p>
            <ol class="mt-2 list-inside list-decimal space-y-1 text-[11px]">
                <li><code>nama</code> (wajib)</li>
                <li><code>username</code> (opsional, dibuat otomatis)</li>
                <li><code>nis</code></li>
                <li><code>nism</code></li>
                <li><code>email</code></li>
                <li><code>kelas</code> (nama kelas, opsional)</li>
            </ol>
            <div class="mt-3 rounded-lg bg-slate-50 p-3 font-mono text-[10px] leading-relaxed text-slate-500">
                nama,username,nis,nism,email,kelas<br>
                Ani Lestari,ani,12345,98765,ani@example.com,X RPL 1<br>
                Budi,putra,12346,,,X RPL 1
            </div>
            <p class="mt-3 text-[10px] leading-relaxed text-slate-400">Password awal memakai isian di form, atau NIS/username bila dikosongkan. Semua akun dibuat aktif sebagai siswa.</p>
        </aside>
    </div>
</div>
@endsection
