<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FullscreenMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $guru;
    protected User $siswa;
    protected SchoolClass $class;
    protected Subject $subject;
    protected Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'PWPB', 'name' => 'Pemrograman Web']);

        $this->guru = User::create([
            'name'      => 'Budi Guru',
            'username'  => 'guru1',
            'email'     => 'guru@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $this->siswa = User::create([
            'name'      => 'Ahmad Siswa',
            'username'  => 'siswa1',
            'email'     => 'siswa@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        StudentClass::create(['student_id' => $this->siswa->id, 'class_id' => $this->class->id]);

        $this->quiz = Quiz::create([
            'teacher_id'       => $this->guru->id,
            'subject_id'       => $this->subject->id,
            'class_id'         => $this->class->id,
            'title'            => 'Kuis Ujian Web Dasar',
            'start_time'       => now()->subHour(),
            'end_time'         => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc'        => 100,
            'weight_essay'     => 0,
            'status'           => 'published',
        ]);

        $q = Question::create([
            'quiz_id'       => $this->quiz->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Soal 1',
            'score_weight'  => 10,
        ]);
        QuestionOption::create(['question_id' => $q->id, 'option_label' => 'A', 'option_text' => 'Opsi A', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q->id, 'option_label' => 'B', 'option_text' => 'Opsi B', 'is_correct' => false]);
    }

    public function test_student_attempt_initializes_with_fullscreen_and_zero_violations(): void
    {
        $this->actingAs($this->siswa);

        $response = $this->post("/siswa/quizzes/{$this->quiz->id}/start");
        $response->assertRedirect();

        $attempt = QuizAttempt::where('quiz_id', $this->quiz->id)->where('student_id', $this->siswa->id)->first();
        $this->assertNotNull($attempt);
        $this->assertTrue($attempt->is_in_fullscreen);
        $this->assertEquals(0, $attempt->violation_count);
        $this->assertNotNull($attempt->last_activity_at);
    }

    public function test_exit_fullscreen_violation_is_recorded_and_flagged(): void
    {
        $this->actingAs($this->siswa);
        $this->post("/siswa/quizzes/{$this->quiz->id}/start");
        $attempt = QuizAttempt::where('quiz_id', $this->quiz->id)->where('student_id', $this->siswa->id)->first();

        // Siswa keluar dari fullscreen
        $response = $this->postJson("/siswa/attempts/{$attempt->id}/log-violation", [
            'violation_type' => 'exit_fullscreen',
            'description'    => 'Keluar dari mode fullscreen pada butir soal nomor 1',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success'          => true,
            'violation_count'  => 1,
            'is_in_fullscreen' => false,
        ]);

        $attempt->refresh();
        $this->assertFalse($attempt->is_in_fullscreen);
        $this->assertEquals(1, $attempt->violation_count);
        $this->assertCount(1, $attempt->violations);
        $this->assertEquals('exit_fullscreen', $attempt->violations->first()->violation_type);
    }

    public function test_student_heartbeat_updates_fullscreen_status(): void
    {
        $this->actingAs($this->siswa);
        $this->post("/siswa/quizzes/{$this->quiz->id}/start");
        $attempt = QuizAttempt::where('quiz_id', $this->quiz->id)->where('student_id', $this->siswa->id)->first();

        // Tandai keluar fullscreen
        $this->postJson("/siswa/attempts/{$attempt->id}/log-violation", [
            'violation_type' => 'exit_fullscreen',
        ]);
        $this->assertFalse($attempt->fresh()->is_in_fullscreen);

        // Siswa kembali ke fullscreen dan heartbeat mengirim status true
        $response = $this->postJson("/siswa/attempts/{$attempt->id}/heartbeat", [
            'is_in_fullscreen' => true,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success'          => true,
            'is_in_fullscreen' => true,
        ]);

        $this->assertTrue($attempt->fresh()->is_in_fullscreen);
    }

    public function test_teacher_can_view_live_monitoring_and_detect_out_of_fullscreen(): void
    {
        $this->quiz->update([
            'weight_mc' => 70,
            'weight_essay' => 30,
        ]);
        Question::create([
            'quiz_id' => $this->quiz->id,
            'type' => 'essay',
            'question_text' => 'Soal esai',
            'score_weight' => 10,
        ]);
        $unstartedStudent = User::create([
            'name' => 'Aaron Siswa',
            'username' => 'siswa2',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'is_active' => true,
        ]);
        StudentClass::create([
            'student_id' => $unstartedStudent->id,
            'class_id' => $this->class->id,
        ]);

        // 1. Siswa mulai kuis lalu keluar fullscreen
        $this->actingAs($this->siswa);
        $this->post("/siswa/quizzes/{$this->quiz->id}/start");
        $attempt = QuizAttempt::where('quiz_id', $this->quiz->id)->where('student_id', $this->siswa->id)->first();

        $this->postJson("/siswa/attempts/{$attempt->id}/log-violation", [
            'violation_type' => 'exit_fullscreen',
            'description'    => 'Keluar layar penuh pada soal 1',
        ]);

        $mcQuestion = $this->quiz->multipleChoiceQuestions()->firstOrFail();
        $this->postJson("/siswa/attempts/{$attempt->id}/save-answer", [
            'question_id' => $mcQuestion->id,
            'selected_option_id' => $mcQuestion->correctOption()->firstOrFail()->id,
        ])->assertOk();

        $essayQuestion = $this->quiz->essayQuestions()->firstOrFail();
        $this->postJson("/siswa/attempts/{$attempt->id}/save-answer", [
            'question_id' => $essayQuestion->id,
            'essay_answer' => '',
        ])->assertOk();

        // 2. Guru membuka Live Monitoring
        $this->actingAs($this->guru);

        $this->get("/guru/quizzes/{$this->quiz->id}/live")
            ->assertStatus(200)
            ->assertSee(route('guru.quizzes.show', $this->quiz) . '#pengaturan', false)
            ->assertSee('Kembali')
            ->assertDontSee('Daftar Peserta')
            ->assertSee('Soal dikerjakan')
            ->assertSee('s.live_score', false);

        // 3. Guru memanggil live-data endpoint
        $response = $this->getJson("/guru/quizzes/{$this->quiz->id}/live-data");
        $response->assertStatus(200);

        $data = $response->json();
        $this->assertEquals(1, $data['summary']['out_of_fullscreen_count']);
        $this->assertEquals(1, $data['summary']['violation_students_count']);
        $this->assertEquals($this->siswa->id, $data['students'][0]['student_id']);

        $studentInfo = collect($data['students'])->firstWhere('student_id', $this->siswa->id);
        $this->assertNotNull($studentInfo);
        $this->assertFalse($studentInfo['is_in_fullscreen']);
        $this->assertEquals(1, $studentInfo['violation_count']);
        $this->assertEquals('exit_fullscreen', $studentInfo['latest_violation']['type']);
        $this->assertEquals(1, $studentInfo['answered_questions']);
        $this->assertEquals(2, $studentInfo['total_questions']);
        $this->assertEquals(70.0, (float) $studentInfo['live_score']);
        $this->assertSame('Nilai sementara PG', $studentInfo['score_label']);
        $this->assertSame('Belum termasuk komponen esai', $studentInfo['score_note']);

        $unstartedInfo = collect($data['students'])->firstWhere('student_id', $unstartedStudent->id);
        $this->assertEquals(0, $unstartedInfo['answered_questions']);
        $this->assertEquals(2, $unstartedInfo['total_questions']);
    }

    public function test_exam_page_separates_multiple_choice_and_essay_questions(): void
    {
        $quiz = Quiz::create([
            'teacher_id'       => $this->guru->id,
            'subject_id'       => $this->subject->id,
            'class_id'         => $this->class->id,
            'title'            => 'Kuis Campuran PG dan Esai',
            'start_time'       => now()->subHour(),
            'end_time'         => now()->addHour(),
            'duration_minutes' => 60,
            'weight_mc'        => 50,
            'weight_essay'     => 50,
            'status'           => 'published',
        ]);

        foreach (['PG SATU', 'PG DUA'] as $text) {
            $question = Question::create([
                'quiz_id'       => $quiz->id,
                'type'          => 'multiple_choice',
                'question_text' => $text,
                'score_weight'  => 25,
            ]);
            QuestionOption::create(['question_id' => $question->id, 'option_label' => 'A', 'option_text' => 'Benar', 'is_correct' => true]);
            QuestionOption::create(['question_id' => $question->id, 'option_label' => 'B', 'option_text' => 'Salah', 'is_correct' => false]);
        }

        foreach (['ESAI SATU', 'ESAI DUA'] as $text) {
            Question::create([
                'quiz_id'       => $quiz->id,
                'type'          => 'essay',
                'question_text' => $text,
                'score_weight'  => 25,
            ]);
        }

        $this->actingAs($this->siswa);
        $this->post("/siswa/quizzes/{$quiz->id}/start")->assertRedirect();

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $this->siswa->id)->firstOrFail();

        $response = $this->get("/siswa/attempts/{$attempt->id}");
        $response->assertOk();
        $response->assertSee('Pilihan Ganda');
        $response->assertSee('Esai');
        $response->assertSee('Tandai Soal Ini (Tidak Yakin)');
        $response->assertDontSee('Sudah dijawab');
        $response->assertDontSee('Sedang dibuka');

        $html = $response->getContent();

        // Nomor soal dimulai ulang per jenis: PG No. 1-2 dan Esai No. 1-2.
        $this->assertSame(2, substr_count($html, 'type_no: 1'));
        $this->assertSame(2, substr_count($html, 'type_no: 2'));
        $this->assertSame(4, substr_count($html, 'type_total: 2'));

        // Seluruh soal PG tampil lebih dulu, diikuti seluruh soal esai.
        $lastMcPosition = max(strpos($html, 'PG SATU'), strpos($html, 'PG DUA'));
        $firstEssayPosition = min(strpos($html, 'ESAI SATU'), strpos($html, 'ESAI DUA'));

        $this->assertNotFalse($lastMcPosition);
        $this->assertNotFalse($firstEssayPosition);
        $this->assertLessThan($firstEssayPosition, $lastMcPosition);
    }
}

