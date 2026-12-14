<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuizAutoCloseTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private SchoolClass $class;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::create(['name' => 'XII RPL 1', 'academic_year' => '2026/2027']);
        $this->subject = Subject::create(['code' => 'KK', 'name' => 'Konsentrasi Keahlian']);

        $this->guru = User::create([
            'name' => 'Guru Auto Close',
            'username' => 'guru-auto-close',
            'email' => 'guru-auto-close@example.test',
            'password' => Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
        ]);
    }

    public function test_command_closes_only_expired_published_quizzes(): void
    {
        $expired = $this->makeQuiz('Kuis Kedaluwarsa', 'published', now()->subHours(2), now()->subHour());
        $active = $this->makeQuiz('Kuis Masih Aktif', 'published', now()->subHour(), now()->addHour());
        $draft = $this->makeQuiz('Draft Kedaluwarsa', 'draft', now()->subHours(2), now()->subHour());

        $this->artisan('quizzes:close-expired')
            ->expectsOutput('1 kuis ditutup otomatis.')
            ->assertSuccessful();

        $this->assertSame('closed', $expired->fresh()->status);
        $this->assertSame('published', $active->fresh()->status);
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_expired_quiz_is_closed_automatically_when_user_opens_a_page(): void
    {
        $admin = User::create([
            'name' => 'Admin Auto Close',
            'username' => 'admin-auto-close',
            'email' => 'admin-auto-close@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $expired = $this->makeQuiz('Kuis Kedaluwarsa Lazy', 'published', now()->subHours(2), now()->subHour());
        $active = $this->makeQuiz('Kuis Masih Aktif Lazy', 'published', now()->subHour(), now()->addHour());

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertSame('closed', $expired->fresh()->status);
        $this->assertSame('published', $active->fresh()->status);
    }

    private function makeQuiz(string $title, string $status, $start, $end): Quiz
    {
        return Quiz::create([
            'teacher_id' => $this->guru->id,
            'subject_id' => $this->subject->id,
            'class_id' => $this->class->id,
            'title' => $title,
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => 60,
            'weight_mc' => 100,
            'weight_essay' => 0,
            'status' => $status,
        ]);
    }
}
