@extends('layouts.app', ['title' => 'Mapel per Kelas'])

@section('content')
<div
    class="space-y-5"
    x-data="classSubjectBoard(
        @js($classOverview),
        @js($subjects->map(fn ($subject) => ['id' => $subject->id, 'code' => $subject->code, 'name' => $subject->name])->values()),
        @js($teachers->map(fn ($teacher) => ['id' => $teacher->id, 'name' => $teacher->name])->values()),
        @js(old('class_id', '')),
        @js(old('subject_id', '')),
        @js(old('teacher_id', ''))
    )"
>
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Mapel per kelas</h1>
            <p class="page-header-desc">Lihat pengampu mata pelajaran kelas per kelas. Klik mapel yang belum ada gurunya untuk langsung mengisinya.</p>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif

    @if($semester)
        @if($errors->any())
            <div class="alert alert-error">
                <span>Periksa kembali form penugasan:</span>
                <ul class="ml-4 list-disc">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="cs-period-banner">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <span class="badge badge-green">Periode berjalan</span>
                <p class="text-sm font-bold text-emerald-900">{{ $semester->academicYear->name }} • {{ $semester->name }}</p>
            </div>
            <p class="mt-1.5 text-xs leading-relaxed text-emerald-800/80">
                Penugasan di halaman ini hanya berlaku untuk periode tersebut. Kuis dan nilai pada periode lain tetap memakai penugasan semesternya masing-masing.
            </p>
        </section>

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="stat-card !rounded-xl !p-4">
                <p class="stat-card-label !normal-case !tracking-normal">Kelas di periode ini</p>
                <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $stats['total_classes'] }}</p>
                <p class="stat-card-sub !text-[10px]">Rombongan belajar tahun ajaran berjalan</p>
            </div>
            <div class="stat-card !rounded-xl !p-4">
                <p class="stat-card-label !normal-case !tracking-normal">Penugasan tersimpan</p>
                <p class="stat-card-value !mt-2 !text-[26px] !text-[#174c3c]">{{ $stats['total_assignments'] }}</p>
                <p class="stat-card-sub !text-[10px]">{{ $stats['covered_subjects'] }} dari {{ $stats['total_subjects'] }} mapel memiliki pengampu</p>
            </div>
            <div class="stat-card !rounded-xl !p-4">
                <p class="stat-card-label !normal-case !tracking-normal">Kelas belum lengkap</p>
                <p class="stat-card-value !mt-2 !text-[26px] !text-amber-600">{{ $stats['classes_incomplete'] }}</p>
                <p class="stat-card-sub !text-[10px]">Masih ada mapel tanpa guru</p>
            </div>
            <div class="stat-card !rounded-xl !p-4">
                <p class="stat-card-label !normal-case !tracking-normal">Kelas tanpa penugasan</p>
                <p class="stat-card-value !mt-2 !text-[26px] !text-amber-600">{{ $stats['classes_without_assignment'] }}</p>
                <p class="stat-card-sub !text-[10px]">Belum ada guru pengampu sama sekali</p>
            </div>
        </section>

        <details class="card cs-guide" open>
            <summary>Cara pakai halaman ini</summary>
            <div class="cs-guide-steps">
                <div class="cs-guide-step">
                    <span class="cs-guide-number">1</span>
                    <div>
                        <p class="cs-guide-title">Pilih kelas</p>
                        <p class="cs-guide-text">Klik <strong>Tambah mapel</strong> pada kartu kelas, atau klik langsung mapel bertanda <strong>Belum ada guru</strong>.</p>
                    </div>
                </div>
                <div class="cs-guide-step">
                    <span class="cs-guide-number">2</span>
                    <div>
                        <p class="cs-guide-title">Pilih guru pengampu</p>
                        <p class="cs-guide-text">Kelas dan mata pelajaran sudah terisi otomatis. Anda hanya perlu memilih guru lalu menyimpan.</p>
                    </div>
                </div>
                <div class="cs-guide-step">
                    <span class="cs-guide-number">3</span>
                    <div>
                        <p class="cs-guide-title">Cek status setiap kelas</p>
                        <p class="cs-guide-text">Kartu hijau berarti lengkap. Penugasan berisi kuis tidak bisa dihapus agar riwayat nilai tetap terjaga.</p>
                    </div>
                </div>
            </div>
        </details>

        <div class="cs-board-grid">
            <section class="card cs-form-panel p-5" x-ref="formPanel">
                <h2 class="section-title">Tambah penugasan guru</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-500">Tentukan guru yang mengampu sebuah mata pelajaran di sebuah kelas.</p>

                <form action="{{ route('admin.class-subjects.store') }}" method="POST" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label for="class-id" class="form-label">1. Kelas</label>
                        <select id="class-id" name="class_id" required class="form-select" x-model.number="classId">
                            <option value="">Pilih kelas</option>
                            @foreach($classes as $class)<option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }}</option>@endforeach
                        </select>
                        @error('class_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="subject-id" class="form-label">2. Mata pelajaran</label>
                        <select id="subject-id" name="subject_id" required class="form-select" x-model.number="subjectId">
                            <option value="">Pilih mata pelajaran</option>
                            @foreach($subjects as $subject)<option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->code }} • {{ $subject->name }}</option>@endforeach
                        </select>
                        <p class="form-hint text-amber-700" x-show="subjectId && isAssigned(subjectId)" x-cloak>Mata pelajaran ini sudah memiliki guru di kelas terpilih. Menyimpan lagi akan membuat penugasan ganda.</p>
                        <p class="form-hint text-emerald-700" x-show="subjectId && !isAssigned(subjectId)" x-cloak>Mata pelajaran ini belum memiliki guru di kelas terpilih.</p>
                        @error('subject_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="teacher-id" class="form-label">3. Guru pengampu</label>
                        <select id="teacher-id" name="teacher_id" required class="form-select" x-model.number="teacherId">
                            <option value="">Pilih guru</option>
                            @foreach($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>{{ $teacher->name }}</option>@endforeach
                        </select>
                        @error('teacher_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <p class="cs-form-notice" x-show="notice" x-text="notice" x-cloak></p>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button type="submit" class="btn btn-primary flex-1">Simpan penugasan</button>
                        <button type="button" class="btn btn-secondary" @click="resetForm()">Kosongkan</button>
                    </div>
                </form>

                @if($classes->isEmpty() || $subjects->isEmpty() || $teachers->isEmpty())
                    <p class="form-hint mt-3 text-amber-700">Pastikan kelas, mata pelajaran, dan akun guru aktif sudah tersedia.</p>
                @endif
            </section>

            <section class="space-y-4">
                <div class="card p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="section-title">Penugasan per kelas</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Menampilkan <span class="font-bold text-[#17664e]" x-text="visibleClassCount">{{ $classOverview->count() }}</span> dari {{ $classOverview->count() }} kelas
                            </p>
                        </div>
                        <div class="cs-search-wrap">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1110.5 3a7.5 7.5 0 016.15 13.65z"/></svg>
                            <input type="search" class="form-input cs-search" placeholder="Cari kelas, mapel, atau guru" aria-label="Cari kelas, mapel, atau guru" x-model="search">
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Filter status kelas">
                        <button type="button" class="cs-filter" :class="status === 'all' ? 'is-active' : ''" :aria-pressed="status === 'all'" @click="status = 'all'">Semua kelas <span x-text="classes.length"></span></button>
                        <button type="button" class="cs-filter" :class="status === 'incomplete' ? 'is-active' : ''" :aria-pressed="status === 'incomplete'" @click="status = 'incomplete'">Belum lengkap <span x-text="incompleteClassCount"></span></button>
                        <button type="button" class="cs-filter" :class="status === 'empty' ? 'is-active' : ''" :aria-pressed="status === 'empty'" @click="status = 'empty'">Tanpa penugasan <span x-text="emptyClassCount"></span></button>
                        <button type="button" class="cs-filter" :class="status === 'complete' ? 'is-active' : ''" :aria-pressed="status === 'complete'" @click="status = 'complete'">Lengkap <span x-text="completeClassCount"></span></button>
                    </div>

                    <div class="cs-legend">
                        <span><i class="cs-legend-dot cs-legend-green"></i>Lengkap</span>
                        <span><i class="cs-legend-dot cs-legend-amber"></i>Masih perlu guru</span>
                        <span><i class="cs-legend-dot cs-legend-slate"></i>Belum ada penugasan</span>
                    </div>
                </div>

                <div class="cs-class-grid">
                    @foreach($classOverview as $index => $classItem)
                        <article class="card cs-class-card" x-show="isVisible({{ $index }})" x-cloak>
                            <div class="cs-card-head">
                                <div class="min-w-0">
                                    <h3 class="cs-class-name">{{ $classItem['name'] }}</h3>
                                    <p class="cs-class-meta">{{ $classItem['academic_year'] }} • {{ $classItem['assignment_count'] }} penugasan • {{ $classItem['quiz_count'] }} kuis</p>
                                </div>
                                <span class="cs-status" :class="statusClass({{ $index }})" x-text="statusLabel({{ $index }})"></span>
                            </div>

                            <div class="cs-progress-head">
                                <span>Mapel terisi</span>
                                <span class="font-bold text-[#174c3c]">{{ $classItem['assigned_subject_count'] }}/{{ $subjects->count() }}</span>
                            </div>
                            <div class="cs-progress-track" role="progressbar" aria-label="Mapel terisi di kelas {{ $classItem['name'] }}" aria-valuemin="0" aria-valuemax="{{ $subjects->count() }}" aria-valuenow="{{ $classItem['assigned_subject_count'] }}">
                                <div class="cs-progress-fill" :class="'cs-step-' + fillStep(classes[{{ $index }}])"></div>
                            </div>

                            @if($classItem['duplicate_subject_count'] > 0)
                                <p class="cs-warning">Ada {{ $classItem['duplicate_subject_count'] }} mata pelajaran dengan lebih dari satu penugasan.</p>
                            @endif

                            <p class="cs-section-label">Sudah ada guru</p>
                            @forelse($classItem['assignments'] as $assignment)
                                <div class="cs-assignment">
                                    <div class="min-w-0 flex-1">
                                        <p class="cs-assignment-title"><span class="badge badge-slate">{{ $assignment['subject_code'] }}</span> {{ $assignment['subject_name'] }}</p>
                                        <p class="cs-assignment-meta">{{ $assignment['teacher_name'] }} • {{ $assignment['quizzes_count'] }} kuis</p>
                                    </div>
                                    @if($assignment['quizzes_count'] > 0)
                                        <span class="cs-locked" title="Penugasan memiliki kuis, sehingga tidak bisa dihapus.">Terkunci</span>
                                    @else
                                        <form action="{{ route('admin.class-subjects.destroy', $assignment['id']) }}" method="POST" data-confirm="Hapus penugasan {{ $classItem['name'] }} — {{ $assignment['subject_name'] }} ({{ $assignment['teacher_name'] }})?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="cs-delete" aria-label="Hapus penugasan {{ $assignment['subject_name'] }} di kelas {{ $classItem['name'] }}">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <p class="cs-muted">Belum ada guru pengampu untuk mata pelajaran apa pun.</p>
                            @endforelse

                            @if(count($classItem['missing_subjects']) > 0)
                                <p class="cs-section-label">Belum ada guru <span class="badge badge-amber">{{ count($classItem['missing_subjects']) }}</span></p>
                                <p class="cs-muted cs-hint">Klik mapel untuk mengisi pengampunya lewat form.</p>
                                <div class="cs-chip-row">
                                    @foreach($classItem['missing_subjects'] as $missing)
                                        <button type="button" class="cs-chip-add" @click="prefill({{ $classItem['id'] }}, {{ $missing['id'] }})" aria-label="Isi guru untuk {{ $missing['name'] }} di kelas {{ $classItem['name'] }}">+ {{ $missing['name'] }}</button>
                                    @endforeach
                                </div>
                            @endif

                            <div class="cs-card-footer">
                                <button type="button" class="btn btn-secondary btn-xs" @click="prefill({{ $classItem['id'] }}, '')">Tambah mapel ke kelas ini</button>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="card empty-state" x-show="visibleClassCount === 0" x-cloak>
                    <p>Tidak ada kelas yang cocok dengan pencarian atau filter ini.</p>
                    <button type="button" class="btn btn-secondary btn-xs mt-1" @click="resetFilters()">Reset pencarian dan filter</button>
                </div>
            </section>
        </div>
    @else
        <div class="card empty-state">
            <p>Belum ada semester aktif. Aktifkan semester terlebih dahulu untuk mengatur pengampu mapel.</p>
            <a href="{{ route('admin.semesters.index') }}" class="font-semibold text-emerald-800">Kelola semester →</a>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    function classSubjectBoard(classes, subjects, teachers, initialClassId, initialSubjectId, initialTeacherId) {
        const toId = (value) => (value === '' || value === null || value === undefined) ? '' : Number(value);

        return {
            classes: classes || [],
            subjects: subjects || [],
            teachers: teachers || [],
            classId: toId(initialClassId),
            subjectId: toId(initialSubjectId),
            teacherId: toId(initialTeacherId),
            search: '',
            status: 'all',
            notice: '',

            init() {
                if (this.classId !== '' && this.subjectId === '') {
                    this.notice = 'Kelas sudah dipilih. Pilih mata pelajaran dan guru pengampu.';
                }
            },

            get selectedClass() {
                return this.classes.find((item) => Number(item.id) === Number(this.classId)) || null;
            },

            get assignedSubjectIds() {
                return this.selectedClass ? this.selectedClass.assignments.map((assignment) => Number(assignment.subject_id)) : [];
            },

            isAssigned(subjectId) {
                return this.assignedSubjectIds.includes(Number(subjectId));
            },

            get emptyClassCount() {
                return this.classes.filter((item) => item.assignment_count === 0).length;
            },

            get incompleteClassCount() {
                return this.classes.filter((item) => item.missing_subject_count > 0 || item.duplicate_subject_count > 0).length;
            },

            get completeClassCount() {
                return this.classes.filter((item) => item.assignment_count > 0
                    && item.missing_subject_count === 0
                    && item.duplicate_subject_count === 0).length;
            },

            isVisible(index) {
                const item = this.classes[index];
                if (! item) {
                    return false;
                }

                const term = this.search.trim().toLocaleLowerCase();
                const searchable = [item.name].concat(
                    item.assignments.map((assignment) => assignment.subject_name + ' ' + assignment.teacher_name),
                    item.missing_subjects.map((subject) => subject.name)
                );
                const matchesSearch = ! term || searchable.some((value) => String(value).toLocaleLowerCase().includes(term));
                const isComplete = item.assignment_count > 0 && item.missing_subject_count === 0 && item.duplicate_subject_count === 0;
                const matchesStatus = this.status === 'all'
                    || (this.status === 'empty' && item.assignment_count === 0)
                    || (this.status === 'incomplete' && ! isComplete)
                    || (this.status === 'complete' && isComplete);

                return matchesSearch && matchesStatus;
            },

            get visibleClassCount() {
                return this.classes.filter((_, index) => this.isVisible(index)).length;
            },

            statusLabel(index) {
                const item = this.classes[index];
                if (! item || item.assignment_count === 0) {
                    return 'Belum ada penugasan';
                }

                return item.missing_subject_count > 0 || item.duplicate_subject_count > 0 ? 'Belum lengkap' : 'Lengkap';
            },

            statusClass(index) {
                const item = this.classes[index];
                if (! item || item.assignment_count === 0) {
                    return 'cs-status-empty';
                }

                return item.missing_subject_count > 0 || item.duplicate_subject_count > 0 ? 'cs-status-incomplete' : 'cs-status-complete';
            },

            fillStep(item) {
                if (! item || this.subjects.length === 0) {
                    return 0;
                }

                return Math.min(100, Math.max(0, Math.round((item.assigned_subject_count / this.subjects.length) * 10) * 10));
            },

            prefill(classId, subjectId) {
                this.classId = Number(classId);
                this.subjectId = toId(subjectId);
                this.teacherId = '';
                this.notice = this.subjectId
                    ? 'Kelas dan mata pelajaran sudah terisi. Pilih guru pengampu, lalu simpan.'
                    : 'Kelas sudah terisi. Pilih mata pelajaran dan guru pengampu, lalu simpan.';

                this.$nextTick(() => {
                    const panel = this.$refs.formPanel;
                    if (! panel) {
                        return;
                    }

                    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    const target = panel.querySelector(this.subjectId ? 'select[name="teacher_id"]' : 'select[name="subject_id"]');
                    if (target) {
                        target.focus({ preventScroll: true });
                    }
                });
            },

            resetForm() {
                this.classId = '';
                this.subjectId = '';
                this.teacherId = '';
                this.notice = '';
            },

            resetFilters() {
                this.search = '';
                this.status = 'all';
            },
        };
    }
</script>
@endpush
