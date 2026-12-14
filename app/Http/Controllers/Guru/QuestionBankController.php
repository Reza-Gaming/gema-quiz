<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\SemesterFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionBankController extends Controller
{
    /**
     * Tampilkan Bank Soal Guru (terkumpul dari seluruh paket kuis & mata pelajaran)
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $selectedSemester = SemesterFilter::resolve($request);
        $semesterOptions = SemesterFilter::options();
        $selectedSemesterId = $selectedSemester?->id;

        // Ambil ID kuis milik guru
        $quizIds = Quiz::query();
        if ($user->role !== 'admin') {
            $quizIds->where('teacher_id', $user->id);
        }
        SemesterFilter::constrainQuizzes($quizIds, $selectedSemester);
        $teacherQuizzes = $quizIds->with(['subject', 'schoolClass'])->get();
        $targetQuizIds = $teacherQuizzes->pluck('id');

        // Query bank butir soal
        $questionsQuery = Question::whereIn('quiz_id', $targetQuizIds)
            ->with(['quiz.subject', 'quiz.schoolClass', 'options']);

        if ($request->filled('type')) {
            $questionsQuery->where('type', $request->query('type'));
        }

        if ($request->filled('subject_id')) {
            $questionsQuery->whereHas('quiz', function ($q) use ($request) {
                $q->where('subject_id', $request->query('subject_id'));
            });
        }

        if ($request->filled('difficulty')) {
            $questionsQuery->where('difficulty', $request->query('difficulty'));
        }

        if ($request->filled('topic')) {
            $questionsQuery->where('topic', 'like', '%' . $request->query('topic') . '%');
        }

        if ($request->filled('search')) {
            $questionsQuery->where('question_text', 'like', '%' . $request->query('search') . '%');
        }

        $questions = $questionsQuery->latest()->paginate(15)->withQueryString();
        $subjects = Subject::orderBy('name')->get();

        $totalQuestions = Question::whereIn('quiz_id', $targetQuizIds)->count();
        $totalMc = Question::whereIn('quiz_id', $targetQuizIds)->where('type', 'multiple_choice')->count();
        $totalEssay = Question::whereIn('quiz_id', $targetQuizIds)->where('type', 'essay')->count();

        $topics = Question::whereIn('quiz_id', $targetQuizIds)
            ->whereNotNull('topic')
            ->where('topic', '!=', '')
            ->distinct()
            ->orderBy('topic')
            ->pluck('topic');

        return view('guru.bank.index', compact(
            'questions',
            'teacherQuizzes',
            'subjects',
            'topics',
            'totalQuestions',
            'totalMc',
            'totalEssay',
            'semesterOptions',
            'selectedSemesterId'
        ));
    }

    /**
     * Salin butir soal (beserta pilihan jawabannya) ke paket kuis lain milik guru.
     */
    public function copy(Request $request, Question $question): RedirectResponse
    {
        $user = Auth::user();
        $sourceQuiz = $question->quiz;

        if ($user->role !== 'admin' && $sourceQuiz->teacher_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke soal ini.');
        }

        $validated = $request->validate([
            'target_quiz_id' => [
                'required',
                'integer',
                Rule::exists('quizzes', 'id')->where(function ($query) use ($user) {
                    if ($user->role !== 'admin') {
                        $query->where('teacher_id', $user->id);
                    }
                }),
            ],
        ]);

        if ((int) $validated['target_quiz_id'] === (int) $question->quiz_id) {
            return back()->with('error', 'Soal sudah berada di kuis tujuan. Pilih kuis lain.');
        }

        $targetQuiz = Quiz::findOrFail($validated['target_quiz_id']);
        $question->load('options');

        DB::transaction(function () use ($question, $targetQuiz) {
            $copy = Question::create([
                'quiz_id' => $targetQuiz->id,
                'type' => $question->type,
                'question_text' => $question->question_text,
                'topic' => $question->topic,
                'difficulty' => $question->difficulty,
                'image_path' => $question->image_path,
                'score_weight' => $question->score_weight,
                'grading_guidelines' => $question->grading_guidelines,
            ]);

            foreach ($question->options as $option) {
                $copy->options()->create([
                    'option_label' => $option->option_label,
                    'option_text' => $option->option_text,
                    'is_correct' => $option->is_correct,
                ]);
            }
        });

        AuditLogger::log(
            'question.copy',
            "Menyalin soal dari kuis '{$sourceQuiz->title}' ke '{$targetQuiz->title}'.",
            $targetQuiz,
            ['source_question_id' => $question->id, 'target_quiz_id' => $targetQuiz->id],
        );

        return back()->with('success', "Soal berhasil disalin ke kuis '{$targetQuiz->title}'.");
    }
}
