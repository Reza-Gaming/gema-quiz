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
        // 1. Siswa mulai kuis lalu keluar fullscreen
        $this->actingAs($this->siswa);
        $this->post("/siswa/quizzes/{$this->quiz->id}/start");
        $attempt = QuizAttempt::where('quiz_id', $this->quiz->id)->where('student_id', $this->siswa->id)->first();

        $this->postJson("/siswa/attempts/{$attempt->id}/log-violation", [
            'violation_type' => 'exit_fullscreen',
            'description'    => 'Keluar layar penuh pada soal 1',
        ]);

        // 2. Guru membuka Live Monitoring
        $this->actingAs($this->guru);

        $this->get("/guru/quizzes/{$this->quiz->id}/live")->assertStatus(200);

        // 3. Guru memanggil live-data endpoint
        $response = $this->getJson("/guru/quizzes/{$this->quiz->id}/live-data");
        $response->assertStatus(200);

        $data = $response->json();
        $this->assertEquals(1, $data['summary']['out_of_fullscreen_count']);
        $this->assertEquals(1, $data['summary']['violation_students_count']);

        $studentInfo = collect($data['students'])->firstWhere('student_id', $this->siswa->id);
        $this->assertNotNull($studentInfo);
        $this->assertFalse($studentInfo['is_in_fullscreen']);
        $this->assertEquals(1, $studentInfo['violation_count']);
        $this->assertEquals('exit_fullscreen', $studentInfo['latest_violation']['type']);
    }
}

