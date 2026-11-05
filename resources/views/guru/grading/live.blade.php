@extends('layouts.app', ['title' => 'Live Monitoring Ujian - ' . $quiz->title])

@section('content')
<div x-data="liveExamMonitoring()" x-init="initMonitoring()" class="space-y-6">

    <!-- Top Command Header -->
    <div class="bg-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-xl border border-slate-800">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="flex items-center space-x-2 mb-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-600/90 text-white animate-pulse">
                        <span class="w-2 h-2 rounded-full bg-white mr-2"></span> LIVE MONITORING AKTIF
                    </span>
                    <span class="text-xs text-slate-400">Kelas {{ $quiz->schoolClass->name }} &bull; {{ $quiz->subject->code }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">{{ $quiz->title }}</h1>
                <p class="text-xs text-slate-400 mt-1">
                    Pantau integritas pengerjaan siswa, status mode fullscreen, dan deteksi kecurangan secara real-time.
                </p>
            </div>

            <!-- Controls: Auto-refresh, Sound, Navigation -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Sound Alarm Toggle -->
                <button type="button"
                        @click="soundEnabled = !soundEnabled"
                        :class="soundEnabled ? 'bg-amber-600/80 text-white border-amber-500' : 'bg-slate-800 text-slate-400 border-slate-700'"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold border transition flex items-center space-x-1.5 shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/></svg>
                    <span x-text="soundEnabled ? 'Suara Alarm: ON' : 'Suara Alarm: OFF'"></span>
                </button>

                <!-- Polling Interval / Refresh Button -->
                <button type="button"
                        @click="fetchLiveData()"
                        class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-xs font-bold border border-slate-700 transition flex items-center space-x-1.5">
                    <svg class="w-4 h-4" :class="isFetching ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Sinkron (<span x-text="countdown">3</span>s)</span>
                </button>

                <a href="{{ route('guru.quizzes.attempts.index', $quiz) }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md transition">
                    Daftar Peserta &rarr;
                </a>
            </div>
        </div>

        <!-- Live Statistics Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-6 pt-6 border-t border-slate-800 text-xs">
            <div class="bg-slate-800/80 p-3.5 rounded-2xl border border-slate-700/60">
                <span class="text-slate-400 block font-semibold text-[10px] uppercase">Total Siswa Kelas</span>
                <span class="text-2xl font-black text-white mt-1 block" x-text="summary.total_students || 0">0</span>
            </div>

            <div class="bg-slate-800/80 p-3.5 rounded-2xl border border-slate-700/60">
                <span class="text-slate-400 block font-semibold text-[10px] uppercase">Sedang Mengerjakan</span>
                <span class="text-2xl font-black text-blue-400 mt-1 block" x-text="summary.in_progress || 0">0</span>
            </div>

            <div class="bg-slate-800/80 p-3.5 rounded-2xl border border-slate-700/60">
                <span class="text-slate-400 block font-semibold text-[10px] uppercase">Layar Penuh Aman</span>
                <span class="text-2xl font-black text-emerald-400 mt-1 block" x-text="(summary.in_progress - summary.out_of_fullscreen_count) >= 0 ? (summary.in_progress - summary.out_of_fullscreen_count) : 0">0</span>
            </div>

            <div class="p-3.5 rounded-2xl border transition"
                 :class="summary.out_of_fullscreen_count > 0 ? 'bg-rose-950/80 border-rose-600 animate-pulse' : 'bg-slate-800/80 border-slate-700/60'">
                <span class="block font-bold text-[10px] uppercase" :class="summary.out_of_fullscreen_count > 0 ? 'text-rose-300' : 'text-slate-400'">
                    Keluar Fullscreen Saat Ini
                </span>
                <span class="text-2xl font-black mt-1 block" :class="summary.out_of_fullscreen_count > 0 ? 'text-rose-400' : 'text-slate-400'" x-text="summary.out_of_fullscreen_count || 0">0</span>
            </div>

            <div class="bg-slate-800/80 p-3.5 rounded-2xl border border-slate-700/60">
                <span class="text-slate-400 block font-semibold text-[10px] uppercase">Telah Selesai</span>
                <span class="text-2xl font-black text-purple-400 mt-1 block" x-text="summary.completed || 0">0</span>
            </div>
        </div>
    </div>

    <!-- Alert Banner when violation detected -->
    <template x-if="summary.out_of_fullscreen_count > 0">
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
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <template x-for="s in students" :key="s.student_id">
            <div class="bg-white rounded-3xl p-5 shadow-sm border transition duration-300 flex flex-col justify-between"
                 :class="[
                     s.status === 'in_progress' && !s.is_in_fullscreen ? 'border-2 border-rose-500 shadow-rose-100 ring-4 ring-rose-100' : 'border-slate-200',
                     s.status === 'in_progress' && s.is_in_fullscreen ? 'border-emerald-300' : ''
                 ]">

                <div>
                    <!-- Card Header: Student Name & Online Badge -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div>
                            <h3 class="font-bold text-slate-800 text-base" x-text="s.student_name"></h3>
                            <div class="flex items-center space-x-2 text-xs text-slate-400">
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
                    <div class="my-4 p-3.5 rounded-2xl text-xs"
                         :class="{
                             'bg-emerald-50 border border-emerald-200 text-emerald-900': s.status === 'in_progress' && s.is_in_fullscreen,
                             'bg-rose-50 border-2 border-rose-500 text-rose-950 animate-pulse': s.status === 'in_progress' && !s.is_in_fullscreen,
                             'bg-slate-50 border border-slate-200 text-slate-500': s.status !== 'in_progress'
                         }">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[10px] uppercase tracking-wider">Status Layar Ujian</span>
                            <span class="font-mono text-[10px] font-semibold" x-text="s.status === 'in_progress' ? 'LIVE' : ''"></span>
                        </div>

                        <div class="mt-1 flex items-center space-x-2">
                            <!-- In Fullscreen Icon -->
                            <template x-if="s.status === 'in_progress' && s.is_in_fullscreen">
                                <div class="flex items-center space-x-1.5 text-emerald-700 font-bold">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    <span>Layar Penuh (Aman)</span>
                                </div>
                            </template>

                            <!-- Out of Fullscreen Warning Icon -->
                            <template x-if="s.status === 'in_progress' && !s.is_in_fullscreen">
                                <div class="flex items-center space-x-1.5 text-rose-700 font-black">
                                    <svg class="w-5 h-5 text-rose-600 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>TERDETEKSI KELUAR FULLSCREEN!</span>
                                </div>
                            </template>

                            <template x-if="s.status !== 'in_progress'">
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

                    <!-- Violation Counter Pill -->
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">Total Pelanggaran:</span>
                        <span class="font-extrabold px-2.5 py-0.5 rounded-lg text-xs"
                              :class="s.violation_count > 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-500'"
                              x-text="s.violation_count + ' Kali'">
                        </span>
                    </div>
                </div>

                <!-- Footer Action: Violation History Modal Trigger -->
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <button type="button"
                            @click="openViolationLog(s)"
                            :disabled="s.violation_count === 0"
                            class="text-xs font-bold text-slate-600 hover:text-rose-600 disabled:opacity-40 disabled:hover:text-slate-600 transition flex items-center space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Lihat Log Pelanggaran (<span x-text="s.violation_count"></span>)</span>
                    </button>

                    <template x-if="s.attempt_id && (s.status === 'completed' || s.status === 'grading_pending')">
                        <a :href="'/guru/attempts/' + s.attempt_id + '/grade'" class="text-xs font-bold text-emerald-600 hover:text-emerald-800">
                            Periksa &rarr;
                        </a>
                    </template>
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
<script>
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

