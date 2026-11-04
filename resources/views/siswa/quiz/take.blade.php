@extends('layouts.quiz', ['title' => 'Ujian Berlangsung: ' . $attempt->quiz->title])

@section('content')
<div x-data="quizExamApp()" x-init="initTimer()" class="min-h-screen flex flex-col">

    <!-- Top Sticky Exam Bar -->
    <header class="bg-slate-900 text-white shadow-md sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Quiz Title & Info -->
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-lg bg-emerald-600 flex items-center justify-center font-black text-sm">
                        GB
                    </div>
                    <div>
                        <h1 class="font-bold text-sm sm:text-base leading-tight truncate max-w-xs sm:max-w-md">
                            {{ $attempt->quiz->title }}
                        </h1>
                        <span class="text-xs text-slate-400">
                            {{ Auth::user()->name }} ({{ Auth::user()->username }})
                        </span>
                    </div>
                </div>

                <!-- Center/Right: Timer & Status & Submit -->
                <div class="flex items-center space-x-3 sm:space-x-5">
                    <!-- Autosave Indicator -->
                    <div class="hidden sm:flex items-center space-x-1.5 text-xs text-slate-400">
                        <span class="w-2 h-2 rounded-full" :class="saveStatus === 'saved' ? 'bg-emerald-400' : (saveStatus === 'saving' ? 'bg-amber-400 animate-pulse' : 'bg-rose-400')"></span>
                        <span x-text="saveStatus === 'saved' ? 'Tersimpan' : (saveStatus === 'saving' ? 'Menyimpan...' : 'Gagal')"></span>
                    </div>

                    <!-- Countdown Timer -->
                    <div class="px-3 sm:px-4 py-1.5 rounded-xl font-mono text-xs sm:text-sm font-bold flex items-center space-x-1"
                         :class="remainingSeconds < 300 ? 'bg-rose-600/90 text-white animate-pulse' : 'bg-slate-800 text-emerald-400 border border-slate-700'">
                        <svg class="w-4 h-4 mr-1 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="formatTimer(remainingSeconds)">00:00:00</span>
                    </div>

                    <!-- Submit Button -->
                    <button type="button" @click="showConfirmModal = true" class="px-3.5 sm:px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-sm transition">
                        Kumpulkan &rarr;
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Workspace -->
    <div class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 grid grid-cols-1 lg:grid-cols-4 gap-6">

        <!-- Question Content Pane (Cols 1-3) -->
        <div class="lg:col-span-3 space-y-4">
            <template x-for="(qItem, index) in questions" :key="qItem.question_id">
                <div x-show="currentIndex === index" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">

                    <!-- Question Header -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center space-x-2">
                            <span class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold text-sm">
                                Soal No. <span x-text="index + 1"></span>
                            </span>
                            <span class="text-xs text-slate-400">dari <span x-text="questions.length"></span> soal</span>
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

                <!-- Number Grid -->
                <div class="grid grid-cols-4 sm:grid-cols-5 lg:grid-cols-4 gap-2">
                    <template x-for="(qItem, index) in questions" :key="qItem.question_id">
                        <button type="button"
                                @click="goToQuestion(index)"
                                class="h-10 rounded-xl font-bold text-xs transition flex items-center justify-center border"
                                :class="[
                                    currentIndex === index ? 'ring-2 ring-slate-900 border-transparent shadow' : '',
                                    isAnswered(qItem.question_id) ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border-slate-200'
                                ]">
                            <span x-text="index + 1"></span>
                        </button>
                    </template>
                </div>

                <!-- Legend -->
                <div class="pt-3 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                    <div class="flex items-center space-x-2">
                        <span class="w-3.5 h-3.5 rounded bg-emerald-600"></span>
                        <span>Sudah dijawab</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-3.5 h-3.5 rounded bg-slate-100 border border-slate-300"></span>
                        <span>Belum dijawab</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-3.5 h-3.5 rounded ring-2 ring-slate-900 bg-white"></span>
                        <span>Sedang dibuka</span>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="button" @click="showConfirmModal = true" class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl shadow-sm transition">
                        Kumpulkan Ujian
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirm Submit Modal -->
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

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" @click="showConfirmModal = false" class="px-4 py-2 border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50">
                    Periksa Kembali
                </button>
                <form action="{{ route('siswa.attempts.submit', $attempt) }}" method="POST" id="submitExamForm">
                    @csrf
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                        Ya, Kumpulkan Jawaban
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function quizExamApp() {
    return {
        remainingSeconds: {{ $remainingSeconds }},
        currentIndex: 0,
        showConfirmModal: false,
        saveStatus: 'saved', // 'saved', 'saving', 'error'
        questions: [
            @foreach($attemptQuestions as $aq)
            {
                question_id: {{ $aq->question_id }},
                type: '{{ $aq->question->type }}',
                question_text: @json($aq->question->question_text),
                options: [
                    @if($aq->question->isMultipleChoice())
                        @foreach($aq->question->options as $opt)
                        {
                            id: {{ $opt->id }},
                            option_label: '{{ $opt->option_label }}',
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

        initTimer() {
            const timerInterval = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                } else {
                    clearInterval(timerInterval);
                    // Waktu habis -> Auto submit form
                    document.getElementById('submitExamForm').submit();
                }
            }, 1000);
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

        selectOption(qId, optId) {
            this.answers[qId].selected_option_id = optId;
            this.sendSaveRequest(qId, optId, null);
        },

        saveEssayAnswer(qId) {
            const text = this.answers[qId].essay_answer;
            this.sendSaveRequest(qId, null, text);
        },

        async sendSaveRequest(qId, optId, essayText) {
            this.saveStatus = 'saving';
            try {
                const response = await fetch("{{ route('siswa.attempts.save-answer', $attempt) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        question_id: qId,
                        selected_option_id: optId,
                        essay_answer: essayText
                    })
                });

                if (response.ok) {
                    this.saveStatus = 'saved';
                } else {
                    this.saveStatus = 'error';
                }
            } catch (err) {
                this.saveStatus = 'error';
            }
        }
    };
}
</script>
@endpush
