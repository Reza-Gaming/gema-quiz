<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\Semester;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\StudentAnswer;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcceptanceCriteriaTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $guru;
    protected User $siswa1;
    protected User $siswa2;
    protected SchoolClass $classXRpl1;
    protected SchoolClass $classXiTkj1;
    protected Subject $subjectPwpb;
    protected ClassSubject $classSubject;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Master Data
        $this->classXRpl1 = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $this->classXiTkj1 = SchoolClass::create(['name' => 'XI TKJ 1', 'academic_year' => '2026/2027']);
        $this->subjectPwpb = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web dan Perangkat Bergerak']);

        // 2. Setup Users
        $this->admin = User::create([
            'name'      => 'Admin Sekolah',
            'username'  => 'admin',
            'email'     => 'admin@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->guru = User::create([
            'name'      => 'Budi Santoso Guru',
            'username'  => 'guru1',
            'email'     => 'guru@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $this->siswa1 = User::create([
            'name'      => 'Ahmad Siswa 1',
            'username'  => 'siswa1',
            'email'     => 'siswa1@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $this->siswa2 = User::create([
            'name'      => 'Bunga Siswa 2 (Luar Kelas)',
            'username'  => 'siswa2',
            'email'     => 'siswa2@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        // Siswa 1 terdaftar di X RPL 1, Siswa 2 terdaftar di XI TKJ 1
        StudentClass::create(['student_id' => $this->siswa1->id, 'class_id' => $this->classXRpl1->id]);
        StudentClass::create(['student_id' => $this->siswa2->id, 'class_id' => $this->classXiTkj1->id]);

        // Penugasan mengajar pada periode berjalan (wajib saat membuat kuis).
        $this->classSubject = ClassSubject::create([
            'class_id' => $this->classXRpl1->id,
            'subject_id' => $this->subjectPwpb->id,
            'teacher_id' => $this->guru->id,
            'semester_id' => Semester::current()->id,
        ]);
    }

    /**
     * AC-01: Admin dapat login dan hanya mengakses fungsi administrasi.
     */
    public function test_ac_01_admin_login_and_access_control(): void
    {
        // 1. Login form can be accessed
        $this->get('/login')->assertStatus(200);

        // 2. Admin can login successfully
        $response = $this->post('/login', [
            'login'    => 'admin',
            'password' => 'password',
        ]);
        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->admin);

        // 3. Admin can access admin dashboard & admin users management
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($this->admin)->get('/admin/users')->assertStatus(200);

        // 4. Siswa is blocked from accessing admin routes (HTTP 403)
        $this->actingAs($this->siswa1)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($this->siswa1)->get('/admin/users')->assertStatus(403);
    }

    /**
     * AC-02: Guru dapat membuat kuis berisi soal PG dan esai.
     */
    public function test_ac_02_guru_can_create_quiz_with_mc_and_essay(): void
    {
        $this->actingAs($this->guru);

        // 1. Buat Kuis
        $quizResponse = $this->post('/guru/quizzes', [
            'class_subject_id' => $this->classSubject->id,
            'title'            => 'Kuis Sintaks Dasar PHP',
            'instructions'     => 'Kerjakan dengan teliti',
            'start_time'       => now()->subHour()->format('Y-m-d H:i:s'),
            'end_time'         => now()->addDays(2)->format('Y-m-d H:i:s'),
            'duration_minutes' => 60,
            'weight_mc'        => 40,
            'weight_essay'     => 60,
        ]);

        $quiz = Quiz::where('title', 'Kuis Sintaks Dasar PHP')->first();
        $this->assertNotNull($quiz);
        $quizResponse->assertRedirect("/guru/quizzes/{$quiz->id}");

        // 2. Tambah Soal Pilihan Ganda
        $this->post("/guru/quizzes/{$quiz->id}/questions", [
            'type'                 => 'multiple_choice',
            'question_text'        => 'Simbol variabel dalam PHP adalah?',
            'options'              => ['#', '@', '$', '&'],
            'correct_option_index' => 2, // '$' benar
        ])->assertRedirect("/guru/quizzes/{$quiz->id}");

        $mcQuestion = Question::where('quiz_id', $quiz->id)->where('type', 'multiple_choice')->first();
        $this->assertNotNull($mcQuestion);
        $this->assertEquals(4, $mcQuestion->options()->count());
        $this->assertEquals('$', $mcQuestion->correctOption->option_text);
        // Saat baru ada soal PG, bobot kuis otomatis menjadi PG 100% / Esai 0%.
        $this->assertEquals(100, $mcQuestion->score_weight);

        // 3. Tambah Soal Esai
        $this->post("/guru/quizzes/{$quiz->id}/questions", [
            'type'               => 'essay',
            'question_text'      => 'Jelaskan perbedaan GET dan POST!',
            'grading_guidelines' => 'GET di URL, POST di body.',
        ])->assertRedirect("/guru/quizzes/{$quiz->id}");

        // Setelah kedua jenis soal ada, guru mengatur kembali pembagian bobot.
        $this->patch(route('guru.quizzes.weights', $quiz), [
            'weight_mc' => 40,
            'weight_essay' => 60,
        ])->assertRedirect(route('guru.quizzes.show', $quiz));

        $essayQuestion = Question::where('quiz_id', $quiz->id)->where('type', 'essay')->first();
        $this->assertNotNull($essayQuestion);
        // Bobot soal otomatis mengikuti pembagian kuis (PG 40 / Esai 60).
        $this->assertEquals(60, $essayQuestion->score_weight);
        $this->assertEquals(40, $mcQuestion->fresh()->score_weight);

        // 4. Terbitkan Kuis
        $this->post("/guru/quizzes/{$quiz->id}/publish")->assertRedirect();
        $this->assertEquals('published', $quiz->fresh()->status);
    }

    /**
     * AC-03: Siswa kelas sasaran dapat mengakses kuis sesuai jadwal.
     * Siswa di luar kelas sasaran diblokir (403).
     */
    public function test_ac_03_student_access_restricted_by_class_and_schedule(): void
    {
        $quiz = Quiz::create([
            'teacher_id'       => $this->guru->id,
            'subject_id'       => $this->subjectPwpb->id,
            'class_id'         => $this->classXRpl1->id, // Khusus X RPL 1
            'title'            => 'Ujian Khusus Kelas X RPL 1',
            'start_time'       => now()->subHour(),
            'end_time'         => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc'        => 50,
            'weight_essay'     => 50,
            'status'           => 'published',
        ]);

        // 1. Siswa 1 (kelas X RPL 1) diizinkan mengakses kuis
        $this->actingAs($this->siswa1)->get("/siswa/quizzes/{$quiz->id}")->assertStatus(200);

        // 2. Siswa 2 (kelas XI TKJ 1) DITOLAK (HTTP 403)
        $this->actingAs($this->siswa2)->get("/siswa/quizzes/{$quiz->id}")->assertStatus(403);
    }

    /**
     * AC-04: Urutan soal teracak Fisher-Yates dan tidak berubah saat attempt dibuka kembali.
     */
    public function test_ac_04_fisher_yates_consistency_on_reopen(): void
    {
        $quiz = $this->createSampleQuiz();

        $this->actingAs($this->siswa1);

        // Siswa mulai kuis
        $this->post("/siswa/quizzes/{$quiz->id}/start")->assertRedirect();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $this->siswa1->id)->first();
        $this->assertNotNull($attempt);

        // Ambil urutan soal yang pertama kali digenerate
        $firstOrder = $attempt->attemptQuestions()->pluck('question_id')->all();
        $this->assertCount(4, $firstOrder);

        // Refresh / buka kembali halaman ujian
        $this->get("/siswa/attempts/{$attempt->id}")->assertStatus(200);

        // Pastikan urutan soal PERSIS SAMA (tidak diacak ulang)
        $secondOrder = $attempt->fresh()->attemptQuestions()->pluck('question_id')->all();
        $this->assertEquals($firstOrder, $secondOrder);
    }

    /**
     * AC-05, AC-07, AC-08: Penilaian otomatis PG, status menunggu penilaian jika ada esai, dan formula skor.
     */
    public function test_ac_05_ac_07_ac_08_auto_grade_mc_and_pending_essay_status(): void
    {
        $quiz = $this->createSampleQuiz(); // Bobot PG = 40, Bobot Esai = 60
        $this->actingAs($this->siswa1);

        $this->post("/siswa/quizzes/{$quiz->id}/start");
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $this->siswa1->id)->first();

        // Siswa menjawab seluruh 3 soal PG dengan benar (30 / 30 poin)
        $mcQuestions = Question::where('quiz_id', $quiz->id)->where('type', 'multiple_choice')->get();
        foreach ($mcQuestions as $mcQ) {
            $this->post("/siswa/attempts/{$attempt->id}/save-answer", [
                'question_id'        => $mcQ->id,
                'selected_option_id' => $mcQ->correctOption->id,
            ]);
        }

        $qEssay1 = Question::where('quiz_id', $quiz->id)->where('type', 'essay')->first();
        // Siswa menjawab esai
        $this->post("/siswa/attempts/{$attempt->id}/save-answer", [
            'question_id'  => $qEssay1->id,
            'essay_answer' => 'GET mengirim parameter di URL, POST di body pesan.',
        ]);

        // Siswa kumpulkan ujian (Submit)
        $this->post("/siswa/attempts/{$attempt->id}/submit")->assertRedirect("/siswa/attempts/{$attempt->id}/result");

        $attempt->refresh();

        // AC-05: Jawaban PG dinilai otomatis (30/30 * 40 = 40.00)
        $this->assertEquals(40.00, (float) $attempt->mc_score);

        // AC-08: Status harus 'grading_pending' dan final_score belum ada karena esai belum dinilai guru
        $this->assertEquals('grading_pending', $attempt->status);
        $this->assertNull($attempt->final_score);
    }

    /**
     * AC-06 & AC-07: Guru memeriksa jawaban esai, menyimpan nilai, dan sistem menghitung nilai akhir sesuai rumus.
     */
    public function test_ac_06_and_ac_07_guru_grades_essay_and_final_score_calculated(): void
    {
        $quiz = $this->createSampleQuiz();
        $this->actingAs($this->siswa1);

        $this->post("/siswa/quizzes/{$quiz->id}/start");
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $this->siswa1->id)->first();

        // Jawab seluruh 3 soal PG benar (30 / 30 poin)
        $mcQuestions = Question::where('quiz_id', $quiz->id)->where('type', 'multiple_choice')->get();
        foreach ($mcQuestions as $mcQ) {
            $this->post("/siswa/attempts/{$attempt->id}/save-answer", [
                'question_id'        => $mcQ->id,
                'selected_option_id' => $mcQ->correctOption->id,
            ]);
        }

        // Jawab Esai
        $qEssay1 = Question::where('quiz_id', $quiz->id)->where('type', 'essay')->first();
        $this->post("/siswa/attempts/{$attempt->id}/save-answer", [
            'question_id'  => $qEssay1->id,
            'essay_answer' => 'Jawaban esai yang sangat lengkap.',
        ]);

        $this->post("/siswa/attempts/{$attempt->id}/submit");
        $attempt->refresh();

        // Sekarang Guru melakukan penilaian esai (AC-06)
        $this->actingAs($this->guru);

        $this->get("/guru/attempts/{$attempt->id}/grade")->assertStatus(200);

        $studentAnswer = StudentAnswer::where('quiz_attempt_id', $attempt->id)
            ->where('question_id', $qEssay1->id)
            ->first();

        // Guru memberikan skor 50 dari maks 60 pada butir esai
        $this->post("/guru/attempts/{$attempt->id}/grade", [
            'grades' => [
                [
                    'answer_id' => $studentAnswer->id,
                    'score'     => 50.00,
                    'feedback'  => 'Sangat baik dan komprehensif.',
                ]
            ]
        ])->assertRedirect("/guru/quizzes/{$quiz->id}/attempts");

        $attempt->refresh();

        // AC-06 & AC-07:
        // Status berubah menjadi completed
        $this->assertEquals('completed', $attempt->status);
        // PG: (30 / 30 * 40) = 40.00
        // Esai: (50 / 60 * 60) = 50.00
        // Nilai Akhir: 40 + 50 = 90.00
        $this->assertEquals(40.00, (float) $attempt->mc_score);
        $this->assertEquals(50.00, (float) $attempt->essay_score);
        $this->assertEquals(90.00, (float) $attempt->final_score);
    }

    /**
     * AC-09: Siswa tidak dapat mengubah jawaban setelah attempt dikirim.
     */
    public function test_ac_09_student_cannot_modify_answers_after_submission(): void
    {
        $quiz = $this->createSampleQuiz();
        $this->actingAs($this->siswa1);

        $this->post("/siswa/quizzes/{$quiz->id}/start");
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $this->siswa1->id)->first();

        // Submit kuis
        $this->post("/siswa/attempts/{$attempt->id}/submit");
        $this->assertTrue($attempt->fresh()->isSubmitted());

        // Coba kirim perubahan jawaban setelah submit
        $qMc1 = Question::where('quiz_id', $quiz->id)->where('type', 'multiple_choice')->first();
        $response = $this->postJson("/siswa/attempts/{$attempt->id}/save-answer", [
            'question_id'        => $qMc1->id,
            'selected_option_id' => $qMc1->options->first()->id,
        ]);

        // Harus ditolak dengan status HTTP 403 Forbidden
        $response->assertStatus(403);
    }

    private function createSampleQuiz(): Quiz
    {
        $quiz = Quiz::create([
            'teacher_id'       => $this->guru->id,
            'subject_id'       => $this->subjectPwpb->id,
            'class_id'         => $this->classXRpl1->id,
            'title'            => 'Kuis Evaluasi Terpadu',
            'start_time'       => now()->subHour(),
            'end_time'         => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc'        => 40,
            'weight_essay'     => 60,
            'status'           => 'published',
        ]);

        // Soal PG 1
        $q1 = Question::create([
            'quiz_id'       => $quiz->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Simbol variabel PHP?',
            'score_weight'  => 10.00,
        ]);
        QuestionOption::create(['question_id' => $q1->id, 'option_label' => 'A', 'option_text' => '#', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q1->id, 'option_label' => 'B', 'option_text' => '$', 'is_correct' => true]);

        // Soal PG 2
        $q2 = Question::create([
            'quiz_id'       => $quiz->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Tag HTML header terbesar?',
            'score_weight'  => 10.00,
        ]);
        QuestionOption::create(['question_id' => $q2->id, 'option_label' => 'A', 'option_text' => '<h1>', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q2->id, 'option_label' => 'B', 'option_text' => '<h6>', 'is_correct' => false]);

        // Soal PG 3
        $q3 = Question::create([
            'quiz_id'       => $quiz->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Keyword pewarisan OOP?',
            'score_weight'  => 10.00,
        ]);
        QuestionOption::create(['question_id' => $q3->id, 'option_label' => 'A', 'option_text' => 'extends', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q3->id, 'option_label' => 'B', 'option_text' => 'implements', 'is_correct' => false]);

        // Soal Esai
        Question::create([
            'quiz_id'            => $quiz->id,
            'type'               => 'essay',
            'question_text'      => 'Jelaskan GET vs POST!',
            'score_weight'       => 60.00,
            'grading_guidelines' => 'Jelaskan perbedaan URL vs Body.',
        ]);

        return $quiz;
    }
}
