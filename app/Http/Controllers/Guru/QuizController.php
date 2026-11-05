<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = Auth::user();

        $quizzes = Quiz::where('teacher_id', $teacher->id)
            ->with(['subject', 'schoolClass'])
            ->withCount(['questions', 'attempts'])
            ->latest()
            ->paginate(10);

        return view('guru.quizzes.index', compact('quizzes'));
    }

    public function create(): View
    {
        $subjects = Subject::orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();

        return view('guru.quizzes.create', compact('subjects', 'classes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject_id'       => ['required', 'exists:subjects,id'],
            'class_id'         => ['required', 'exists:classes,id'],
            'title'            => ['required', 'string', 'max:255'],
            'instructions'     => ['nullable', 'string'],
            'start_time'       => ['required', 'date'],
            'end_time'         => ['required', 'date', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'weight_mc'        => ['required', 'integer', 'min:0', 'max:100'],
            'weight_essay'     => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        if (($validated['weight_mc'] + $validated['weight_essay']) !== 100) {
            return back()->withInput()->withErrors([
                'weight_mc' => 'Total bobot PG dan Esai harus tepat berjumlah 100. (Saat ini: ' . ($validated['weight_mc'] + $validated['weight_essay']) . ')',
            ]);
        }

        $quiz = Quiz::create([
            'teacher_id'       => Auth::id(),
            'subject_id'       => $validated['subject_id'],
            'class_id'         => $validated['class_id'],
            'title'            => $validated['title'],
            'instructions'     => $validated['instructions'] ?? null,
            'start_time'       => $validated['start_time'],
            'end_time'         => $validated['end_time'],
            'duration_minutes' => $validated['duration_minutes'],
            'weight_mc'        => $validated['weight_mc'],
            'weight_essay'     => $validated['weight_essay'],
            'status'           => 'draft',
        ]);

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', "Kuis '{$quiz->title}' berhasil dibuat. Silakan tambahkan butir soal.");
    }

    public function show(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject', 'schoolClass', 'questions.options']);
        $quiz->loadCount(['attempts', 'questions']);

        $mcQuestions = $quiz->questions->where('type', 'multiple_choice');
        $essayQuestions = $quiz->questions->where('type', 'essay');

        return view('guru.quizzes.show', compact('quiz', 'mcQuestions', 'essayQuestions'));
    }

    public function edit(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $subjects = Subject::orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get();

        return view('guru.quizzes.edit', compact('quiz', 'subjects', 'classes'));
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $validated = $request->validate([
            'subject_id'       => ['required', 'exists:subjects,id'],
            'class_id'         => ['required', 'exists:classes,id'],
            'title'            => ['required', 'string', 'max:255'],
            'instructions'     => ['nullable', 'string'],
            'start_time'       => ['required', 'date'],
            'end_time'         => ['required', 'date', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'weight_mc'        => ['required', 'integer', 'min:0', 'max:100'],
            'weight_essay'     => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        if (($validated['weight_mc'] + $validated['weight_essay']) !== 100) {
            return back()->withInput()->withErrors([
                'weight_mc' => 'Total bobot PG dan Esai harus tepat berjumlah 100.',
            ]);
        }

        $quiz->update($validated);

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Pengaturan kuis berhasil diperbarui.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $title = $quiz->title;
        $quiz->delete();

        return redirect()->route('guru.quizzes.index')
            ->with('success', "Kuis '{$title}' berhasil dihapus.");
    }

    public function publish(Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($quiz->questions()->count() === 0) {
            return back()->with('error', 'Kuis tidak dapat diterbitkan karena belum memiliki butir soal.');
        }

        $quiz->update(['status' => 'published']);

        return back()->with('success', "Kuis '{$quiz->title}' berhasil diterbitkan! Siswa di kelas sasaran sekarang dapat mengaksesnya saat jadwal tiba.");
    }

    public function close(Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $quiz->update(['status' => 'closed']);

        return back()->with('success', "Kuis '{$quiz->title}' telah ditutup.");
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        if (Auth::user()->role === 'admin') {
            return;
        }

        if ($quiz->teacher_id !== Auth::id()) {
            abort(403, 'Akses Ditolak: Anda bukan pembuat kuis ini.');
        }
    }
}

