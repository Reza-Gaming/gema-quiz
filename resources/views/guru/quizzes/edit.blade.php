@extends('layouts.app', ['title' => 'Edit Kuis'])

@section('content')
<div class="mx-auto max-w-3xl space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-header-title">Edit Pengaturan Kuis</h1>
            <p class="page-header-desc">Perbarui jadwal, kelas sasaran, atau durasi ujian.</p>
        </div>
    </div>

    <div class="card p-6 sm:p-8">
        <form action="{{ route('guru.quizzes.update', $quiz) }}" method="POST" class="space-y-5">
            @csrf @method('PUT')

            <div>
                <label class="form-label">Judul Kuis / Ujian <span class="text-rose-500">*</span></label>
                <input type="text" name="title" value="{{ old('title', $quiz->title) }}" required
                       class="form-input font-semibold">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label">Mata Pelajaran <span class="text-rose-500">*</span></label>
                    <select name="subject_id" required class="form-select">
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}" {{ old('subject_id', $quiz->subject_id) == $sub->id ? 'selected' : '' }}>
                                [{{ $sub->code }}] {{ $sub->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Kelas Sasaran <span class="text-rose-500">*</span></label>
                    <select name="class_id" required class="form-select">
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ old('class_id', $quiz->class_id) == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->academic_year }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="form-label">Petunjuk & Instruksi Pengerjaan</label>
                <textarea name="instructions" rows="3" class="form-textarea">{{ old('instructions', $quiz->instructions) }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="form-label">Waktu Mulai Akses <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="start_time"
                           value="{{ old('start_time', $quiz->start_time->format('Y-m-d\TH:i')) }}"
                           required class="form-input">
                </div>
                <div>
                    <label class="form-label">Waktu Selesai Akses <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="end_time"
                           value="{{ old('end_time', $quiz->end_time->format('Y-m-d\TH:i')) }}"
                           required class="form-input">
                </div>
                <div>
                    <label class="form-label">Durasi (Menit) <span class="text-rose-500">*</span></label>
                    <input type="number" name="duration_minutes"
                           value="{{ old('duration_minutes', $quiz->duration_minutes) }}"
                           min="1" max="600" required class="form-input font-bold">
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('guru.quizzes.show', $quiz) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
