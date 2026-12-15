@extends('layouts.app', ['title' => $quiz->title])

@section('content')
<div class="space-y-6">
    <!-- Top Header Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">
                        {{ $quiz->subject->code }} &bull; {{ $quiz->subject->name }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Kelas {{ $quiz->schoolClass->name }}
                    </span>
                    @if($quiz->status === 'published')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Status: Diterbitkan</span>
                    @elseif($quiz->status === 'closed')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">Status: Ditutup</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Status: Draf</span>
                    @endif
                </div>
                <h1 class="text-2xl font-bold text-slate-800">{{ $quiz->title }}</h1>
                <p class="text-xs text-slate-500 mt-1 max-w-3xl">
                    {{ $quiz->instructions ?: 'Tidak ada instruksi khusus.' }}
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                @if($quiz->status === 'draft')
                    <form action="{{ route('guru.quizzes.publish', $quiz) }}" method="POST" data-confirm="Terbitkan kuis ini? Siswa kelas {{ $quiz->schoolClass->name }} dapat mengaksesnya sesuai jadwal.">
                        @csrf
                        <button type="submit" class="btn btn-primary !rounded-xl !px-4 !py-2 !text-xs">
                            Terbitkan Kuis
                        </button>
                    </form>
                @elseif($quiz->status === 'published')
                    <form action="{{ route('guru.quizzes.close', $quiz) }}" method="POST" data-confirm="Tutup kuis ini? Siswa tidak akan dapat memulai pengerjaan baru.">
                        @csrf
                        <button type="submit" class="btn btn-danger !rounded-xl !px-4 !py-2 !text-xs">
                            Tutup Kuis
                        </button>
                    </form>
                @endif

                <a href="{{ route('guru.quizzes.attempts.index', $quiz) }}" class="btn btn-secondary !rounded-xl !px-4 !py-2 !text-xs">
                    Peserta ({{ $quiz->attempts_count }})
                </a>
                <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="btn btn-primary !rounded-xl !px-4 !py-2 !text-xs">
                    Rekap Nilai
                </a>
                <a href="{{ route('guru.quizzes.edit', $quiz) }}" class="btn btn-secondary !rounded-xl !px-3 !py-2 !text-xs">
                    Edit
                </a>
                @if($duplicateTargets->isNotEmpty())
                    <details class="relative">
                        <summary class="btn btn-secondary cursor-pointer list-none !rounded-xl !px-3 !py-2 !text-xs">Gandakan</summary>
                        <form action="{{ route('guru.quizzes.duplicate', $quiz) }}" method="POST" class="absolute right-0 z-20 mt-1 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                            @csrf
                            <label class="form-label !text-[10px]" for="duplicate-target">Penugasan kelas tujuan</label>
                            <select id="duplicate-target" name="class_subject_id" class="form-select !text-[11px]" required>
                                <option value="">Pilih kelas & mapel…</option>
                                @foreach($duplicateTargets as $target)
                                    <option value="{{ $target->id }}">
                                        {{ $target->classroom?->name }} — {{ $target->subject?->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-[10px] leading-relaxed text-slate-400">Soal dan pengaturan disalin. Kuis baru tersimpan sebagai draf.</p>
                            <button type="submit" class="btn btn-primary mt-2 w-full !py-1.5 !text-[11px]">Gandakan kuis</button>
                        </form>
                    </details>
                @endif
                <form action="{{ route('guru.quizzes.destroy', $quiz) }}" method="POST" data-confirm="Apakah Anda yakin ingin menghapus kuis ini beserta seluruh soal dan data pengerjaannya?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger !rounded-xl !px-3 !py-2 !text-xs">
                        Hapus
                    </button>
                </form>
            </div>
        </div>

        <!-- Info Highlights -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-6 border-t border-slate-100 text-xs">
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Waktu Mulai</span>
                <span class="font-bold text-slate-700">{{ $quiz->start_time->translatedFormat('d M Y, H:i') }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Waktu Selesai</span>
                <span class="font-bold text-slate-700">{{ $quiz->end_time->translatedFormat('d M Y, H:i') }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Durasi Ujian</span>
                <span class="font-bold text-slate-700">{{ $quiz->duration_minutes }} Menit</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Bobot Nilai</span>
                <span class="font-bold text-slate-700">PG: {{ $quiz->weight_mc }}% | Esai: {{ $quiz->weight_essay }}%</span>
            </div>
        </div>
    </div>

    @if($mcQuestions->isNotEmpty() && $essayQuestions->isNotEmpty())
    <!-- Pembagian Bobot Nilai -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6"
         x-data="quizWeightEditor"
         data-mc="{{ old('weight_mc', $quiz->weight_mc) }}"
         data-essay="{{ old('weight_essay', $quiz->weight_essay) }}">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5">
            <div class="min-w-0">
                <div class="flex items-start space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-800">Pembagian Bobot Nilai</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Atur persentase nilai PG dan esai. Bobot tiap soal dibagi otomatis mengikuti persentase ini. Total harus 100%.</p>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-2 text-[11px]">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 font-semibold">
                        PG {{ $quiz->weight_mc }}%
                        @if($mcQuestions->isNotEmpty())
                            &bull; {{ $mcQuestions->count() }} soal &times; &plusmn;{{ rtrim(rtrim(number_format($mcPerQuestion, 2, ',', '.'), '0'), ',') }} poin
                        @else
                            &bull; belum ada soal
                        @endif
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-200 text-purple-800 font-semibold">
                        Esai {{ $quiz->weight_essay }}%
                        @if($essayQuestions->isNotEmpty())
                            &bull; {{ $essayQuestions->count() }} soal &times; &plusmn;{{ rtrim(rtrim(number_format($essayPerQuestion, 2, ',', '.'), '0'), ',') }} poin
                        @else
                            &bull; belum ada soal
                        @endif
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 font-semibold">
                        Total {{ $quiz->weight_mc + $quiz->weight_essay }}%
                    </span>
                </div>
            </div>

            <form action="{{ route('guru.quizzes.weights', $quiz) }}" method="POST" class="flex flex-col sm:flex-row sm:items-end gap-2 flex-shrink-0">
                @csrf
                @method('PATCH')
                <div class="w-full sm:w-28">
                    <label for="weight_mc" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">PG (%)</label>
                    <input id="weight_mc" type="number" name="weight_mc" x-model="mc" @input="syncFromMc" min="0" max="100" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-bold focus:ring-2 focus:ring-emerald-500">
                </div>
                <div class="w-full sm:w-28">
                    <label for="weight_essay" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Esai (%)</label>
                    <input id="weight_essay" type="number" name="weight_essay" x-model="essay" @input="syncFromEssay" min="0" max="100" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-bold focus:ring-2 focus:ring-emerald-500">
                </div>
                <div class="pb-2 sm:pb-0 text-center sm:text-left">
                    <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total</span>
                    <span class="text-sm font-bold" :class="totalClass" x-text="totalLabel">100%</span>
                </div>
                <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                    Simpan Bobot
                </button>
            </form>
        </div>

        @error('weight_mc')
            <p class="mt-3 text-xs font-semibold text-rose-600">{{ $message }}</p>
        @enderror
    </div>
    @endif

    <!-- Pengaturan Ujian -->
    <div id="pengaturan" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 scroll-mt-24">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <h2 class="font-bold text-slate-800">Pengaturan Ujian</h2>
            </div>
            @if($quiz->status === 'draft')
                <button type="button" disabled aria-disabled="true" title="Terbitkan kuis terlebih dahulu untuk mengakses Live Monitoring"
                        class="btn w-full shrink-0 cursor-not-allowed bg-slate-200 text-slate-500 opacity-70 sm:w-auto">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    Live Monitoring
                </button>
            @else
                <a href="{{ route('guru.quizzes.live', $quiz) }}" class="btn w-full shrink-0 bg-[#17664e] text-white hover:bg-[#104a39] sm:w-auto">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    Live Monitoring
                </a>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
            <!-- Mode Ujian -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-sm text-slate-800">Mode Ujian</span>
                    @if($quiz->require_fullscreen)
                        <span class="badge badge-green uppercase tracking-wider">Close Book</span>
                    @else
                        <span class="badge badge-green uppercase tracking-wider">Open Book</span>
                    @endif
                </div>

                <div class="mt-3 flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-500">Ganti mode ujian</span>
                    <form action="{{ route('guru.quizzes.settings', $quiz) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="require_fullscreen" value="{{ $quiz->require_fullscreen ? 0 : 1 }}">
                        <button
                            type="submit"
                            aria-label="{{ $quiz->require_fullscreen ? 'Close Book. Ubah ke Open Book' : 'Open Book. Ubah ke Close Book' }}"
                            aria-pressed="{{ $quiz->require_fullscreen ? 'true' : 'false' }}"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition focus-visible:ring-4 focus-visible:ring-emerald-700/20 {{ $quiz->require_fullscreen ? 'bg-[#17664e]' : 'bg-slate-300' }}"
                        >
                            <span class="absolute left-0.5 h-5 w-5 rounded-full bg-white shadow transition {{ $quiz->require_fullscreen ? 'translate-x-5' : '' }}" aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Publikasi Nilai -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-sm text-slate-800">Nilai ke Siswa</span>
                    @if($quiz->show_result)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider">Langsung Tampil</span>
                    @else
                        <span class="badge badge-slate uppercase tracking-wider">Disembunyikan</span>
                    @endif
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-500">Atur publikasi nilai</span>
                    <form action="{{ route('guru.quizzes.settings', $quiz) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="show_result" value="{{ $quiz->show_result ? 0 : 1 }}">
                        <button
                            type="submit"
                            aria-label="{{ $quiz->show_result ? 'Sembunyikan Nilai' : 'Tampilkan Nilai' }}"
                            aria-pressed="{{ $quiz->show_result ? 'true' : 'false' }}"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition focus-visible:ring-4 focus-visible:ring-emerald-700/20 {{ $quiz->show_result ? 'bg-[#17664e]' : 'bg-slate-300' }}"
                        >
                            <span class="absolute left-0.5 h-5 w-5 rounded-full bg-white shadow transition {{ $quiz->show_result ? 'translate-x-5' : '' }}" aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Acak Soal -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-sm text-slate-800">Acak Urutan Soal</span>
                    @if($quiz->shuffle_questions)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider">Aktif</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700 uppercase tracking-wider">Nonaktif</span>
                    @endif
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-500">Atur urutan soal</span>
                    <form action="{{ route('guru.quizzes.settings', $quiz) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="shuffle_questions" value="{{ $quiz->shuffle_questions ? 0 : 1 }}">
                        <button
                            type="submit"
                            aria-label="{{ $quiz->shuffle_questions ? 'Nonaktifkan Acak' : 'Aktifkan Acak' }}"
                            aria-pressed="{{ $quiz->shuffle_questions ? 'true' : 'false' }}"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition focus-visible:ring-4 focus-visible:ring-emerald-700/20 {{ $quiz->shuffle_questions ? 'bg-[#17664e]' : 'bg-slate-300' }}"
                        >
                            <span class="absolute left-0.5 h-5 w-5 rounded-full bg-white shadow transition {{ $quiz->shuffle_questions ? 'translate-x-5' : '' }}" aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Acak Pilihan Jawaban -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-sm text-slate-800">Acak Pilihan Jawaban</span>
                    @if($quiz->shuffle_options)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider">Aktif</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700 uppercase tracking-wider">Nonaktif</span>
                    @endif
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-500">Atur urutan pilihan</span>
                    <form action="{{ route('guru.quizzes.settings', $quiz) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="shuffle_options" value="{{ $quiz->shuffle_options ? 0 : 1 }}">
                        <button
                            type="submit"
                            aria-label="{{ $quiz->shuffle_options ? 'Nonaktifkan Acak Pilihan Jawaban' : 'Aktifkan Acak Pilihan Jawaban' }}"
                            aria-pressed="{{ $quiz->shuffle_options ? 'true' : 'false' }}"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition focus-visible:ring-4 focus-visible:ring-emerald-700/20 {{ $quiz->shuffle_options ? 'bg-[#17664e]' : 'bg-slate-300' }}"
                        >
                            <span class="absolute left-0.5 h-5 w-5 rounded-full bg-white shadow transition {{ $quiz->shuffle_options ? 'translate-x-5' : '' }}" aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Batas Pelanggaran -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 md:col-span-2 {{ $quiz->require_fullscreen ? '' : 'opacity-70' }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-sm text-slate-800">Batas Pelanggaran</span>
                    @if(! $quiz->require_fullscreen)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600 uppercase tracking-wider">Hanya Close Book</span>
                    @elseif($quiz->max_violations > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 uppercase tracking-wider">Auto-submit {{ $quiz->max_violations }}x</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700 uppercase tracking-wider">Nonaktif</span>
                    @endif
                </div>

                <form action="{{ route('guru.quizzes.settings', $quiz) }}" method="POST" class="flex flex-wrap items-center gap-2 mt-3">
                    @csrf
                    @method('PATCH')
                    <input type="number" name="max_violations" min="0" max="100" value="{{ old('max_violations', $quiz->max_violations) }}"
                           @disabled(! $quiz->require_fullscreen)
                           class="w-24 px-3 py-2 rounded-xl border border-slate-300 text-sm font-bold focus:ring-2 focus:ring-emerald-500 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
                    <button type="submit"
                            @disabled(! $quiz->require_fullscreen)
                            class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shadow-sm transition disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed">
                        Simpan
                    </button>
                    <span class="text-[11px] text-slate-500">
                        @if($quiz->require_fullscreen)
                            Isi 0 untuk menonaktifkan auto-submit.
                        @else
                            Aktifkan Close Book untuk memakai auto-submit.
                        @endif
                    </span>
                </form>
            </div>
        </div>
    </div>

    @if($quiz->status === 'closed')
    @php
        $selectedType = old('type');
        if (! in_array($selectedType, ['remedial', 'susulan'], true)) {
            $selectedType = 'remedial';
        }
    @endphp

    <!-- Kode Ujian Susulan / Remedial -->
    <div
        id="remedial"
        class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 scroll-mt-24"
        x-data='{
            openModal: @json($errors->has('type') || $errors->has('duration_minutes')),
            selectedType: @json($selectedType),
            duration: @json(old('duration_minutes', 0)),
            openCreateModal() {
                this.openModal = true;
                this.$nextTick(() => {
                    if (this.$refs.durationMinutes) this.$refs.durationMinutes.focus();
                });
            }
        }'
    >
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="15" r="4"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m10.85 12.15 7.4-7.4a2.1 2.1 0 0 1 3 3l-7.4 7.4M17 7l2 2"/></svg>
                </div>
                <div class="min-w-0">
                    <h2 class="font-bold text-slate-800">Kode Ujian Susulan / Remedial</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Buat kode 6 digit agar siswa kelas {{ $quiz->schoolClass->name }} dapat mengerjakan kuis susulan atau remedial setelah kuis ditutup.
                        Setiap kode dapat dipakai satu kali oleh tiap siswa.
                    </p>
                </div>
            </div>

            @if($quiz->questions_count > 0)
                <div class="flex justify-end">
                    <button type="button" @click="openCreateModal()" class="btn btn-primary w-full shrink-0 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Buat kode
                    </button>
                </div>
            @endif
        </div>

        @if($quiz->questions_count === 0)
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800">
                Tambahkan butir soal terlebih dahulu sebelum membuat kode ujian susulan atau remedial.
            </div>
        @endif

        <!-- Modal Buat Kode -->
        <div
            x-show="openModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
                <!-- Backdrop -->
                <div
                    x-show="openModal"
                    x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
                    @click="openModal = false"
                ></div>

                <!-- Modal Panel -->
                <div
                    x-show="openModal"
                    x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-slate-100"
                >
                    <form action="{{ route('guru.quizzes.remedial-codes.store', $quiz) }}" method="POST">
                        @csrf
                        <input type="hidden" name="type" :value="selectedType">

                        <div class="p-6">
                            <!-- Header Modal -->
                            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#17664e] flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m10.85 12.15 7.4-7.4a2.1 2.1 0 0 1 3 3l-7.4 7.4M17 7l2 2"/></svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base font-bold text-slate-900">Buat Kode Akses Ujian</h3>
                                        <p class="text-xs text-slate-500">{{ $quiz->title }}</p>
                                    </div>
                                </div>
                                <button type="button" @click="openModal = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            <div class="mt-5 space-y-5">
                                <!-- Pilihan Jenis Kode -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">1. Pilih Peruntukan Kode</label>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <button
                                            type="button"
                                            @click="selectedType = 'remedial'"
                                            :class="selectedType === 'remedial' ? 'border-[#17664e] bg-[#17664e]/5 text-[#17664e] ring-2 ring-[#17664e]/20 font-bold' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
                                            class="flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all"
                                        >
                                            <span class="text-xs font-semibold">Remedial</span>
                                            <span class="text-[10px] text-slate-500 mt-0.5">Perbaikan nilai</span>
                                        </button>

                                        <button
                                            type="button"
                                            @click="selectedType = 'susulan'"
                                            :class="selectedType === 'susulan' ? 'border-[#17664e] bg-[#17664e]/5 text-[#17664e] ring-2 ring-[#17664e]/20 font-bold' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
                                            class="flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all"
                                        >
                                            <span class="text-xs font-semibold">Ujian Susulan</span>
                                            <span class="text-[10px] text-slate-500 mt-0.5">Siswa belum ujian</span>
                                        </button>
                                    </div>
                                    @error('type')
                                        <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Input Waktu / Masa Berlaku -->
                                <div>
                                    <label for="modal_duration_minutes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">2. Masa Berlaku Kode</label>
                                    <div class="relative">
                                        <input
                                            id="modal_duration_minutes"
                                            x-ref="durationMinutes"
                                            value="{{ old('duration_minutes', 0) }}"
                                            name="duration_minutes"
                                            type="number"
                                            step="1"
                                            min="1"
                                            max="4320"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            x-model="duration"
                                            required
                                            aria-describedby="duration-help"
                                            class="form-input duration-with-unit text-sm"
                                            placeholder="Contoh: 120"
                                        >
                                        <span class="input-unit pointer-events-none absolute inset-y-0 right-0 flex items-center text-xs font-semibold text-slate-400">menit</span>
                                    </div>
                                    <p id="duration-help" class="mt-2 text-[11px] leading-relaxed text-slate-500">
                                        Masukkan masa berlaku dalam menit (1–4320). Maksimal 4320 menit (72 jam / 3 hari).
                                        Setelah waktu habis, kode otomatis kedaluwarsa.
                                    </p>
                                    @error('duration_minutes')
                                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Modal Footer -->
                        <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-2.5 rounded-b-2xl border-t border-slate-100">
                            <button type="button" @click="openModal = false" class="btn btn-secondary !text-xs !py-2">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-primary !text-xs !py-2">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                Generate Kode
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if($remedialCodes->isNotEmpty())
            <div class="mt-6">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Riwayat kode</p>
                    <p class="text-[10px] text-slate-400">Kode aktif: {{ $remedialCodes->filter(fn ($code) => $code->isUsable())->count() }}</p>
                </div>
                <div class="mt-2 space-y-2">
                    @foreach($remedialCodes as $remedialCode)
                        @php $usable = $remedialCode->isUsable(); @endphp
                        <div class="flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between {{ $usable ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-2xl font-black tracking-[0.35em] {{ $usable ? 'text-[#143e32]' : 'text-slate-400' }}">{{ $remedialCode->code }}</span>

                                    @php
                                        $typeBadge = match($remedialCode->type) {
                                            'remedial' => ['label' => 'Remedial', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                                            'susulan' => ['label' => 'Ujian Susulan', 'class' => 'bg-sky-100 text-sky-800 border-sky-200'],
                                            default => ['label' => 'Remedial & Susulan', 'class' => 'bg-purple-100 text-purple-800 border-purple-200'],
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $typeBadge['class'] }}">
                                        {{ $typeBadge['label'] }}
                                    </span>

                                    @if($usable)
                                        <span class="badge badge-green">Aktif</span>
                                    @elseif(! $remedialCode->is_active)
                                        <span class="badge badge-slate">Nonaktif</span>
                                    @else
                                        <span class="badge badge-amber">Kedaluwarsa</span>
                                    @endif
                                </div>
                                <p class="mt-1.5 text-[11px] text-slate-500">
                                    Dibuat {{ $remedialCode->created_at->translatedFormat('d M Y, H:i') }}
                                    &bull; Berlaku sampai {{ $remedialCode->expires_at?->translatedFormat('d M Y, H:i') ?? 'tanpa batas' }}
                                    &bull; {{ $remedialCode->attempts_count }} siswa memakai
                                </p>
                            </div>
                            @if($remedialCode->is_active)
                                <form action="{{ route('guru.remedial-codes.deactivate', $remedialCode) }}" method="POST" class="shrink-0" data-confirm="Nonaktifkan kode {{ $remedialCode->code }}? Siswa tidak dapat memakainya lagi.">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary !rounded-lg !px-3 !py-1.5 !text-[11px]">
                                        Nonaktifkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    @endif

    <!-- Questions Management Header -->
    <div id="questions" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Daftar Butir Soal ({{ $quiz->questions_count }})</h2>
            <p class="text-xs text-slate-500">Soal akan diacak urutannya menggunakan algoritma Fisher-Yates per attempt siswa.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(! $quiz->questions->isEmpty())
                <a href="{{ route('guru.quizzes.questions.bulk-edit', $quiz) }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Semua Soal</span>
                </a>
            @endif
            <a href="{{ route('guru.quizzes.questions.bank', $quiz) }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-white border border-emerald-300 hover:bg-emerald-50 text-emerald-700 rounded-xl text-xs font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                <span>Dari Bank Soal</span>
            </a>
            <a href="{{ route('guru.quizzes.questions.import', $quiz) }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-white border border-emerald-300 hover:bg-emerald-50 text-emerald-700 rounded-xl text-xs font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                <span>Import Word</span>
            </a>
            <a href="{{ route('guru.quizzes.questions.create', $quiz) }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Soal</span>
            </a>
        </div>
    </div>

    @if($quiz->questions->isEmpty())
        <div class="bg-white rounded-2xl p-12 text-center border border-slate-200">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h3 class="font-bold text-slate-800 text-sm">Belum Ada Soal</h3>
            <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1 mb-4">Kuis ini belum memiliki soal pilihan ganda maupun esai. Tambahkan butir soal sebelum menerbitkan kuis.</p>
            <p class="mt-4 text-xs text-slate-500">Gunakan tombol <span class="font-semibold text-[#17664e]">Dari Bank Soal</span>, <span class="font-semibold text-[#17664e]">Tambah Soal</span>, atau <span class="font-semibold text-[#17664e]">Import Word</span> di atas untuk memulai.</p>
        </div>
    @else
        <!-- Questions List -->
        <div class="space-y-4">
            @foreach($quiz->questions as $index => $q)
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">
                            {{ $index + 1 }}
                        </span>
                        @if($q->isMultipleChoice())
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">
                                Pilihan Ganda
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-purple-100 text-purple-800 uppercase tracking-wider">
                                Esai
                            </span>
                        @endif
                        <span class="text-xs text-slate-400">&bull;</span>
                        <span class="text-xs font-bold text-slate-600">Bobot Poin: {{ $q->score_weight }}</span>
                    </div>

                    <div class="flex items-center space-x-2">
                        <a href="{{ route('guru.questions.edit', $q) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-emerald-200 text-emerald-700 hover:bg-emerald-50 text-xs font-bold transition">Edit</a>
                        <form action="{{ route('guru.questions.destroy', $q) }}" method="POST" class="inline-block" data-confirm="Hapus butir soal nomor {{ $index + 1 }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold transition">Hapus</button>
                        </form>
                    </div>
                </div>

                <div class="mt-3 text-sm text-slate-800 leading-relaxed font-medium">
                    {!! nl2br(e($q->question_text)) !!}
                </div>

                @if($q->image_path)
                    <div class="mt-3">
                        <img src="{{ asset('storage/' . $q->image_path) }}" alt="Gambar Soal" class="max-h-60 rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm object-contain">
                    </div>
                @endif

                @if($q->isMultipleChoice())
                    <!-- Opsi Jawaban -->
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        @foreach($q->options as $opt)
                        <div class="p-2.5 rounded-xl border {{ $opt->is_correct ? 'bg-emerald-50/80 border-emerald-300 text-emerald-950 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-700' }} flex items-start space-x-2">
                            <span class="w-5 h-5 rounded flex items-center justify-center flex-shrink-0 {{ $opt->is_correct ? 'bg-emerald-600 text-white font-bold' : 'bg-slate-200 text-slate-600 font-bold' }}">
                                {{ $opt->option_label }}
                            </span>
                            <div class="flex-1 mt-0.5">
                                {{ $opt->option_text }}
                                @if($opt->is_correct)
                                    <span class="ml-1 text-[10px] font-bold text-emerald-700 uppercase">(Kunci Benar)</span>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <!-- Kriteria Penilaian Esai -->
                    @if($q->grading_guidelines)
                        <div class="mt-3 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs text-slate-600">
                            <span class="font-bold text-slate-700 block mb-0.5">Panduan & Kriteria Penilaian:</span>
                            {{ $q->grading_guidelines }}
                        </div>
                    @endif
                @endif
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

