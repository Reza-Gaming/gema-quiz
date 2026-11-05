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
                    <form action="{{ route('guru.quizzes.publish', $quiz) }}" method="POST" onsubmit="return confirm('Terbitkan kuis ini? Siswa kelas {{ $quiz->schoolClass->name }} dapat mengaksesnya sesuai jadwal.')">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                            Terbitkan Kuis
                        </button>
                    </form>
                @elseif($quiz->status === 'published')
                    <form action="{{ route('guru.quizzes.close', $quiz) }}" method="POST" onsubmit="return confirm('Tutup kuis ini? Siswa tidak akan dapat memulai pengerjaan baru.')">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                            Tutup Kuis
                        </button>
                    </form>
                @endif

                <a href="{{ route('guru.quizzes.attempts.index', $quiz) }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shadow-sm transition">
                    Peserta ({{ $quiz->attempts_count }})
                </a>
                <a href="{{ route('guru.quizzes.recap', $quiz) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                    Rekap Nilai
                </a>
                <a href="{{ route('guru.quizzes.edit', $quiz) }}" class="px-3 py-2 border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition">
                    Edit
                </a>
                <form action="{{ route('guru.quizzes.destroy', $quiz) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kuis ini beserta seluruh soal dan data pengerjaannya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-2 border border-rose-300 hover:bg-rose-50 text-rose-600 rounded-xl text-xs font-bold transition">
                        Hapus
                    </button>
                </form>
            </div>
        </div>

        <!-- Info Highlights -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-6 border-t border-slate-100 text-xs">
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Waktu Mulai</span>
                <span class="font-bold text-slate-700">{{ $quiz->start_time->format('d M Y, H:i') }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-semibold uppercase text-[10px]">Waktu Selesai</span>
                <span class="font-bold text-slate-700">{{ $quiz->end_time->format('d M Y, H:i') }}</span>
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

    <!-- Questions Management Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Daftar Butir Soal ({{ $quiz->questions_count }})</h2>
            <p class="text-xs text-slate-500">Soal akan diacak urutannya menggunakan algoritma Fisher-Yates per attempt siswa.</p>
        </div>
        <a href="{{ route('guru.quizzes.questions.create', $quiz) }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Tambah Soal</span>
        </a>
    </div>

    @if($quiz->questions->isEmpty())
        <div class="bg-white rounded-2xl p-12 text-center border border-slate-200">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h3 class="font-bold text-slate-800 text-sm">Belum Ada Soal</h3>
            <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1 mb-4">Kuis ini belum memiliki soal pilihan ganda maupun esai. Tambahkan butir soal sebelum menerbitkan kuis.</p>
            <a href="{{ route('guru.quizzes.questions.create', $quiz) }}" class="inline-block px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm">
                + Tambah Soal Pertama
            </a>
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
                        <a href="{{ route('guru.questions.edit', $q) }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800">Edit</a>
                        <form action="{{ route('guru.questions.destroy', $q) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus butir soal nomor {{ $index + 1 }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
                        </form>
                    </div>
                </div>

                <div class="mt-3 text-sm text-slate-800 leading-relaxed font-medium">
                    {!! nl2br(e($q->question_text)) !!}
                </div>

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

