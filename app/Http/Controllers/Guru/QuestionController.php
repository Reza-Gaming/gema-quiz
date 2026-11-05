<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function create(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        return view('guru.quizzes.questions.create', compact('quiz'));
    }

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $type = $request->input('type');

        if ($type === 'multiple_choice') {
            $validated = $request->validate([
                'type'                 => ['required', 'in:multiple_choice'],
                'question_text'        => ['required', 'string'],
                'score_weight'         => ['required', 'numeric', 'min:0.1'],
                'options'              => ['required', 'array', 'min:2'],
                'options.*'            => ['required', 'string'],
                'correct_option_index' => ['required', 'integer'],
            ]);

            DB::transaction(function () use ($quiz, $validated) {
                $question = Question::create([
                    'quiz_id'       => $quiz->id,
                    'type'          => 'multiple_choice',
                    'question_text' => $validated['question_text'],
                    'score_weight'  => $validated['score_weight'],
                ]);

                $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                foreach ($validated['options'] as $idx => $optText) {
                    QuestionOption::create([
                        'question_id'  => $question->id,
                        'option_label' => $labels[$idx] ?? chr(65 + $idx),
                        'option_text'  => $optText,
                        'is_correct'   => ((int) $validated['correct_option_index'] === (int) $idx),
                    ]);
                }
            });
        } elseif ($type === 'essay') {
            $validated = $request->validate([
                'type'               => ['required', 'in:essay'],
                'question_text'      => ['required', 'string'],
                'score_weight'       => ['required', 'numeric', 'min:0.1'],
                'grading_guidelines' => ['nullable', 'string'],
            ]);

            Question::create([
                'quiz_id'            => $quiz->id,
                'type'               => 'essay',
                'question_text'      => $validated['question_text'],
                'score_weight'       => $validated['score_weight'],
                'grading_guidelines' => $validated['grading_guidelines'] ?? null,
            ]);
        } else {
            return back()->with('error', 'Tipe soal tidak valid.');
        }

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Butir soal berhasil ditambahkan.');
    }

    public function edit(Question $question): View
    {
        $this->authorizeQuiz($question->quiz);

        $question->load('options');
        $quiz = $question->quiz;

        return view('guru.quizzes.questions.edit', compact('question', 'quiz'));
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $quiz = $question->quiz;
        $this->authorizeQuiz($quiz);

        if ($question->isMultipleChoice()) {
            $validated = $request->validate([
                'question_text'        => ['required', 'string'],
                'score_weight'         => ['required', 'numeric', 'min:0.1'],
                'options'              => ['required', 'array', 'min:2'],
                'options.*'            => ['required', 'string'],
                'correct_option_index' => ['required', 'integer'],
            ]);

            DB::transaction(function () use ($question, $validated) {
                $question->update([
                    'question_text' => $validated['question_text'],
                    'score_weight'  => $validated['score_weight'],
                ]);

                // Reset and recreate options
                $question->options()->delete();
                $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                foreach ($validated['options'] as $idx => $optText) {
                    QuestionOption::create([
                        'question_id'  => $question->id,
                        'option_label' => $labels[$idx] ?? chr(65 + $idx),
                        'option_text'  => $optText,
                        'is_correct'   => ((int) $validated['correct_option_index'] === (int) $idx),
                    ]);
                }
            });
        } else {
            $validated = $request->validate([
                'question_text'      => ['required', 'string'],
                'score_weight'       => ['required', 'numeric', 'min:0.1'],
                'grading_guidelines' => ['nullable', 'string'],
            ]);

            $question->update([
                'question_text'      => $validated['question_text'],
                'score_weight'       => $validated['score_weight'],
                'grading_guidelines' => $validated['grading_guidelines'] ?? null,
            ]);
        }

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Butir soal berhasil diperbarui.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $quiz = $question->quiz;
        $this->authorizeQuiz($quiz);

        $question->delete();

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Soal berhasil dihapus.');
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        if (Auth::user()->role === 'admin') {
            return;
        }

        if ($quiz->teacher_id !== Auth::id()) {
            abort(403, 'Akses Ditolak: Anda bukan pemilik kuis ini.');
        }
    }
}

