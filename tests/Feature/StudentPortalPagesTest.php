<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentPortalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected SchoolClass $class;

    protected Subject $subject;

    protected User $guru;

    protected User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);

        $this->guru = User::create([
            'name' => 'Budi Santoso',
            'username' => 'guru1',
            'email' => 'guru@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->siswa = User::create([
            'name' => 'Ahmad Siswa',
            'username' => 'siswa1',
            'email' => 'siswa1@gemabangsa.sch.id',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create(['student_id' => $this->siswa->id, 'class_id' => $this->class->id]);
    }

    public function test_guest_is_redirected_from_student_portal_pages(): void
    {
        $this->get(route('siswa.quizzes.index'))->assertRedirect(route('login'));
        $this->get(route('siswa.results.index'))->assertRedirect(route('login'));
        $this->get(route('siswa.statistics.index'))->assertRedirect(route('login'));
        $this->get(route('siswa.schedule.index'))->assertRedirect(route('login'));
    }

    public function test_student_can_open_all_new_portal_pages(): void
    {
        $this->createQuiz([
            'title' => 'Kuis PHP Dasar',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        $this->createQuiz([
            'title' => 'Kuis Basis Data',
            'start_time' => now()->addDays(3),
            'end_time' => now()->addDays(3)->addHour(),
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index'))
            ->assertOk()
            ->assertSee('Kuis Saya')
            ->assertSee('Kuis PHP Dasar');

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', ['tab' => 'upcoming']))
            ->assertOk()
            ->assertSee('Kuis Basis Data');

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index'))
            ->assertOk()
            ->assertSee('Hasil & Nilai')
            ->assertSee('Daftar Pengerjaan Kuis');

        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index'))
            ->assertOk()
            ->assertSee('Statistik nilai')
            ->assertSee(route('siswa.statistics.index'));

        $this->actingAs($this->siswa)
            ->get(route('siswa.schedule.index'))
            ->assertOk()
            ->assertSee('Jadwal Kuis')
            ->assertSee('Kuis PHP Dasar')
            ->assertSee('Kuis Basis Data');
    }

    public function test_quiz_tab_and_search_filters_are_applied(): void
    {
        $this->createQuiz([
            'title' => 'Kuis Algoritma',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        $this->createQuiz([
            'title' => 'Kuis Jaringan',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', ['tab' => 'available', 'search' => 'Algoritma']))
            ->assertOk()
            ->assertSee('Kuis Algoritma')
            ->assertDontSee('Kuis Jaringan');

        // Kuis mendatang hanya muncul pada tab mendatang.
        $this->createQuiz([
            'title' => 'Kuis Pemrograman Lanjut',
            'start_time' => now()->addDays(2),
            'end_time' => now()->addDays(2)->addHour(),
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', ['tab' => 'upcoming']))
            ->assertOk()
            ->assertSee('Kuis Pemrograman Lanjut')
            ->assertDontSee('Kuis Algoritma');
    }

    public function test_recent_quiz_history_is_visible_on_default_quiz_page(): void
    {
        $quiz = $this->createQuiz([
            'title' => 'Kuis Riwayat Default',
        ]);

        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'final_score' => 90,
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index'))
            ->assertOk()
            ->assertSee('Riwayat pengerjaan terbaru')
            ->assertSee('Kuis Riwayat Default')
            ->assertSee('Lihat semua riwayat')
            ->assertViewHas('historySemesterId', Semester::current()->id)
            ->assertViewHas('historyAttempts', fn ($attempts) => $attempts->total() === 1);
    }

    public function test_student_can_explicitly_choose_all_periods(): void
    {
        $currentQuiz = $this->createQuiz(['title' => 'Kuis Periode Berjalan']);
        $academicYear = AcademicYear::create(['name' => '2025/2026', 'is_active' => false]);
        $semester = Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Ganjil',
            'is_active' => false,
        ]);
        $oldClass = SchoolClass::create([
            'name' => 'X RPL Lama',
            'academic_year' => '2025/2026',
            'academic_year_id' => $academicYear->id,
        ]);
        $assignment = ClassSubject::create([
            'class_id' => $oldClass->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $semester->id,
        ]);
        $oldQuiz = $this->createQuiz([
            'class_id' => $oldClass->id,
            'class_subject_id' => $assignment->id,
            'title' => 'Kuis Tahun Lama',
            'start_time' => now()->subYear(),
            'end_time' => now()->subYear()->addHour(),
        ]);

        foreach ([$currentQuiz, $oldQuiz] as $quiz) {
            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $this->siswa->id,
                'attempt_number' => 1,
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'status' => 'completed',
                'final_score' => 80,
            ]);
        }

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', [
                'tab' => 'history',
                'semester_id' => '',
            ]))
            ->assertOk()
            ->assertViewHas('historySemesterId', null)
            ->assertViewHas('wantsAllPeriods', true)
            ->assertSee('Kuis Periode Berjalan')
            ->assertSee('Kuis Tahun Lama');
    }

    public function test_results_default_to_current_period(): void
    {
        $currentSemester = Semester::current();
        $currentYear = $currentSemester->academicYear;
        $oldYear = AcademicYear::create(['name' => '2025/2026', 'is_active' => false]);
        $oldSemester = Semester::create([
            'academic_year_id' => $oldYear->id,
            'name' => 'Ganjil',
            'is_active' => false,
        ]);

        $currentAssignment = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $currentSemester->id,
        ]);
        $oldAssignment = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $oldSemester->id,
        ]);

        $currentQuiz = $this->createQuiz([
            'title' => 'Kuis Periode Berjalan',
            'class_subject_id' => $currentAssignment->id,
        ]);
        $oldQuiz = $this->createQuiz([
            'title' => 'Kuis Tahun Lama',
            'class_subject_id' => $oldAssignment->id,
        ]);

        foreach ([$currentQuiz, $oldQuiz] as $quiz) {
            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $this->siswa->id,
                'attempt_number' => 1,
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'status' => 'completed',
                'final_score' => 80,
            ]);
        }

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index'))
            ->assertOk()
            ->assertViewHas('selectedSemesterId', $currentSemester->id)
            ->assertViewHas('selectedAcademicYearId', $currentYear->id)
            ->assertViewHas('selectedQuizId', $currentQuiz->id)
            ->assertViewHas('gradedAttempts', fn ($attempts) => $attempts->count() === 1
                && (int) $attempts->first()->quiz_id === $currentQuiz->id)
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 1);
    }

    public function test_student_can_filter_quiz_history_by_academic_year_and_semester(): void
    {
        $academicYear = AcademicYear::create([
            'name' => '2025/2026',
            'starts_on' => '2025-07-01',
            'ends_on' => '2026-06-30',
            'is_active' => false,
        ]);
        $ganjil = Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Ganjil',
            'starts_on' => '2025-07-01',
            'ends_on' => '2025-12-31',
        ]);
        $genap = Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Genap',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-06-30',
        ]);
        $gradeXClass = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $academicYear->name,
            'academic_year_id' => $academicYear->id,
        ]);

        foreach ([$ganjil, $genap] as $index => $semester) {
            $assignment = ClassSubject::create([
                'class_id' => $gradeXClass->id,
                'subject_id' => $this->subject->id,
                'teacher_id' => $this->guru->id,
                'semester_id' => $semester->id,
            ]);
            $quiz = $this->createQuiz([
                'class_id' => $gradeXClass->id,
                'class_subject_id' => $assignment->id,
                'title' => 'Kuis Kelas X '.($index === 0 ? 'Ganjil' : 'Genap'),
                'start_time' => now()->subYear(),
                'end_time' => now()->subYear()->addHour(),
            ]);

            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $this->siswa->id,
                'attempt_number' => 1,
                'started_at' => now()->subYear(),
                'submitted_at' => now()->subYear()->addMinutes(30),
                'status' => 'completed',
                'final_score' => 80 + $index,
            ]);
        }

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', [
                'tab' => 'history',
                'academic_year_id' => $academicYear->id,
            ]))
            ->assertOk()
            ->assertSee('Riwayat pengerjaan kuis')
            ->assertSee('Kuis Kelas X Ganjil')
            ->assertSee('Kuis Kelas X Genap')
            ->assertViewHas('counts', fn ($counts) => $counts['history'] === 2)
            ->assertViewHas('historyAttempts', fn ($attempts) => $attempts->total() === 2);

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', [
                'tab' => 'history',
                'semester_id' => $ganjil->id,
            ]))
            ->assertOk()
            ->assertSee('Kuis Kelas X Ganjil')
            ->assertDontSee('Kuis Kelas X Genap')
            ->assertViewHas('historyAcademicYearId', $academicYear->id)
            ->assertViewHas('historySemesterId', $ganjil->id)
            ->assertViewHas('counts', fn ($counts) => $counts['history'] === 1)
            ->assertViewHas('historyAttempts', fn ($attempts) => $attempts->total() === 1);
    }

    public function test_period_filter_also_applies_to_worked_quiz_tabs(): void
    {
        $academicYear = AcademicYear::create([
            'name' => '2025/2026',
            'starts_on' => '2025-07-01',
            'ends_on' => '2026-06-30',
            'is_active' => false,
        ]);
        $ganjil = Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => 'Ganjil',
            'starts_on' => '2025-07-01',
            'ends_on' => '2025-12-31',
            'is_active' => false,
        ]);
        $oldClass = SchoolClass::create([
            'name' => 'X RPL 1',
            'academic_year' => $academicYear->name,
            'academic_year_id' => $academicYear->id,
        ]);
        StudentClass::create(['student_id' => $this->siswa->id, 'class_id' => $oldClass->id]);
        $assignment = ClassSubject::create([
            'class_id' => $oldClass->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $ganjil->id,
        ]);

        $oldQuiz = $this->createQuiz([
            'class_id' => $oldClass->id,
            'class_subject_id' => $assignment->id,
            'title' => 'Kuis Lama 2025 Ganjil',
            'start_time' => now()->subYear(),
            'end_time' => now()->subYear()->addHour(),
        ]);
        $currentQuiz = $this->createQuiz([
            'title' => 'Kuis Tahun Ini',
            'start_time' => now()->subDay(),
            'end_time' => now()->subDay()->addHour(),
        ]);

        foreach ([$oldQuiz, $currentQuiz] as $quiz) {
            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $this->siswa->id,
                'attempt_number' => 1,
                'started_at' => now()->subYear(),
                'submitted_at' => now()->subYear()->addMinutes(30),
                'status' => 'completed',
                'final_score' => 80,
            ]);
        }

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', [
                'tab' => 'history',
                'academic_year_id' => $academicYear->id,
            ]))
            ->assertOk()
            ->assertSee('Kuis Lama 2025 Ganjil')
            ->assertDontSee('Kuis Tahun Ini')
            ->assertViewHas('counts', fn ($counts) => $counts['history'] === 1);

        $this->actingAs($this->siswa)
            ->get(route('siswa.quizzes.index', [
                'tab' => 'completed',
                'academic_year_id' => $academicYear->id,
            ]))
            ->assertOk()
            ->assertSee('Kuis Lama 2025 Ganjil')
            ->assertDontSee('Kuis Tahun Ini')
            ->assertSee('Semua periode')
            ->assertViewHas('counts', fn ($counts) => $counts['completed'] === 1);
    }

    public function test_results_page_shows_pending_and_hidden_scores(): void
    {
        $hiddenQuiz = $this->createQuiz([
            'title' => 'Kuis Tersembunyi',
            'show_result' => false,
        ]);

        QuizAttempt::create([
            'quiz_id' => $hiddenQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 80,
            'essay_score' => 10,
            'final_score' => 90,
        ]);

        $pendingQuiz = $this->createQuiz([
            'title' => 'Kuis Menunggu Koreksi',
            'show_result' => true,
        ]);

        QuizAttempt::create([
            'quiz_id' => $pendingQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(20),
            'status' => 'grading_pending',
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index'))
            ->assertOk()
            ->assertSee('Kuis Tersembunyi')
            ->assertSee('Disembunyikan')
            ->assertSee('Kuis Menunggu Koreksi')
            ->assertSee('Menunggu penilaian')
            ->assertSee('1 nilai sudah dinilai tetapi belum diumumkan')
            ->assertDontSee('90,0');

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Kuis Menunggu Koreksi')
            ->assertDontSee('Kuis Tersembunyi');
    }

    public function test_results_filter_applies_to_statistics_and_attempts(): void
    {
        $year = AcademicYear::where('name', '2026/2027')->firstOrFail();
        $ganjil = $year->semesters()->where('name', 'Ganjil')->firstOrFail();
        $genap = $year->semesters()->where('name', 'Genap')->firstOrFail();
        $nextYear = AcademicYear::create(['name' => '2027/2028']);
        $nextYearSemester = Semester::create([
            'academic_year_id' => $nextYear->id,
            'name' => 'Ganjil',
        ]);
        $mathSubject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);

        $programmingGanjil = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $ganjil->id,
        ]);
        $mathGanjil = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $mathSubject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $ganjil->id,
        ]);
        $programmingGenap = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $genap->id,
        ]);
        $programmingNextYear = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $nextYearSemester->id,
        ]);

        $targetQuiz = $this->createQuiz([
            'title' => 'Pemrograman Ganjil',
            'class_subject_id' => $programmingGanjil->id,
            'show_result' => true,
        ]);
        $otherSubjectQuiz = $this->createQuiz([
            'title' => 'Matematika Ganjil',
            'subject_id' => $mathSubject->id,
            'class_subject_id' => $mathGanjil->id,
            'show_result' => true,
        ]);
        $sameSubjectNextSemesterQuiz = $this->createQuiz([
            'title' => 'Pemrograman Genap',
            'class_subject_id' => $programmingGenap->id,
            'show_result' => true,
        ]);
        $otherYearQuiz = $this->createQuiz([
            'title' => 'Pemrograman Tahun Depan',
            'class_subject_id' => $programmingNextYear->id,
            'show_result' => true,
        ]);

        foreach ([
            [$targetQuiz, 'completed', 88],
            [$otherSubjectQuiz, 'completed', 40],
            [$sameSubjectNextSemesterQuiz, 'completed', 92],
            [$otherYearQuiz, 'completed', 30],
        ] as [$quiz, $status, $score]) {
            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $this->siswa->id,
                'attempt_number' => 1,
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'status' => $status,
                'final_score' => $score,
            ]);
        }

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index', [
                'academic_year_id' => $year->id,
                'subject_id' => $this->subject->id,
                'quiz_id' => $targetQuiz->id,
            ]))
            ->assertOk()
            ->assertSee('Pilih ujian')
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertDontSee('Semua ujian')
            ->assertSee('Filter tahun ajaran & semester')
            ->assertSee('Semua periode')
            ->assertSee('Filter mata pelajaran')
            ->assertSee('Urutkan waktu ujian')
            ->assertSee('Waktu ujian terbaru')
            ->assertSee('Waktu ujian terlama')
            ->assertDontSee('Filter kelas')
            ->assertViewHas('selectedAcademicYearId', $year->id)
            ->assertViewHas('selectedQuizId', $targetQuiz->id)
            ->assertViewHas('subjectId', $this->subject->id)
            ->assertViewHas('quizOptions', fn ($options) => $options->count() === 4)
            ->assertViewHas('gradedAttempts', fn ($attempts) => $attempts->count() === 2)
            ->assertViewHas('averageScore', 90.0)
            ->assertViewHas('scoreDistribution', fn ($distribution) => $distribution['85–100'] === 2)
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 1);

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index', [
                'academic_year_id' => $year->id,
                'semester_id' => $ganjil->id,
                'subject_id' => $this->subject->id,
            ]))
            ->assertOk()
            ->assertViewHas('selectedAcademicYearId', $year->id)
            ->assertViewHas('selectedSemesterId', $ganjil->id)
            ->assertViewHas('gradedAttempts', fn ($attempts) => $attempts->count() === 1)
            ->assertViewHas('averageScore', 88.0)
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 1)
            ->assertSee('Pemrograman Ganjil')
            ->assertSee('Filter tahun ajaran & semester');
    }

    public function test_student_can_select_a_single_exam_from_the_popup(): void
    {
        $year = AcademicYear::where('name', '2026/2027')->firstOrFail();
        $selectedQuiz = $this->createQuiz([
            'title' => 'Ujian Pilihan Siswa',
            'start_time' => now()->subDay(),
        ]);
        $otherQuiz = $this->createQuiz([
            'title' => 'Ujian Lain Siswa',
            'start_time' => now(),
        ]);

        foreach ([[$selectedQuiz, 82], [$otherQuiz, 54]] as [$quiz, $score]) {
            QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $this->siswa->id,
                'attempt_number' => 1,
                'started_at' => now()->subHour(),
                'submitted_at' => now()->subMinutes(30),
                'status' => 'completed',
                'final_score' => $score,
            ]);
        }

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index', [
                'academic_year_id' => $year->id,
                'subject_id' => $this->subject->id,
            ]))
            ->assertOk()
            ->assertViewHas('selectedQuizId', $otherQuiz->id)
            ->assertViewHas('gradedAttempts', fn ($attempts) => $attempts->count() === 2)
            ->assertViewHas('averageScore', 68.0)
            ->assertViewHas('trendData', fn ($trendData) => $trendData->count() === 2);

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index', [
                'academic_year_id' => $year->id,
                'subject_id' => $this->subject->id,
                'quiz_id' => $selectedQuiz->id,
            ]))
            ->assertOk()
            ->assertViewHas('selectedQuizId', $selectedQuiz->id)
            ->assertViewHas('quizOptions', fn ($options) => $options->count() === 2)
            ->assertViewHas('gradedAttempts', fn ($attempts) => $attempts->count() === 2)
            ->assertViewHas('averageScore', 68.0)
            ->assertViewHas('attempts', fn ($attempts) => $attempts->total() === 1 && $attempts->first()->quiz_id === $selectedQuiz->id)
            ->assertDontSee('Semua ujian')
            ->assertSee('x-for="option in visibleQuizzes"', false);
    }

    public function test_results_filter_clears_subject_unavailable_in_selected_year(): void
    {
        $year = AcademicYear::where('name', '2026/2027')->firstOrFail();
        $genap = $year->semesters()->where('name', 'Genap')->firstOrFail();
        $mathSubject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
        $mathGenap = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $mathSubject->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => $genap->id,
        ]);
        $quiz = $this->createQuiz([
            'title' => 'Matematika Genap',
            'subject_id' => $mathSubject->id,
            'class_subject_id' => $mathGenap->id,
            'show_result' => true,
        ]);

        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'final_score' => 80,
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index', [
                'academic_year_id' => $year->id,
                'subject_id' => $this->subject->id,
            ]))
            ->assertOk()
            ->assertViewHas('selectedAcademicYearId', $year->id)
            ->assertViewHas('subjectId', null)
            ->assertViewHas('gradedAttempts', fn ($attempts) => $attempts->count() === 1)
            ->assertSee('Matematika Genap');
    }

    public function test_result_page_uses_effective_component_limits_for_single_question_type_quiz(): void
    {
        $quiz = $this->createQuiz([
            'title' => 'Kuis Hanya Pilihan Ganda',
            'weight_mc' => 50,
            'weight_essay' => 50,
        ]);

        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Soal pilihan ganda.',
            'score_weight' => 50,
        ]);

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'mc_score' => 100,
            'essay_score' => 0,
            'final_score' => 100,
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.result', $attempt))
            ->assertOk()
            ->assertSee('Nilai Akhir Ujian')
            ->assertSee('Bobot efektif PG: 100%')
            ->assertDontSee('Bobot efektif Esai')
            ->assertSee('100,00');
    }

    public function test_result_page_redirects_back_to_exam_when_attempt_is_still_in_progress(): void
    {
        $quiz = $this->createQuiz(['title' => 'Kuis Sedang Dikerjakan']);

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now(),
            'submitted_at' => null,
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.attempts.result', $attempt))
            ->assertRedirect(route('siswa.attempts.take', $attempt));
    }

    public function test_student_statistics_only_include_the_current_students_published_scores(): void
    {
        $visibleQuiz = $this->createQuiz(['title' => 'Kuis Terbuka']);
        QuizAttempt::create([
            'quiz_id' => $visibleQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'final_score' => 80,
        ]);

        $hiddenQuiz = $this->createQuiz([
            'title' => 'Kuis Belum Diumumkan',
            'show_result' => false,
        ]);
        QuizAttempt::create([
            'quiz_id' => $hiddenQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(20),
            'status' => 'completed',
            'final_score' => 25,
        ]);

        $otherStudent = User::create([
            'name' => 'Siswa Lain',
            'username' => 'siswa2',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        $otherQuiz = $this->createQuiz(['title' => 'Kuis Milik Siswa Lain']);
        QuizAttempt::create([
            'quiz_id' => $otherQuiz->id,
            'student_id' => $otherStudent->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(15),
            'status' => 'completed',
            'final_score' => 98,
        ]);

        $pendingQuiz = $this->createQuiz(['title' => 'Kuis Menunggu']);
        QuizAttempt::create([
            'quiz_id' => $pendingQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(10),
            'status' => 'grading_pending',
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index'))
            ->assertOk()
            ->assertSee('Kuis Terbuka')
            ->assertSee('80,0')
            ->assertSee('Ada 1 nilai yang belum diumumkan')
            ->assertSee('1 pengerjaan masih menunggu penilaian')
            ->assertDontSee('Kuis Belum Diumumkan')
            ->assertDontSee('Kuis Milik Siswa Lain')
            ->assertDontSee('25,0')
            ->assertDontSee('98,0');
    }

    public function test_student_statistics_and_results_use_each_teachers_kkm(): void
    {
        $this->guru->update(['kkm' => 85]);

        $quiz = $this->createQuiz([
            'title' => 'Kuis KKM Guru',
            'show_result' => true,
        ]);
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'final_score' => 80,
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index'))
            ->assertOk()
            ->assertViewHas('kkmLabel', '85')
            ->assertViewHas('passedCount', 0)
            ->assertSeeText('Ketuntasan (KKM 85)');

        $this->actingAs($this->siswa)
            ->get(route('siswa.results.index'))
            ->assertOk()
            ->assertViewHas('kkmLabel', '85')
            ->assertViewHas('passedCount', 0)
            ->assertSeeText('Tuntas (KKM 85)');
    }

    public function test_student_statistics_render_empty_state_without_scores(): void
    {
        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index'))
            ->assertOk()
            ->assertSee('Statistik akan tersedia setelah nilai kuis diumumkan.')
            ->assertSee('Grafik akan tampil setelah Anda memiliki nilai yang diumumkan.')
            ->assertSee('Nilai tertinggi')
            ->assertSee('—');
    }

    public function test_student_can_filter_statistics_by_subject(): void
    {
        $programmingQuiz = $this->createQuiz(['title' => 'Kuis Pemrograman', 'show_result' => true]);
        QuizAttempt::create([
            'quiz_id' => $programmingQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHours(2),
            'submitted_at' => now()->subHour(),
            'status' => 'completed',
            'final_score' => 90,
        ]);

        $mathSubject = Subject::create(['code' => 'MTK', 'name' => 'Matematika']);
        $mathQuiz = $this->createQuiz([
            'title' => 'Kuis Matematika',
            'subject_id' => $mathSubject->id,
            'show_result' => true,
        ]);
        QuizAttempt::create([
            'quiz_id' => $mathQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(30),
            'status' => 'completed',
            'final_score' => 60,
        ]);

        $hiddenMathQuiz = $this->createQuiz([
            'title' => 'Nilai Matematika Belum Diumumkan',
            'subject_id' => $mathSubject->id,
            'show_result' => false,
        ]);
        QuizAttempt::create([
            'quiz_id' => $hiddenMathQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(20),
            'status' => 'completed',
            'final_score' => 40,
        ]);

        $pendingMathQuiz = $this->createQuiz([
            'title' => 'Kuis Matematika Menunggu',
            'subject_id' => $mathSubject->id,
        ]);
        QuizAttempt::create([
            'quiz_id' => $pendingMathQuiz->id,
            'student_id' => $this->siswa->id,
            'attempt_number' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => now()->subMinutes(10),
            'status' => 'grading_pending',
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.statistics.index', ['subject_id' => $mathSubject->id]))
            ->assertOk()
            ->assertSee('Filter mata pelajaran')
            ->assertSee('Matematika')
            ->assertSee('Kuis Matematika')
            ->assertDontSee('Kuis Pemrograman')
            ->assertDontSee('Nilai Matematika Belum Diumumkan')
            ->assertSee('Ada 1 nilai yang belum diumumkan')
            ->assertSee('1 pengerjaan masih menunggu penilaian')
            ->assertSee('60,0')
            ->assertDontSee('90,0');
    }

    public function test_guru_bank_lists_questions_and_can_filter_by_type(): void
    {
        $quiz = $this->createQuiz(['title' => 'Kuis Bank Soal']);

        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question_text' => 'Apa itu variabel?',
            'score_weight' => 50,
        ]);

        Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'essay',
            'question_text' => 'Jelaskan konsep pemrograman berorientasi objek.',
            'score_weight' => 50,
        ]);

        $this->actingAs($this->guru)
            ->get(route('guru.bank.index'))
            ->assertOk()
            ->assertSee('Bank Soal')
            ->assertSee('Apa itu variabel?')
            ->assertSee('Jelaskan konsep pemrograman berorientasi objek.');

        $this->actingAs($this->guru)
            ->get(route('guru.bank.index', ['type' => 'essay']))
            ->assertOk()
            ->assertSee('Jelaskan konsep pemrograman berorientasi objek.')
            ->assertDontSee('Apa itu variabel?');
    }

    public function test_student_cannot_access_question_bank(): void
    {
        $this->actingAs($this->siswa)
            ->get(route('guru.bank.index'))
            ->assertStatus(403);

        $this->actingAs($this->guru)
            ->get(route('siswa.statistics.index'))
            ->assertStatus(403);
    }

    private function createQuiz(array $overrides = []): Quiz
    {
        return Quiz::create(array_merge([
            'teacher_id' => $this->guru->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'title' => 'Kuis Contoh',
            'instructions' => 'Kerjakan dengan teliti.',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc' => 50,
            'weight_essay' => 50,
            'show_result' => true,
            'status' => 'published',
        ], $overrides));
    }
}
