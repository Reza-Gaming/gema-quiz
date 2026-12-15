<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\QuestionWeightBalancer;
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
     * Tampilkan pilihan Bank Soal untuk menambahkan soal ke kuis tertentu.
     */
    public function picker(Request $request, Quiz $quiz): View|RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeTargetQuiz($quiz);

        if ($quiz->attempts()->exists()) {
            return redirect()->route('guru.quizzes.show', $quiz)
                ->with('error', 'Soal tidak dapat ditambahkan karena kuis sudah memiliki riwayat pengerjaan siswa. Nilai historis harus tetap utuh.');
        }

        $quiz->loadMissing(['subject', 'schoolClass']);

        $sourceQuizzesQuery = Quiz::query()->where('id', '!=', $quiz->id);
        if ($user->role !== 'admin') {
            $sourceQuizzesQuery->where('teacher_id', $user->id);
        }
        $sourceQuizzes = $sourceQuizzesQuery
            ->with('schoolClass')
            ->orderBy('title')
            ->get(['id', 'subject_id', 'class_id', 'title']);
        $sourceQuizIds = $sourceQuizzes->pluck('id');

        $subjects = Subject::whereIn('id', $sourceQuizzes->pluck('subject_id')->filter()->unique())
            ->orderBy('name')
            ->get();

        $questionsQuery = Question::query()
            ->whereIn('quiz_id', $sourceQuizIds)
            ->with(['quiz.subject', 'quiz.schoolClass', 'options']);

        if ($request->filled('search')) {
            $questionsQuery->where('question_text', 'like', '%' . $request->query('search') . '%');
        }

        if ($request->filled('type')) {
            $questionsQuery->where('type', $request->query('type'));
        }

        if ($request->filled('subject_id')) {
            $questionsQuery->whereHas('quiz', fn ($query) => $query->where('subject_id', $request->query('subject_id')));
        }

        if ($request->filled('quiz_id')) {
            $questionsQuery->where('quiz_id', $request->query('quiz_id'));
        }

        $questions = $questionsQuery->latest()->paginate(15)->withQueryString();
        $availableCount = Question::whereIn('quiz_id', $sourceQuizIds)->count();
        $sourceQuizCount = $sourceQuizzes->count();
        $pageQuestionIds = $questions->getCollection()->pluck('id')->values();

        return view('guru.quizzes.questions.bank', compact(
            'quiz',
            'questions',
            'subjects',
            'sourceQuizzes',
            'availableCount',
            'sourceQuizCount',
            'pageQuestionIds'
        ));
    }

    /**
     * Salin beberapa butir soal terpilih dari Bank Soal ke kuis tujuan.
     */
    public function copySelected(Request $request, Quiz $quiz, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $user = Auth::user();
        $this->authorizeTargetQuiz($quiz);

        if ($quiz->attempts()->exists()) {
            return back()->with('error', 'Soal tidak dapat ditambahkan karena kuis sudah memiliki riwayat pengerjaan siswa. Nilai historis harus tetap utuh.');
        }

        $validated = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'distinct'],
        ], [
            'question_ids.required' => 'Pilih minimal satu soal dari Bank Soal.',
            'question_ids.min' => 'Pilih minimal satu soal dari Bank Soal.',
            'question_ids.*.integer' => 'Pilihan soal tidak valid.',
            'question_ids.*.distinct' => 'Soal yang sama tidak dapat dipilih lebih dari sekali.',
        ]);

        $questionIds = array_values(array_map('intval', $validated['question_ids']));
        $questions = Question::with(['options', 'quiz'])
            ->whereIn('id', $questionIds)
            ->get();

        if ($questions->count() !== count($questionIds)) {
            return back()->withErrors(['question_ids' => 'Sebagian soal yang dipilih tidak ditemukan.']);
        }

        foreach ($questions as $question) {
            if ($user->role !== 'admin' && $question->quiz?->teacher_id !== $user->id) {
                abort(403, 'Anda tidak memiliki akses ke salah satu soal yang dipilih.');
            }

            if ((int) $question->quiz_id === (int) $quiz->id) {
                return back()->withErrors(['question_ids' => 'Soal yang sudah berada di kuis ini tidak dapat ditambahkan lagi.']);
            }
        }

        DB::transaction(function () use ($questions, $quiz, $weightBalancer) {
            foreach ($questions as $question) {
                $this->duplicateQuestion($question, $quiz);
            }

            $weightBalancer->rebalance($quiz);
        });

        $count = $questions->count();

        AuditLogger::log(
            'question.bank_add',
            "Menambahkan {$count} soal dari Bank Soal ke kuis '{$quiz->title}'.",
            $quiz,
            ['source_question_ids' => $questions->pluck('id')->all(), 'target_quiz_id' => $quiz->id],
        );

        return redirect()->route('guru.quizzes.show', $quiz)
            ->withFragment('questions')
            ->with('success', "{$count} soal berhasil ditambahkan dari Bank Soal.");
    }

    /**
     * Salin butir soal (beserta pilihan jawabannya) ke paket kuis lain milik guru.
     */
    public function copy(Request $request, Question $question, QuestionWeightBalancer $weightBalancer): RedirectResponse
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

        if ($targetQuiz->attempts()->exists()) {
            return back()->with('error', 'Soal tidak dapat ditambahkan karena kuis tujuan sudah memiliki riwayat pengerjaan siswa. Nilai historis harus tetap utuh.');
        }

        $question->load('options');

        DB::transaction(function () use ($question, $targetQuiz, $weightBalancer) {
            $this->duplicateQuestion($question, $targetQuiz);
            $weightBalancer->rebalance($targetQuiz);
        });

        AuditLogger::log(
            'question.copy',
            "Menyalin soal dari kuis '{$sourceQuiz->title}' ke '{$targetQuiz->title}'.",
            $targetQuiz,
            ['source_question_id' => $question->id, 'target_quiz_id' => $targetQuiz->id],
        );

        return back()->with('success', "Soal berhasil disalin ke kuis '{$targetQuiz->title}'.");
    }

    private function authorizeTargetQuiz(Quiz $quiz): void
    {
        if (Auth::user()->role !== 'admin' && $quiz->teacher_id !== Auth::id()) {
            abort(403, 'Akses Ditolak: Anda bukan pembuat kuis ini.');
        }
    }

    private function duplicateQuestion(Question $question, Quiz $targetQuiz): Question
    {
        $copy = Question::create([
            'quiz_id' => $targetQuiz->id,
            'type' => $question->type,
            'question_text' => $question->question_text,
            'topic' => $question->topic,
            'difficulty' => $question->difficulty,
            'image_path' => $question->image_path,
            'score_weight' => $question->score_weight,
            'grading_guidelines' => $question->grading_guidelines,
            'rubric' => $question->rubric,
        ]);

        foreach ($question->options as $option) {
            $copy->options()->create([
                'option_label' => $option->option_label,
                'option_text' => $option->option_text,
                'is_correct' => $option->is_correct,
            ]);
        }

        return $copy;
    }
}
