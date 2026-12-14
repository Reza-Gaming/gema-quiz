@extends('layouts.quiz', ['title' => 'Ujian Berlangsung: ' . $attempt->quiz->title])

@section('content')
<div x-data="quizExamApp" x-init="initApp()" class="min-h-screen flex flex-col relative">

    <!-- Top Sticky Exam Bar -->
    <header class="sticky top-0 z-30 border-b border-slate-100 bg-white text-slate-800 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex min-h-[68px] items-center justify-between gap-3 py-2">
                <!-- Quiz Title & Info -->
                <div class="flex items-center space-x-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf4eb] ring-1 ring-[#dce9dd]">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo SMKS GEMA BANGSA" class="h-7 w-7 object-contain">
                    </div>
                    <div>
                        <h1 class="text-base font-extrabold leading-tight text-[#17664e]">GemaQuiz</h1>
                        <span class="text-[10px] text-slate-400">SMKS GEMA BANGSA / Ruang kuis</span>
                    </div>
                </div>

                <!-- Center/Right: Fullscreen Badge, Timer & Status & Submit -->
                <div class="flex items-center space-x-3 sm:space-x-5">
                    <!-- Fullscreen Indicator Status -->
                    <div x-show="requireFullscreen" class="hidden md:flex items-center space-x-1.5 px-3 py-1 rounded-xl text-xs font-semibold"
                         :class="isInFullscreen ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200 animate-pulse'">
                        <span class="w-2 h-2 rounded-full" :class="isInFullscreen ? 'bg-emerald-400' : 'bg-rose-500'"></span>
                        <span x-text="isInFullscreen ? 'Fullscreen Aktif' : 'Fullscreen Mati!'"></span>
                    </div>

                    <!-- Open Book Indicator -->
                    <div x-show="!requireFullscreen" class="hidden items-center space-x-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 md:flex">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span>Open Book</span>
                    </div>

                    <!-- Autosave Indicator -->
                    <div class="hidden sm:flex items-center space-x-1.5 text-xs text-slate-400">
                        <span class="w-2 h-2 rounded-full" :class="saveStatus === 'saved' ? 'bg-emerald-400' : (saveStatus === 'saving' ? 'bg-amber-400 animate-pulse' : (saveStatus === 'offline' ? 'bg-slate-400' : 'bg-rose-400'))"></span>
                        <span x-text="saveStatus === 'saved' ? 'Tersimpan' : (saveStatus === 'saving' ? 'Menyimpan...' : (saveStatus === 'offline' ? 'Offline' : 'Gagal'))"></span>
                    </div>

                    <!-- Countdown Timer -->
                    <div class="px-3 sm:px-4 py-1.5 rounded-xl font-mono text-xs sm:text-sm font-bold flex items-center space-x-1"
                         :class="remainingSeconds < 300 ? 'bg-rose-600/90 text-white animate-pulse' : 'bg-[#17664e] text-lime-200 border border-[#17664e]'">
                        <svg class="mr-1 h-4 w-4 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="formatTimer(remainingSeconds)">00:00:00</span>
                    </div>

                </div>
            </div>
        </div>
    </header>

    <!-- Indikator offline -->
    <div x-show="!isOnline" x-cloak role="status" class="border-b border-amber-200 bg-amber-50 px-4 py-2 text-center text-[11px] font-semibold text-amber-800">
        Koneksi internet terputus. Jawaban disimpan sementara di perangkat dan akan dikirim otomatis saat online kembali.
    </div>

    <!-- Main Workspace -->
    <div class="mx-auto grid w-full max-w-7xl flex-1 grid-cols-1 gap-5 p-4 sm:p-6 lg:grid-cols-4 lg:gap-6 lg:p-8">

        <div class="flex flex-col gap-2 lg:col-span-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('siswa.dashboard') }}" class="text-[10px] font-semibold text-slate-500 hover:text-[#17664e]">← Kembali ke dashboard</a>
                <h2 class="mt-2 text-xl font-bold tracking-tight text-[#143e32] sm:text-2xl">{{ $attempt->quiz->title }}</h2>
                <p class="mt-1 text-[10px] text-slate-500">
                    {{ $attempt->quiz->subject->name }} • {{ $attempt->quiz->teacher->name }} • {{ $attemptQuestions->count() }} soal • {{ $attempt->quiz->duration_minutes }} menit
                </p>
            </div>
            <span class="text-[10px] font-medium text-slate-400">{{ Auth::user()->name }} • {{ Auth::user()->username }}</span>
        </div>

        <!-- Question Content Pane (Cols 1-3) -->
        <div class="lg:col-span-3 space-y-4">
            <template x-for="(qItem, index) in questions" :key="qItem.question_id">
                <div x-show="currentIndex === index" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">

                    <!-- Question Header -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold text-sm">
                                Soal <span x-text="qItem.type === 'multiple_choice' ? 'PG' : 'Esai'"></span> No. <span x-text="qItem.type_no"></span>
                            </span>
                            <span class="text-xs text-slate-400">dari <span x-text="qItem.type_total"></span> soal</span>
                        </div>

                        <div>
                            <span x-show="qItem.type === 'multiple_choice'" class="px-2.5 py-1 rounded-md text-xs font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">
                                Pilihan Ganda
                            </span>
                            <span x-show="qItem.type === 'essay'" class="px-2.5 py-1 rounded-md text-xs font-bold bg-purple-100 text-purple-800 uppercase tracking-wider">
                                Esai
                            </span>
                        </div>
                    </div>

                    <!-- Question Text -->
                    <div class="text-base sm:text-lg text-slate-800 font-medium leading-relaxed whitespace-pre-wrap select-none" x-text="qItem.question_text"></div>

                    <!-- Question Image (Diagram / Rumus / Gambar Pendukung) -->
                    <template x-if="qItem.image_url">
                        <div class="pt-2">
                            <img :src="qItem.image_url" alt="Gambar Soal" class="max-h-72 max-w-full rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm object-contain select-none pointer-events-none">
                        </div>
                    </template>

                    <!-- Multiple Choice Options -->
                    <template x-if="qItem.type === 'multiple_choice'">
                        <div class="space-y-3 pt-2">
                            <template x-for="opt in qItem.options" :key="opt.id">
                                <label class="flex items-start space-x-3 p-4 rounded-xl border-2 cursor-pointer transition select-none"
                                       :class="answers[qItem.question_id]?.selected_option_id == opt.id ? 'bg-emerald-50 border-emerald-500 shadow-sm' : 'bg-white border-slate-200 hover:border-slate-300'">
                                    <input type="radio"
                                           :name="'mc_question_' + qItem.question_id"
                                           :value="opt.id"
                                           :checked="answers[qItem.question_id]?.selected_option_id == opt.id"
                                           @change="selectOption(qItem.question_id, opt.id)"
                                           class="mt-1 w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                                    <span class="w-6 h-6 rounded flex items-center justify-center font-bold text-xs flex-shrink-0"
                                          :class="answers[qItem.question_id]?.selected_option_id == opt.id ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700'"
                                          x-text="opt.option_label"></span>
                                    <span class="text-sm text-slate-800 leading-normal flex-1" x-text="opt.option_text"></span>
                                </label>
                            </template>
                        </div>
                    </template>

                    <!-- Essay Input Field -->
                    <template x-if="qItem.type === 'essay'">
                        <div class="pt-2 space-y-2">
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider">
                                Tulis Jawaban Esai Anda:
                            </label>
                            <textarea rows="6"
                                      placeholder="Ketik jawaban esai dengan jelas di sini..."
                                      x-model="answers[qItem.question_id].essay_answer"
                                      @blur="saveEssayAnswer(qItem.question_id)"
                                      class="w-full p-4 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 leading-relaxed font-mono"></textarea>
                            <span class="text-[11px] text-slate-400 block">Jawaban esai otomatis tersimpan saat Anda berpindah soal atau klik di luar area teks.</span>
                        </div>
                    </template>

                    <!-- Navigation Prev / Next Buttons -->
                    <div class="flex items-center justify-between pt-6 border-t border-slate-100">
                        <button type="button"
                                @click="prevQuestion"
                                :disabled="currentIndex === 0"
                                class="px-4 py-2 border border-slate-300 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed transition">
                            &larr; Soal Sebelumnya
                        </button>

                        <button type="button"
                                @click="nextQuestion"
                                :disabled="currentIndex === questions.length - 1"
                                class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold disabled:opacity-30 disabled:cursor-not-allowed transition">
                            Soal Selanjutnya &rarr;
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <!-- Question Grid Navigator (Col 4) -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 sticky top-24 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-800 text-sm">Nomor Soal</h3>
                    <span class="text-xs text-slate-500 font-semibold">
                        <span class="text-emerald-600 font-bold" x-text="answeredCount()"></span>/<span x-text="questions.length"></span> Terjawab
                    </span>
                </div>

                <!-- Number Grid - dipisah per jenis soal -->
                <div class="space-y-4">
                    <!-- Pilihan Ganda -->
                    <div x-show="mcQuestions.length > 0" x-cloak class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Pilihan Ganda</span>
                            <span class="text-[11px] text-slate-400 font-semibold">
                                <span x-text="answeredCountInType('multiple_choice')"></span>/<span x-text="mcQuestions.length"></span>
                            </span>
                        </div>
                        <div class="grid grid-cols-5 gap-2">
                            <template x-for="qItem in mcQuestions" :key="'mc-' + qItem.question_id">
                                <button type="button"
                                        @click="goToQuestionById(qItem.question_id)"
                                        class="h-10 rounded-xl font-bold text-xs transition flex items-center justify-center border"
                                        :class="[
                                            isCurrent(qItem) ? 'ring-2 ring-[#17664e] border-transparent shadow' : '',
                                            isMarked(qItem.question_id) ? 'bg-yellow-100 text-yellow-800 border-yellow-400' : (isAnswered(qItem.question_id) ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border-slate-200')
                                        ]">
                                    <span x-text="qItem.type_no"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Esai -->
                    <div x-show="essayQuestions.length > 0" x-cloak class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700">Esai</span>
                            <span class="text-[11px] text-slate-400 font-semibold">
                                <span x-text="answeredCountInType('essay')"></span>/<span x-text="essayQuestions.length"></span>
                            </span>
                        </div>
                        <div class="grid grid-cols-5 gap-2">
                            <template x-for="qItem in essayQuestions" :key="'essay-' + qItem.question_id">
                                <button type="button"
                                        @click="goToQuestionById(qItem.question_id)"
                                        class="h-10 rounded-xl font-bold text-xs transition flex items-center justify-center border"
                                        :class="[
                                            isCurrent(qItem) ? 'ring-2 ring-[#17664e] border-transparent shadow' : '',
                                            isMarked(qItem.question_id) ? 'bg-yellow-100 text-yellow-800 border-yellow-400' : (isAnswered(qItem.question_id) ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border-slate-200')
                                        ]">
                                    <span x-text="qItem.type_no"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Tombol Tandai Soal -->
                <div class="pt-1">
                    <button type="button"
                            @click="toggleMarkCurrent()"
                            class="w-full flex items-center justify-center space-x-2 py-2.5 rounded-xl border text-xs font-bold transition"
                            :class="isCurrentMarked() ? 'bg-[#17664e] border-[#17664e] text-white hover:bg-[#104a39]' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-4-7 4V5z"/></svg>
                        <span x-text="isCurrentMarked() ? 'Hapus Tanda Soal Ini' : 'Tandai Soal Ini (Tidak Yakin)'"></span>
                    </button>
                </div>

                <div class="pt-2">
                    <button type="button" @click="showConfirmModal = true" class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl shadow-sm transition">
                        Kumpulkan Ujian
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. INITIAL FULLSCREEN ENTRANCE MODAL -->
    <div x-show="requireFullscreen && !hasEnteredFullscreenOnce" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md">
        <div class="bg-white rounded-3xl max-w-lg w-full p-8 shadow-2xl text-center space-y-6">
            <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto shadow-inner">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
            </div>

            <div>
                <h2 class="text-2xl font-bold text-slate-800">Ujian Wajib Mode Layar Penuh</h2>
                <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                    Sesuai peraturan evaluasi SMKS GEMA BANGSA, Anda diwajibkan mengaktifkan mode layar penuh (<strong>Fullscreen</strong>) selama ujian berlangsung.
                </p>
            </div>

            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-left text-xs text-amber-900 space-y-2">
                <div class="font-bold flex items-center space-x-1.5 text-amber-950">
                    <svg class="w-4 h-4 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>Sistem Pengawasan Terhubung Langsung (Live)</span>
                </div>
                <p class="text-[11px] text-amber-800/90 leading-normal">
                    Tetap berada di halaman ujian dan gunakan mode layar penuh sampai ujian selesai. Guru dapat memantau sesi ujian secara langsung.
                </p>
            </div>

            <button type="button"
                    @click="requestFullscreenMode()"
                    class="w-full py-3.5 px-6 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-2xl shadow-lg hover:shadow-xl text-sm transition transform hover:-translate-y-0.5 flex items-center justify-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                <span>Aktifkan Fullscreen & Mulai Ujian</span>
            </button>
        </div>
    </div>

    <!-- 2. FULLSCREEN EXIT BLOCKING OVERLAY -->
    <div x-show="requireFullscreen && hasEnteredFullscreenOnce && !isInFullscreen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-rose-950/90 backdrop-blur-md">
        <div class="bg-white rounded-3xl max-w-lg w-full p-8 shadow-2xl text-center space-y-6 border-4 border-rose-500 animate-bounce-short">
            <div class="w-16 h-16 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto shadow-inner">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>

            <div>
                <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-rose-100 text-rose-800 mb-2">
                    Ujian Dijeda
                </span>
                <h2 class="text-2xl font-black text-rose-600">Mode Layar Penuh Diperlukan</h2>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                    Aktifkan kembali mode layar penuh untuk melanjutkan ujian.
                </p>
            </div>

            <button type="button"
                    @click="requestFullscreenMode()"
                    class="w-full py-3.5 px-6 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-2xl shadow-lg hover:shadow-xl text-sm transition transform hover:-translate-y-0.5 flex items-center justify-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                <span>Kembali Masuk Mode Fullscreen</span>
            </button>
        </div>
    </div>

    <!-- 3. CONFIRM SUBMIT MODAL -->
    <div x-show="showConfirmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <h3 class="text-lg font-bold text-slate-800">Konfirmasi Pengumpulan Ujian</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Apakah Anda yakin ingin mengumpulkan lembar jawaban kuis ini? Setelah dikumpulkan, Anda <strong>tidak dapat lagi mengubah jawaban</strong>.
            </p>

            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs flex justify-between">
                <span>Soal Terjawab:</span>
                <span class="font-bold text-emerald-700"><span x-text="answeredCount()"></span> dari <span x-text="questions.length"></span></span>
            </div>

            <div x-show="answeredCount() < questions.length" class="text-xs text-rose-600 bg-rose-50 p-2.5 rounded-lg font-semibold">
                Perhatian: Masih ada <span x-text="questions.length - answeredCount()"></span> butir soal yang belum dijawab!
            </div>

            <div x-show="saveStatus === 'error' || saveStatus === 'offline'" x-cloak role="alert" class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-700">
                <span x-show="saveStatus === 'offline'">Koneksi terputus. Jawaban disimpan di perangkat dan akan dikirim otomatis saat online. Jangan tutup halaman ini.</span>
                <span x-show="saveStatus === 'error'">Sebagian jawaban gagal disimpan. Periksa koneksi internet lalu coba kumpulkan kembali.</span>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" @click="showConfirmModal = false" class="px-4 py-2 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50">
                    Periksa Kembali
                </button>
                <form action="{{ route('siswa.attempts.submit', $attempt) }}" method="POST" id="submitExamForm">
                    @csrf
                    <button type="button" @click="submitExam()"
                            :disabled="isSubmitting"
                            class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition disabled:opacity-60 disabled:cursor-wait">
                        <span x-show="!isSubmitting">Ya, Kumpulkan Jawaban</span>
                        <span x-show="isSubmitting" x-cloak>Menyimpan jawaban...</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
function quizExamApp() {
    return {
        remainingSeconds: {{ $remainingSeconds }},
        currentIndex: 0,
        showConfirmModal: false,
        saveStatus: 'saved', // 'saved', 'saving', 'error', 'offline'
        isOnline: navigator.onLine,
        isIosFullscreenFallback: false,
        isSubmitting: false,
        isInFullscreen: false,
        hasEnteredFullscreenOnce: false,
        lastViolationTime: 0,
        violationCount: {{ $attempt->violation_count ?? 0 }},
        requireFullscreen: @json($requireFullscreen),
        maxViolations: {{ $maxViolations }},

        get mcQuestions() {
            return this.questions.filter(q => q.type === 'multiple_choice');
        },

        get essayQuestions() {
            return this.questions.filter(q => q.type === 'essay');
        },

        questions: [
            @php
                $mcTotal = $attemptQuestions->filter(fn ($aq) => $aq->question->isMultipleChoice())->count();
                $essayTotal = $attemptQuestions->count() - $mcTotal;
                $mcNo = 0;
                $essayNo = 0;
            @endphp
            @foreach($attemptQuestions as $aq)
            @php
                if ($aq->question->isMultipleChoice()) {
                    $mcNo++;
                    $typeNo = $mcNo;
                    $typeTotal = $mcTotal;
                } else {
                    $essayNo++;
                    $typeNo = $essayNo;
                    $typeTotal = $essayTotal;
                }
            @endphp
            {
                question_id: {{ $aq->question_id }},
                type: '{{ $aq->question->type }}',
                type_no: {{ $typeNo }},
                type_total: {{ $typeTotal }},
                question_text: @json($aq->question->question_text),
                image_url: @json($aq->question->image_path ? asset('storage/' . $aq->question->image_path) : null),
                options: [
                    @if($aq->question->isMultipleChoice())
                        @php $questionOptions = $displayOptions[$aq->question_id] ?? $aq->question->options; @endphp
                        @foreach($questionOptions as $optIndex => $opt)
                        {
                            id: {{ $opt->id }},
                            option_label: '{{ chr(65 + $optIndex) }}',
                            option_text: @json($opt->option_text)
                        },
                        @endforeach
                    @endif
                ]
            },
            @endforeach
        ],

        answers: {
            @foreach($attemptQuestions as $aq)
            {{ $aq->question_id }}: {
                selected_option_id: {{ $savedAnswers->get($aq->question_id)?->selected_option_id ?? 'null' }},
                essay_answer: @json($savedAnswers->get($aq->question_id)?->essay_answer ?? '')
            },
            @endforeach
        },

        // Penanda soal yang jawabannya masih diragukan (kuning di daftar nomor).
        marked: {},

        initApp() {
            this.restoreMarks();
            this.initTimer();
            this.setupConnectivityListeners();

            if (this.requireFullscreen) {
                this.isIosFullscreenFallback = this.detectIosWithoutFullscreen();

                if (this.isIosFullscreenFallback) {
                    // iPhone/iPad tidak mendukung Fullscreen API pada elemen biasa.
                    // Jangan blokir ujian; pantau perpindahan tab saja.
                    this.isInFullscreen = true;
                    this.hasEnteredFullscreenOnce = true;
                    this.setupFocusListeners();
                } else {
                    this.setupFullscreenListeners();
                }
            }

            this.setupHeartbeat();
        },

        detectIosWithoutFullscreen() {
            const ua = window.navigator.userAgent || '';
            const isIos = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            const supportsFullscreen = !!(document.documentElement.requestFullscreen || document.documentElement.webkitRequestFullscreen || document.documentElement.msRequestFullscreen);

            return isIos && !supportsFullscreen;
        },

        setupConnectivityListeners() {
            window.addEventListener('online', () => {
                this.isOnline = true;
                this.flushPendingSaves();
            });

            window.addEventListener('offline', () => {
                this.isOnline = false;
                if (this.saveStatus !== 'error') {
                    this.saveStatus = 'offline';
                }
            });

            if (navigator.onLine) {
                this.flushPendingSaves();
            }
        },

        markStorageKey() {
            return 'quiz_marks_attempt_{{ $attempt->id }}';
        },

        restoreMarks() {
            try {
                this.marked = JSON.parse(localStorage.getItem(this.markStorageKey()) || '{}');
            } catch (e) {
                this.marked = {};
            }
        },

        persistMarks() {
            try {
                localStorage.setItem(this.markStorageKey(), JSON.stringify(this.marked));
            } catch (e) {
                // localStorage tidak tersedia; tanda tetap berlaku selama halaman terbuka.
            }
        },

        initTimer() {
            const timerInterval = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(timerInterval);
                    this.submitExam();
                }
            }, 1000);
        },

        /**
         * Kirim seluruh jawaban terakhir (termasuk esai yang belum blur) sebelum form dikirim.
         * Ini mencegah jawaban terakhir hilang saat auto-submit timer berjalan.
         */
        async persistAllAnswers() {
            const requests = [];

            for (const q of this.questions) {
                const ans = this.answers[q.question_id];
                if (!ans) continue;

                if (q.type === 'multiple_choice') {
                    if (ans.selected_option_id !== null && ans.selected_option_id !== undefined) {
                        requests.push(this.sendSaveRequest(q.question_id, ans.selected_option_id, null));
                    }
                } else {
                    requests.push(this.sendSaveRequest(q.question_id, null, ans.essay_answer || ''));
                }
            }

            const results = await Promise.all(requests);
            const saved = results.every(Boolean);
            this.saveStatus = saved ? 'saved' : 'error';

            return saved;
        },

        async submitExam() {
            if (this.isSubmitting) {
                return;
            }

            this.isSubmitting = true;
            this.showConfirmModal = false;

            const answersSaved = await this.persistAllAnswers();

            if (!answersSaved) {
                this.isSubmitting = false;
                this.showConfirmModal = true;
                return;
            }

            document.getElementById('submitExamForm').submit();
        },

        setupFullscreenListeners() {
            // Cek kondisi fullscreen saat awal render
            if (document.fullscreenElement) {
                this.isInFullscreen = true;
                this.hasEnteredFullscreenOnce = true;
            }

            // Tangani event fullscreenchange (termasuk tombol ESC atau F11)
            document.addEventListener('fullscreenchange', () => {
                const isNowFullscreen = !!document.fullscreenElement;
                this.isInFullscreen = isNowFullscreen;

                if (!isNowFullscreen && this.hasEnteredFullscreenOnce) {
                    this.recordViolation('exit_fullscreen', 'Keluar dari mode layar penuh (Fullscreen) pada butir soal ' + this.currentQuestionLabel());
                    this.playWarningBeep();
                } else if (isNowFullscreen) {
                    this.hasEnteredFullscreenOnce = true;
                    this.sendHeartbeat(true);
                }
            });

            // Tangani perpindahan tab atau minimalkan browser (visibilitychange)
            this.setupFocusListeners();
        },

        setupFocusListeners() {
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') {
                    this.recordViolation('tab_switch', 'Berpindah tab atau aplikasi lain (Alt+Tab) pada butir soal ' + this.currentQuestionLabel());
                    this.playWarningBeep();
                }
            });

            // Tangani hilangnya fokus jendela (window.onblur - Alt+Tab atau klik keluar jendela)
            window.addEventListener('blur', () => {
                this.recordViolation('window_blur', 'Kehilangan fokus layar ujian (Alt+Tab / membuka aplikasi lain) pada butir soal ' + this.currentQuestionLabel());
                this.playWarningBeep();
            });
        },

        setupHeartbeat() {
            // Kirim heartbeat ke server setiap 8 detik agar guru mendeteksi status live
            setInterval(() => {
                this.sendHeartbeat(!!document.fullscreenElement);
            }, 8000);
        },

        requestFullscreenMode() {
            const elem = document.documentElement;

            if (!elem.requestFullscreen && !elem.webkitRequestFullscreen && !elem.msRequestFullscreen) {
                // Perangkat (mis. iPhone/iPad) tidak mendukung fullscreen; lanjutkan ujian
                // dengan pemantauan perpindahan tab.
                this.isIosFullscreenFallback = true;
                this.isInFullscreen = true;
                this.hasEnteredFullscreenOnce = true;
                this.setupFocusListeners();
                this.sendHeartbeat(true);
                return;
            }

            if (elem.requestFullscreen) {
                elem.requestFullscreen().then(() => {
                    this.isInFullscreen = true;
                    this.hasEnteredFullscreenOnce = true;
                    this.sendHeartbeat(true);
                }).catch(err => {
                    alert('Tidak dapat mengaktifkan fullscreen secara otomatis. Pastikan browser Anda mengizinkan mode fullscreen.');
                });
            } else if (elem.webkitRequestFullscreen) {
                elem.webkitRequestFullscreen();
                this.isInFullscreen = true;
                this.hasEnteredFullscreenOnce = true;
                this.sendHeartbeat(true);
            } else if (elem.msRequestFullscreen) {
                elem.msRequestFullscreen();
                this.isInFullscreen = true;
                this.hasEnteredFullscreenOnce = true;
                this.sendHeartbeat(true);
            }
        },

        async recordViolation(type, description) {
            if (!this.requireFullscreen) {
                return;
            }

            // Debounce 2 detik agar event blur + visibilitychange beruntun tidak double-count
            const now = Date.now();
            if (now - this.lastViolationTime < 2000) {
                return;
            }
            this.lastViolationTime = now;

            this.violationCount++;

            try {
                const response = await fetch("{{ route('siswa.attempts.log-violation', $attempt) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        violation_type: type,
                        description: description
                    })
                });

                const data = await response.json().catch(() => null);

                if (data) {
                    if (typeof data.violation_count === 'number') {
                        this.violationCount = data.violation_count;
                    }

                    // Server mengumpulkan ujian otomatis saat batas pelanggaran tercapai.
                    if (data.submitted && data.redirect_url) {
                        window.location.href = data.redirect_url;
                    }
                }
            } catch (e) {
                console.error('Gagal mencatat pelanggaran:', e);
            }
        },

        async sendHeartbeat(inFullscreen) {
            try {
                const response = await fetch("{{ route('siswa.attempts.heartbeat', $attempt) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        is_in_fullscreen: inFullscreen
                    })
                });

                const data = await response.json().catch(() => null);

                // Server sudah mengumpulkan ujian (misalnya waktu habis).
                if (data && data.submitted && data.redirect_url) {
                    window.location.href = data.redirect_url;
                }
            } catch (e) {
                // Background heartbeat silent fail
            }
        },

        playWarningBeep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(440, ctx.currentTime);
                gain.gain.setValueAtTime(0.2, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.4);
            } catch (e) {
                // AudioContext not allowed or unsupported
            }
        },

        formatTimer(seconds) {
            const h = Math.floor(seconds / 3600).toString().padStart(2, '0');
            const m = Math.floor((seconds % 3600) / 60).toString().padStart(2, '0');
            const s = (seconds % 60).toString().padStart(2, '0');
            return `${h}:${m}:${s}`;
        },

        goToQuestion(idx) {
            this.currentIndex = idx;
        },

        goToQuestionById(questionId) {
            const idx = this.questions.findIndex(q => q.question_id === questionId);
            if (idx !== -1) this.goToQuestion(idx);
        },

        isCurrent(qItem) {
            const current = this.questions[this.currentIndex];
            return !!current && current.question_id === qItem.question_id;
        },

        toggleMark(questionId) {
            this.marked[questionId] = !this.marked[questionId];
            this.persistMarks();
        },

        toggleMarkCurrent() {
            const current = this.questions[this.currentIndex];
            if (!current) return;
            this.toggleMark(current.question_id);
        },

        isMarked(questionId) {
            return !!this.marked[questionId];
        },

        isCurrentMarked() {
            const current = this.questions[this.currentIndex];
            return !!current && this.isMarked(current.question_id);
        },

        currentQuestionLabel() {
            const current = this.questions[this.currentIndex];
            if (!current) return '';
            return (current.type === 'multiple_choice' ? 'PG No. ' : 'Esai No. ') + current.type_no;
        },

        prevQuestion() {
            if (this.currentIndex > 0) this.currentIndex--;
        },

        nextQuestion() {
            if (this.currentIndex < this.questions.length - 1) this.currentIndex++;
        },

        isAnswered(qId) {
            const ans = this.answers[qId];
            if (!ans) return false;
            if (ans.selected_option_id !== null && ans.selected_option_id !== undefined) return true;
            if (ans.essay_answer && ans.essay_answer.trim().length > 0) return true;
            return false;
        },

        answeredCount() {
            let count = 0;
            for (const q of this.questions) {
                if (this.isAnswered(q.question_id)) count++;
            }
            return count;
        },

        answeredCountInType(type) {
            let count = 0;
            for (const q of this.questions) {
                if (q.type === type && this.isAnswered(q.question_id)) count++;
            }
            return count;
        },

        selectOption(qId, optId) {
            this.answers[qId].selected_option_id = optId;
            return this.sendSaveRequest(qId, optId, null);
        },

        saveEssayAnswer(qId) {
            const text = this.answers[qId].essay_answer;
            return this.sendSaveRequest(qId, null, text);
        },

        pendingStorageKey() {
            return 'quiz_pending_saves_{{ $attempt->id }}';
        },

        loadPendingSaves() {
            try {
                return JSON.parse(localStorage.getItem(this.pendingStorageKey()) || '[]');
            } catch (e) {
                return [];
            }
        },

        storePendingSaves(items) {
            try {
                localStorage.setItem(this.pendingStorageKey(), JSON.stringify(items));
            } catch (e) {
                // localStorage penuh/tidak tersedia.
            }
        },

        queuePendingSave(payload) {
            const items = this.loadPendingSaves().filter((item) => item.question_id !== payload.question_id);
            items.push(payload);
            this.storePendingSaves(items);
        },

        async flushPendingSaves() {
            if (!navigator.onLine) return;

            const items = this.loadPendingSaves();
            if (items.length === 0) return;

            const remaining = [];
            for (const item of items) {
                const ok = await this.sendSaveRequest(item.question_id, item.selected_option_id, item.essay_answer, true);
                if (!ok) remaining.push(item);
            }

            this.storePendingSaves(remaining);

            if (remaining.length === 0 && this.saveStatus !== 'error') {
                this.saveStatus = 'saved';
            }
        },

        async sendSaveRequest(qId, optId, essayText, isRetry = false) {
            const payload = {
                question_id: qId,
                selected_option_id: optId,
                essay_answer: essayText
            };

            if (!navigator.onLine) {
                this.queuePendingSave(payload);
                this.saveStatus = 'offline';
                return false;
            }

            if (!isRetry) {
                this.saveStatus = 'saving';
            }

            try {
                const response = await fetch("{{ route('siswa.attempts.save-answer', $attempt) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                if (response.ok) {
                    this.saveStatus = 'saved';
                    return true;
                }

                const data = await response.json().catch(() => null);

                // Ujian sudah ditutup/dikumpulkan otomatis oleh server.
                if (data && data.submitted && data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return false;
                }

                // Simpan sementara agar dapat dikirim ulang saat koneksi pulih.
                this.queuePendingSave(payload);
                this.saveStatus = navigator.onLine ? 'error' : 'offline';
                return false;
            } catch (err) {
                this.queuePendingSave(payload);
                this.saveStatus = navigator.onLine ? 'error' : 'offline';
                return false;
            }
        }
    };
}
</script>
@endpush
