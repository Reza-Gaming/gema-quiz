@extends('layouts.app', ['title' => 'Live Monitoring Ujian - ' . $quiz->title])

@section('content')
<div x-data="liveExamMonitoring" x-init="initMonitoring()" class="space-y-6">

    <!-- Top Command Header -->
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center space-x-2 mb-2">
                    <span class="inline-flex items-center rounded-full border border-[#c9dfcb] bg-[#e5f1e7] px-3 py-1 text-xs font-bold text-[#17664e]">
                        <span class="mr-2 h-2 w-2 animate-pulse rounded-full bg-[#17664e]"></span> LIVE MONITORING AKTIF
                    </span>
                    <span class="text-xs text-slate-500">Kelas {{ $quiz->schoolClass->name }} &bull; {{ $quiz->subject->code }}</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-800 sm:text-3xl">{{ $quiz->title }}</h1>
                <p class="mt-1 text-xs text-slate-500">
                    Pantau soal terjawab, nilai sementara, mode fullscreen, dan pelanggaran secara real-time.
                </p>
            </div>

            <!-- Controls: Auto-refresh, Sound, Navigation -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Sound Alarm Toggle -->
                <button type="button"
                        @click="soundEnabled = !soundEnabled"
                        :class="soundEnabled ? 'bg-[#17664e] text-white border-[#17664e]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                        class="flex items-center space-x-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/></svg>
                    <span x-text="soundEnabled ? 'Suara Alarm: ON' : 'Suara Alarm: OFF'"></span>
                </button>

                <!-- Polling Interval / Refresh Button -->
                <button type="button"
                        @click="fetchLiveData()"
                        class="flex items-center space-x-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                    <svg class="w-4 h-4" :class="isFetching ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Sinkron (<span x-text="countdown">3</span>s)</span>
                </button>

                <a href="{{ route('guru.quizzes.show', $quiz) }}#pengaturan"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-[#c9dfcb] bg-[#e5f1e7] px-4 py-2 text-xs font-bold text-[#17664e] shadow-sm transition hover:bg-[#d8eadb]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Kembali
                </a>
            </div>
        </div>

        <!-- Live Statistics Cards -->
        <div class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-xs md:grid-cols-5">
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                <span class="block text-[10px] font-semibold uppercase text-slate-500">Total Siswa Kelas</span>
                <span class="mt-1 block text-2xl font-black text-[#17664e]" x-text="summary.total_students || 0">0</span>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                <span class="block text-[10px] font-semibold uppercase text-slate-500">Sedang Mengerjakan</span>
                <span class="mt-1 block text-2xl font-black text-[#17664e]" x-text="summary.in_progress || 0">0</span>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                <span class="block text-[10px] font-semibold uppercase text-slate-500">Layar Penuh Aman</span>
                <span class="mt-1 block text-2xl font-black text-[#17664e]" x-text="(summary.in_progress - summary.out_of_fullscreen_count) >= 0 ? (summary.in_progress - summary.out_of_fullscreen_count) : 0">0</span>
            </div>

            <div class="rounded-xl border p-3 transition"
                 :class="summary.out_of_fullscreen_count > 0 ? 'bg-rose-50 border-rose-300' : 'bg-slate-50 border-slate-100'">
                <span class="block text-[10px] font-bold uppercase" :class="summary.out_of_fullscreen_count > 0 ? 'text-rose-700' : 'text-slate-500'"
                      x-text="requireFullscreen ? 'Keluar Fullscreen Saat Ini' : 'Mode Open Book'">
                </span>
                <span class="mt-1 block text-2xl font-black" :class="summary.out_of_fullscreen_count > 0 ? 'text-rose-700' : 'text-slate-500'" x-text="summary.out_of_fullscreen_count || 0">0</span>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                <span class="block text-[10px] font-semibold uppercase text-slate-500">Telah Selesai</span>
                <span class="mt-1 block text-2xl font-black text-[#17664e]" x-text="summary.completed || 0">0</span>
            </div>
        </div>
    </div>

    <!-- Alert Banner when violation detected -->
    <template x-if="requireFullscreen && summary.out_of_fullscreen_count > 0">
        <div class="p-4 rounded-2xl bg-rose-50 border-2 border-rose-400 text-rose-900 shadow-sm flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <span class="flex h-3.5 w-3.5 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-rose-600"></span>
                </span>
                <div>
                    <strong class="font-bold text-sm">Peringatan Integritas Ujian:</strong>
                    <span class="text-xs ml-1">Terdeteksi <strong x-text="summary.out_of_fullscreen_count"></strong> siswa sedang berada di luar mode layar penuh (Fullscreen)!</span>
                </div>
            </div>
            <span class="text-[11px] font-mono font-bold text-rose-700" x-text="'Waktu Server: ' + serverTime"></span>
        </div>
    </template>

    <!-- Student Live Monitor Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-3">
        <template x-for="s in students" :key="s.student_id">
            <div class="bg-white rounded-2xl p-4 shadow-sm border transition duration-300 flex flex-col justify-between"
                 :class="[
                     s.violation_count > 0 ? 'border-rose-300 bg-rose-50/50' : 'border-slate-200',
                     requireFullscreen && s.status === 'in_progress' && !s.is_in_fullscreen ? 'border-2 border-rose-500 shadow-rose-100 ring-2 ring-rose-100' : '',
                     requireFullscreen && s.status === 'in_progress' && s.is_in_fullscreen && s.violation_count === 0 ? 'border-[#a8c9ae]' : ''
                 ]">

                <div>
                    <!-- Card Header: Student Name & Online Badge -->
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm" x-text="s.student_name"></h3>
                            <div class="flex items-center space-x-2 text-[10px] text-slate-400">
                                <span class="font-mono" x-text="s.username"></span>
                                <span x-show="s.last_activity">&bull;</span>
                                <span x-show="s.last_activity" class="text-[11px]" x-text="'Aktif ' + s.last_activity"></span>
                            </div>
                        </div>

                        <!-- Online State Pill -->
                        <span x-show="s.status === 'in_progress'"
                              class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider"
                              :class="s.is_online ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'">
                            <span class="w-1.5 h-1.5 rounded-full mr-1" :class="s.is_online ? 'bg-emerald-600 animate-ping' : 'bg-slate-400'"></span>
                            <span x-text="s.is_online ? 'Online' : 'Standby'"></span>
                        </span>

                        <span x-show="s.status !== 'in_progress'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                              :class="s.status === 'not_started' ? 'bg-slate-100 text-slate-500' : 'bg-purple-100 text-purple-800'"
                              x-text="s.status_label">
                        </span>
                    </div>

                    <!-- Fullscreen State Indicator -->
                    <div class="my-2 p-2.5 rounded-xl text-[11px]"
                         :class="!requireFullscreen
                             ? 'bg-slate-50 border border-slate-200 text-slate-500'
                             : (s.status === 'in_progress' && s.is_in_fullscreen
                                 ? 'bg-emerald-50 border border-emerald-200 text-emerald-900'
                                 : (s.status === 'in_progress'
                                     ? 'bg-rose-50 border-2 border-rose-500 text-rose-950 animate-pulse'
                                     : 'bg-slate-50 border border-slate-200 text-slate-500'))">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[10px] uppercase tracking-wider">Status Layar Ujian</span>
                            <span class="font-mono text-[10px] font-semibold" x-text="s.status === 'in_progress' ? 'LIVE' : ''"></span>
                        </div>

                        <div class="mt-1 flex items-center space-x-2">
                            <!-- Mode Open Book -->
                            <template x-if="!requireFullscreen">
                                <div class="flex items-center space-x-1.5 text-slate-600 font-bold">
                                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    <span>Open Book (tanpa fullscreen)</span>
                                </div>
                            </template>

                            <!-- In Fullscreen Icon -->
                            <template x-if="requireFullscreen && s.status === 'in_progress' && s.is_in_fullscreen">
                                <div class="flex items-center space-x-1.5 text-emerald-700 font-bold">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    <span>Layar Penuh (Aman)</span>
                                </div>
                            </template>

                            <!-- Out of Fullscreen Warning Icon -->
                            <template x-if="requireFullscreen && s.status === 'in_progress' && !s.is_in_fullscreen">
                                <div class="flex items-center space-x-1.5 text-rose-700 font-black">
                                    <svg class="w-5 h-5 text-rose-600 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>TERDETEKSI KELUAR FULLSCREEN!</span>
                                </div>
                            </template>

                            <template x-if="requireFullscreen && s.status !== 'in_progress'">
                                <span class="italic text-slate-400" x-text="s.status === 'not_started' ? 'Belum membuka lembar ujian' : 'Sesi ujian telah berakhir'"></span>
                            </template>
                        </div>

                        <!-- Latest Violation Note -->
                        <template x-if="s.latest_violation">
                            <div class="mt-2 pt-2 border-t border-rose-200/60 text-[11px] text-rose-800">
                                <span class="font-semibold block" x-text="s.latest_violation.description"></span>
                                <span class="text-[10px] text-rose-600 font-mono" x-text="'Pukul ' + s.latest_violation.time + ' (' + s.latest_violation.diff + ')'"></span>
                            </div>
                        </template>
                    </div>

                    <div class="my-2 grid grid-cols-2 gap-2">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                            <span class="block text-[8px] font-bold uppercase tracking-wider text-slate-400">Soal dikerjakan</span>
                            <span class="mt-1 block text-xs font-extrabold text-slate-800"
                                  x-text="(s.answered_questions || 0) + ' / ' + (s.total_questions || 0) + ' soal'"></span>
                        </div>
                        <div class="rounded-lg border border-[#d6e7d6] bg-[#edf4eb] p-2.5">
                            <span class="block text-[8px] font-bold uppercase tracking-wider text-[#17664e]" x-text="s.score_label || 'Nilai'"></span>
                            <span class="mt-1 block text-xs font-extrabold text-[#17664e]"
                                  x-text="s.live_score !== null && s.live_score !== undefined ? Number(s.live_score).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) : '—'"></span>
                            <span x-show="s.score_note" class="mt-0.5 block text-[9px] leading-snug text-slate-500" x-text="s.score_note"></span>
                        </div>
                    </div>

                    <!-- Violation Counter Pill -->
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">Total Pelanggaran:</span>
                        <span class="font-extrabold px-2.5 py-0.5 rounded-lg text-xs"
                              :class="s.violation_count > 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-500'"
                              x-text="s.violation_count + ' Kali'">
                        </span>
                    </div>
                </div>

                <!-- Footer Action: Violation History & Reset Attempt -->
                <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                    <button type="button"
                            @click="openViolationLog(s)"
                            :disabled="s.violation_count === 0"
                            class="text-xs font-bold text-slate-600 hover:text-rose-600 disabled:opacity-40 disabled:hover:text-slate-600 transition flex items-center space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Log (<span x-text="s.violation_count"></span>)</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <!-- Tombol Kumpulkan Paksa -->
                        <template x-if="s.attempt_id && s.status === 'in_progress'">
                            <button type="button"
                                    @click="confirmForceSubmit(s)"
                                    class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700 transition hover:bg-amber-100 hover:border-amber-300">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Kumpulkan</span>
                            </button>
                        </template>

                        <!-- Tombol Reset Ujian Per Siswa -->
                        <template x-if="s.attempt_id">
                            <button type="button"
                                    @click="confirmResetAttempt(s)"
                                    class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100 hover:border-rose-300">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                <span>Reset</span>
                            </button>
                        </template>

                        <template x-if="s.attempt_id && s.needs_essay_grading">
                            <a :href="'/guru/attempts/' + s.attempt_id + '/grade'" class="text-xs font-bold text-[#17664e] hover:text-[#104a39]">
                                Periksa &rarr;
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <!-- Violation Log Modal -->
    <div x-show="selectedStudent !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4" @click.away="selectedStudent = null">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-bold text-slate-800" x-text="selectedStudent?.student_name"></h3>
                    <p class="text-xs text-slate-400 font-mono" x-text="'NIS: ' + selectedStudent?.username"></p>
                </div>
                <button type="button" @click="selectedStudent = null" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                <template x-for="(v, idx) in selectedStudent?.violations || []" :key="idx">
                    <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-rose-900 uppercase text-[10px]" x-text="v.type === 'exit_fullscreen' ? 'Keluar Layar Penuh' : 'Pindah Tab/Jendela'"></span>
                            <span class="font-mono text-rose-600 font-semibold text-[10px]" x-text="v.time"></span>
                        </div>
                        <p class="text-slate-700" x-text="v.description"></p>
                    </div>
                </template>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" @click="selectedStudent = null" class="px-5 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl hover:bg-slate-900 transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
function liveExamMonitoring() {
    return {
        students: [],
        summary: {
            total_students: 0,
            in_progress: 0,
            completed: 0,
            violation_students_count: 0,
            out_of_fullscreen_count: 0,
        },
        serverTime: '',
        isFetching: false,
        soundEnabled: true,
        countdown: 3,
        selectedStudent: null,
        previousViolationCount: 0,
        requireFullscreen: @json($quiz->require_fullscreen),

        initMonitoring() {
            this.fetchLiveData();

            // Interval polling setiap 3 detik
            setInterval(() => {
                if (this.countdown > 1) {
                    this.countdown--;
                } else {
                    this.countdown = 3;
                    this.fetchLiveData();
                }
            }, 1000);
        },

        async fetchLiveData() {
            if (this.isFetching) return;
            this.isFetching = true;

            try {
                const response = await fetch("{{ route('guru.quizzes.live.data', $quiz) }}", {
                    headers: { 'Accept': 'application/json' }
                });

                if (response.ok) {
                    const data = await response.json();
                    this.students = data.students;
                    this.summary = data.summary;
                    this.serverTime = data.server_time;

                    // Deteksi jika ada pelanggaran baru untuk membunyikan alarm
                    let currentTotalViolations = 0;
                    this.students.forEach(s => currentTotalViolations += s.violation_count);

                    if (currentTotalViolations > this.previousViolationCount && this.previousViolationCount > 0) {
                        if (this.soundEnabled) {
                            this.playAlertTone();
                        }
                    }
                    this.previousViolationCount = currentTotalViolations;
                }
            } catch (err) {
                console.error('Gagal mengambil data live:', err);
            } finally {
                this.isFetching = false;
            }
        },

        openViolationLog(student) {
            this.selectedStudent = student;
        },

        confirmForceSubmit(student) {
            if (!student.attempt_id) return;
            const confirmed = confirm(
                `Kumpulkan paksa ujian siswa "${student.student_name}" (${student.username})?\n\n` +
                `Jawaban yang sudah tersimpan akan dinilai sekarang. Siswa tidak dapat melanjutkan pengerjaan.`
            );
            if (!confirmed) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/guru/attempts/${student.attempt_id}/force-submit`;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            form.appendChild(csrfInput);

            document.body.appendChild(form);
            form.submit();
        },

        confirmResetAttempt(student) {
            if (!student.attempt_id) return;
            const confirmed = confirm(
                `Apakah Anda yakin ingin me-reset ujian siswa "${student.student_name}" (${student.username})?\n\n` +
                `Semua jawaban dan log pelanggaran pada sesi ujian ini akan dihapus, dan siswa dapat memulai ulang ujian dari awal.`
            );
            if (!confirmed) return;

            // Buat form submit dinamis untuk memanggil route POST guru.attempts.reset
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/guru/attempts/${student.attempt_id}/reset`;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            form.appendChild(csrfInput);

            document.body.appendChild(form);
            form.submit();
        },

        playAlertTone() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.5);
            } catch (e) {
                // Audio not allowed
            }
        }
    };
}
</script>
@endpush

