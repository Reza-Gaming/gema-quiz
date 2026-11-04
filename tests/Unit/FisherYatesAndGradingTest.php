<?php

namespace Tests\Unit;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use App\Services\FisherYatesService;
use App\Services\QuizGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FisherYatesAndGradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_fisher_yates_shuffle_preserves_all_elements_and_length(): void
    {
        $service = new FisherYatesService();
        $original = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
        
        $shuffled = $service->shuffle($original);

        $this->assertCount(count($original), $shuffled);
        // Memastikan semua elemen asli ada tepat satu kali
        sort($original);
        $sortedShuffled = $shuffled;
        sort($sortedShuffled);
        $this->assertEquals($original, $sortedShuffled);
    }

    public function test_fisher_yates_attempt_initialization_is_consistent_and_idempotent(): void
    {
        $this->seed();

        $quiz = Quiz::first();
        $student = User::where('role', 'siswa')->first();

        $attempt = QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'student_id'     => $student->id,
            'attempt_number' => 1,
            'started_at'     => now(),
            'status'         => 'in_progress',
        ]);

        $service = new FisherYatesService();
        $service->initializeAttemptQuestions($attempt);

        $initialOrder = $attempt->attemptQuestions()->pluck('question_id')->all();
        $this->assertCount($quiz->questions()->count(), $initialOrder);

        // Panggil kembali (misal saat refresh)
        $service->initializeAttemptQuestions($attempt);
        $reloadedOrder = $attempt->attemptQuestions()->pluck('question_id')->all();

        // Urutan tidak boleh berubah saat dibuka kembali
        $this->assertEquals($initialOrder, $reloadedOrder);
    }

    public function test_quiz_grading_formula_and_pending_status_match_prd(): void
    {
        $this->seed();

        $quiz = Quiz::where('weight_mc', 40)->where('weight_essay', 60)->first();
        $student = User::where('role', 'siswa')->first();

        $attempt = QuizAttempt::create([
            'quiz_id'        => $quiz->id,
            'student_id'     => $student->id,
            'attempt_number' => 1,
            'started_at'     => now(),
            'status'         => 'in_progress',
        ]);

        // Jawab seluruh soal PG dengan benar (4 soal PG @ 10 poin = 40 poin max)
        $mcQuestions = $quiz->questions()->where('type', 'multiple_choice')->get();
        foreach ($mcQuestions as $q) {
            $correctOption = $q->correctOption;
            StudentAnswer::create([
                'quiz_attempt_id'    => $attempt->id,
                'question_id'        => $q->id,
                'selected_option_id' => $correctOption->id,
            ]);
        }

        // Siswa menjawab 2 soal esai
        $essayQuestions = $quiz->questions()->where('type', 'essay')->get();
        foreach ($essayQuestions as $eq) {
            StudentAnswer::create([
                'quiz_attempt_id' => $attempt->id,
                'question_id'     => $eq->id,
                'essay_answer'    => 'Ini jawaban esai siswa.',
            ]);
        }

        $gradingService = new QuizGradingService();
        // 1. Nilai PG otomatis
        $gradingService->gradeMultipleChoice($attempt);
        $gradingService->calculateFinalScore($attempt);

        $attempt->refresh();

        // Karena esai belum dinilai guru, status harus grading_pending dan final_score belum ditampilkan
        $this->assertEquals('grading_pending', $attempt->status);
        $this->assertEquals(40.00, (float) $attempt->mc_score); // Kontribusi PG penuh = 40
        $this->assertNull($attempt->final_score);

        // 2. Guru menilai esai (misal total esai 50 dari 60 poin max)
        $teacher = User::where('role', 'guru')->first();
        // Soal esai 1 (max 30): guru beri 25
        // Soal esai 2 (max 30): guru beri 25
        foreach ($essayQuestions as $eq) {
            $answer = StudentAnswer::where('quiz_attempt_id', $attempt->id)->where('question_id', $eq->id)->first();
            \App\Models\EssayGrade::create([
                'student_answer_id' => $answer->id,
                'teacher_id'        => $teacher->id,
                'score'             => 25.00,
                'graded_at'         => now(),
            ]);
        }

        // Hitung ulang nilai
        $gradingService->calculateFinalScore($attempt);
        $attempt->refresh();

        // Poin perolehan esai = 50 / 60 * 60 = 50
        // Nilai akhir = 40 + 50 = 90
        $this->assertEquals('completed', $attempt->status);
        $this->assertEquals(50.00, (float) $attempt->essay_score);
        $this->assertEquals(90.00, (float) $attempt->final_score);
    }
}

