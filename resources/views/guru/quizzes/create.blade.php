@extends('layouts.app', ['title' => 'Buat Kuis Baru'])

@section('content')
<div class="mx-auto max-w-3xl space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-header-title">Buat Paket Kuis Baru</h1>
            <p class="page-header-desc">Tentukan judul, kelas sasaran, jadwal, dan durasi ujian.</p>
        </div>
    </div>

    <div class="card p-6 sm:p-8">
        <form action="{{ route('guru.quizzes.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label class="form-label">Judul Kuis / Ujian <span class="text-rose-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       placeholder="Contoh: Evaluasi Tengah Semester Pemrograman Web"
                       class="form-input font-semibold">
            </div>

            @if($academicSemester)
                <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                    <p class="text-xs font-bold text-emerald-900">Tahun ajaran {{ $academicSemester->academicYear->name }} • Semester {{ $academicSemester->label() }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Pilih penugasan kelas dan mata pelajaran yang disiapkan Admin.</p>
                </div>
                <div>
                    <label class="form-label">Mata Pelajaran dan Kelas <span class="text-rose-500">*</span></label>
                    <select name="class_subject_id" required class="form-select">
                        <option value="">-- Pilih penugasan kelas --</option>
                        @foreach($classSubjects as $classSubject)
                            <option value="{{ $classSubject->id }}" @selected(old('class_subject_id') == $classSubject->id)>
                                {{ $classSubject->classroom->name }} • [{{ $classSubject->subject->code }}] {{ $classSubject->subject->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('class_subject_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                    @if($classSubjects->isEmpty())<p class="form-hint text-amber-700">Belum ada penugasan yang tersedia untuk Anda. Minta Admin memasang mata pelajaran kelas dan guru pengampu.</p>@endif
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label">Mata Pelajaran <span class="text-rose-500">*</span></label>
                        <select name="subject_id" required class="form-select">
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach($subjects as $sub)
                                <option value="{{ $sub->id }}" @selected(old('subject_id') == $sub->id)>[{{ $sub->code }}] {{ $sub->name }}</option>
                            @endforeach
                        </select>
                        @error('subject_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label">Kelas Sasaran <span class="text-rose-500">*</span></label>
                        <select name="class_id" required class="form-select">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" @selected(old('class_id') == $c->id)>{{ $c->name }} ({{ $c->academic_year }})</option>
                            @endforeach
                        </select>
                        @error('class_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endif

            <div>
                <label class="form-label">Petunjuk & Instruksi Pengerjaan</label>
                <textarea name="instructions" rows="3"
                          placeholder="Tuliskan petunjuk pengerjaan soal, aturan kejujuran, dan catatan penting untuk siswa..."
                          class="form-textarea">{{ old('instructions') }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="form-label">Waktu Mulai Akses <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="start_time"
                           value="{{ old('start_time', now()->format('Y-m-d\TH:i')) }}"
                           required class="form-input">
                </div>
                <div>
                    <label class="form-label">Waktu Selesai Akses <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="end_time"
                           value="{{ old('end_time', now()->addDays(7)->format('Y-m-d\TH:i')) }}"
                           required class="form-input">
                </div>
                <div>
                    <label class="form-label">Durasi (Menit) <span class="text-rose-500">*</span></label>
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes', 60) }}"
                           min="1" max="600" required class="form-input font-bold">
                    <p class="form-hint">Waktu pengerjaan setelah siswa mulai</p>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('guru.quizzes.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary" @disabled($academicSemester && $classSubjects->isEmpty())>
                    Simpan & Lanjutkan ke Input Soal
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
