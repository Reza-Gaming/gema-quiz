<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\QuestionWeightBalancer;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = Auth::user();
        $academicSemester = Semester::current();

        $filters = $request->validate([
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
        ]);

        $teacherQuizzes = Quiz::where('teacher_id', $teacher->id)
            ->when($academicSemester, fn ($query) => $query->where(function ($periodQuery) use ($academicSemester) {
                $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $academicSemester->id))
                    ->orWhere(function ($legacyQuery) use ($academicSemester) {
                        $legacyQuery->whereNull('class_subject_id')
                            ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $academicSemester->academic_year_id));
                    });
            }));
        $classes = SchoolClass::whereIn('id', (clone $teacherQuizzes)->select('class_id')->distinct())
            ->orderBy('name')
            ->get();
        $subjects = Subject::whereIn('id', (clone $teacherQuizzes)->select('subject_id')->distinct())
            ->orderBy('name')
            ->get();

        $quizzesQuery = Quiz::where('teacher_id', $teacher->id)
            ->with(['subject', 'schoolClass', 'classSubject.semester'])
            ->withCount(['questions', 'attempts', 'remedialCodes']);
        if ($academicSemester) {
            $quizzesQuery->where(function ($periodQuery) use ($academicSemester) {
                $periodQuery->whereHas('classSubject', fn ($assignmentQuery) => $assignmentQuery->where('semester_id', $academicSemester->id))
                    ->orWhere(function ($legacyQuery) use ($academicSemester) {
                        $legacyQuery->whereNull('class_subject_id')
                            ->whereHas('schoolClass', fn ($classQuery) => $classQuery->where('academic_year_id', $academicSemester->academic_year_id));
                    });
            });
        }

        if (! empty($filters['class_id'])) {
            $quizzesQuery->where('class_id', $filters['class_id']);
        }

        if (! empty($filters['subject_id'])) {
            $quizzesQuery->where('subject_id', $filters['subject_id']);
        }

        $quizzes = $quizzesQuery->latest()->paginate(10)->withQueryString();

        return view('guru.quizzes.index', [
            'quizzes' => $quizzes,
            'classes' => $classes,
            'subjects' => $subjects,
            'selectedClassId' => $filters['class_id'] ?? '',
            'selectedSubjectId' => $filters['subject_id'] ?? '',
        ]);
    }

    public function create(): View
    {
        $academicSemester = Semester::current();
        $classSubjects = $academicSemester
            ? ClassSubject::with(['classroom', 'subject'])
                ->where('semester_id', $academicSemester->id)
                ->where('teacher_id', Auth::id())
                ->orderBy('class_id')
                ->orderBy('subject_id')
                ->get()
            : collect();
        $subjects = Subject::orderBy('name')->get();
        $classes = SchoolClass::when($academicSemester, fn ($query) => $query->where('academic_year_id', $academicSemester->academic_year_id))
            ->orderBy('name')
            ->get();

        return view('guru.quizzes.create', compact('subjects', 'classes', 'academicSemester', 'classSubjects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $academicSemester = Semester::current();
        if ($academicSemester) {
            $validated = $request->validate([
                'class_subject_id' => ['required', 'integer', Rule::exists('class_subjects', 'id')->where(fn ($query) => $query
                    ->where('semester_id', $academicSemester->id)
                    ->where('teacher_id', Auth::id()))],
                'title' => ['required', 'string', 'max:255'],
                'instructions' => ['nullable', 'string'],
                'start_time' => ['required', 'date'],
                'end_time' => ['required', 'date', 'after:start_time'],
                'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
                'weight_mc' => ['sometimes', 'integer', 'min:0', 'max:100'],
                'weight_essay' => ['sometimes', 'integer', 'min:0', 'max:100'],
            ]);
            $classSubject = ClassSubject::with(['classroom', 'subject'])->findOrFail($validated['class_subject_id']);
            $validated['class_id'] = $classSubject->class_id;
            $validated['subject_id'] = $classSubject->subject_id;
        } else {
            $validated = $request->validate([
                'subject_id' => ['required', 'exists:subjects,id'],
                'class_id' => ['required', 'exists:classes,id'],
                'title' => ['required', 'string', 'max:255'],
                'instructions' => ['nullable', 'string'],
                'start_time' => ['required', 'date'],
                'end_time' => ['required', 'date', 'after:start_time'],
                'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
                'weight_mc' => ['sometimes', 'integer', 'min:0', 'max:100'],
                'weight_essay' => ['sometimes', 'integer', 'min:0', 'max:100'],
            ]);
            $classSubject = null;
        }

        // Bobot diatur di halaman detail kuis. Nilai bawaan 50/50 dipakai
        // sampai guru mengubahnya.
        if (isset($validated['weight_mc'])) {
            $weightMc = (int) $validated['weight_mc'];
            $weightEssay = isset($validated['weight_essay']) ? (int) $validated['weight_essay'] : 100 - $weightMc;
        } elseif (isset($validated['weight_essay'])) {
            $weightEssay = (int) $validated['weight_essay'];
            $weightMc = 100 - $weightEssay;
        } else {
            $weightMc = 50;
            $weightEssay = 50;
        }

        if (($weightMc + $weightEssay) !== 100) {
            return back()->withInput()->withErrors([
                'weight_mc' => 'Total bobot PG dan Esai harus tepat berjumlah 100. (Saat ini: '.($weightMc + $weightEssay).')',
            ]);
        }

        $quiz = Quiz::create([
            'teacher_id' => Auth::id(),
            'subject_id' => $validated['subject_id'],
            'class_id' => $validated['class_id'],
            'class_subject_id' => $classSubject?->id,
            'title' => $validated['title'],
            'instructions' => $validated['instructions'] ?? null,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_minutes' => $validated['duration_minutes'],
            'weight_mc' => $weightMc,
            'weight_essay' => $weightEssay,
            'status' => 'draft',
            'shuffle_options' => true,
        ]);

        AuditLogger::log('quiz.create', "Membuat kuis '{$quiz->title}'.", $quiz, [
            'class_id' => $quiz->class_id,
            'subject_id' => $quiz->subject_id,
        ]);

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', "Kuis '{$quiz->title}' berhasil dibuat. Atur pembagian bobot nilai dan tambahkan butir soal.");
    }

    public function updateWeights(Request $request, Quiz $quiz, QuestionWeightBalancer $weightBalancer): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($quiz->attempts()->exists()) {
            return back()->withInput()->withErrors([
                'weight_mc' => 'Bobot nilai tidak dapat diubah karena kuis sudah memiliki riwayat pengerjaan siswa. Nilai historis harus tetap utuh.',
            ]);
        }

        $validated = $request->validate([
            'weight_mc' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_essay' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        if (($validated['weight_mc'] + $validated['weight_essay']) !== 100) {
            return back()->withInput()->withErrors([
                'weight_mc' => 'Total bobot PG dan Esai harus tepat berjumlah 100. (Saat ini: '.($validated['weight_mc'] + $validated['weight_essay']).')',
            ]);
        }

        if ((int) $validated['weight_mc'] === 0 && $quiz->questions()->where('type', 'multiple_choice')->exists()) {
            return back()->withInput()->withErrors([
                'weight_mc' => 'Kuis ini memiliki soal pilihan ganda, jadi bobot PG tidak boleh 0.',
            ]);
        }

        if ((int) $validated['weight_essay'] === 0 && $quiz->questions()->where('type', 'essay')->exists()) {
            return back()->withInput()->withErrors([
                'weight_essay' => 'Kuis ini memiliki soal esai, jadi bobot esai tidak boleh 0.',
            ]);
        }

        DB::transaction(function () use ($quiz, $validated, $weightBalancer) {
            $quiz->update([
                'weight_mc' => $validated['weight_mc'],
                'weight_essay' => $validated['weight_essay'],
            ]);

            $weightBalancer->rebalance($quiz);
        });

        AuditLogger::log('quiz.weights', "Mengubah pembagian bobot nilai kuis '{$quiz->title}'.", $quiz, [
            'weight_mc' => $quiz->weight_mc,
            'weight_essay' => $quiz->weight_essay,
        ]);

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Pembagian bobot nilai berhasil diperbarui. Bobot setiap soal sudah disesuaikan otomatis.');
    }

    public function updateSettings(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $validated = $request->validate([
            'show_result' => ['sometimes', 'boolean'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'require_fullscreen' => ['sometimes', 'boolean'],
            'max_violations' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'shuffle_options' => ['sometimes', 'boolean'],
        ]);

        if ($validated === []) {
            return back()->with('error', 'Tidak ada pengaturan ujian yang diubah.');
        }

        $quiz->update($validated);

        $messages = [];
        if (array_key_exists('show_result', $validated)) {
            $messages[] = $validated['show_result']
                ? 'Nilai langsung ditampilkan kepada siswa setelah ujian dikumpulkan.'
                : 'Nilai disembunyikan dari siswa sampai Anda menampilkannya kembali.';
        }
        if (array_key_exists('shuffle_questions', $validated)) {
            $messages[] = $validated['shuffle_questions']
                ? 'Urutan soal acak diaktifkan untuk attempt baru.'
                : 'Urutan soal acak dinonaktifkan. Soal baru akan tampil sesuai urutan pembuatan.';
        }
        if (array_key_exists('require_fullscreen', $validated)) {
            $messages[] = $validated['require_fullscreen']
                ? 'Mode Close Book aktif: siswa wajib fullscreen saat ujian.'
                : 'Mode Open Book aktif: siswa tidak wajib fullscreen.';
        }
        if (array_key_exists('max_violations', $validated)) {
            $messages[] = (int) $validated['max_violations'] > 0
                ? 'Ujian otomatis dikumpulkan setelah '.(int) $validated['max_violations'].' pelanggaran.'
                : 'Auto-submit karena pelanggaran dinonaktifkan.';
        }
        if (array_key_exists('shuffle_options', $validated)) {
            $messages[] = $validated['shuffle_options']
                ? 'Urutan pilihan jawaban diacak untuk attempt baru.'
                : 'Urutan pilihan jawaban kembali normal untuk attempt baru.';
        }

        AuditLogger::log('quiz.settings', "Mengubah pengaturan ujian kuis '{$quiz->title}'.", $quiz, $validated);

        return back()->withFragment('pengaturan')->with('success', implode(' ', $messages));
    }

    public function show(Quiz $quiz): View
    {
        $this->authorizeQuiz($quiz);

        $quiz->load(['subject', 'schoolClass', 'questions.options']);
        $quiz->loadCount(['attempts', 'questions']);

        $remedialCodes = $quiz->remedialCodes()->withCount('attempts')->get();

        $currentSemesterId = Semester::current()?->id;
        $duplicateTargets = ClassSubject::with(['classroom', 'subject'])
            ->where('teacher_id', $quiz->teacher_id)
            ->when($currentSemesterId, fn ($query) => $query->where('semester_id', $currentSemesterId))
            ->when($quiz->class_subject_id, fn ($query) => $query->where('id', '!=', $quiz->class_subject_id))
            ->orderBy('class_id')
            ->get();

        $mcQuestions = $quiz->questions->where('type', 'multiple_choice');
        $essayQuestions = $quiz->questions->where('type', 'essay');

        $mcPerQuestion = $mcQuestions->isNotEmpty()
            ? round((float) $quiz->weight_mc / $mcQuestions->count(), 2)
            : null;
        $essayPerQuestion = $essayQuestions->isNotEmpty()
            ? round((float) $quiz->weight_essay / $essayQuestions->count(), 2)
            : null;

        return view('guru.quizzes.show', compact(
            'quiz',
            'mcQuestions',
            'essayQuestions',
            'mcPerQuestion',
            'essayPerQuestion',
            'remedialCodes',
            'duplicateTargets'
        ));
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
            'subject_id' => ['required', 'exists:subjects,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        $quiz->update($validated);

        AuditLogger::log('quiz.update', "Memperbarui pengaturan kuis '{$quiz->title}'.", $quiz, [
            'start_time' => (string) $quiz->start_time,
            'end_time' => (string) $quiz->end_time,
            'duration_minutes' => $quiz->duration_minutes,
        ]);

        return redirect()->route('guru.quizzes.show', $quiz)
            ->with('success', 'Pengaturan kuis berhasil diperbarui.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($quiz->attempts()->exists()) {
            return back()->with('error', "Kuis '{$quiz->title}' sudah memiliki riwayat pengerjaan siswa sehingga tidak dapat dihapus. Tutup kuis ini jika sudah selesai agar nilai siswa tetap tersimpan.");
        }

        $title = $quiz->title;
        AuditLogger::log('quiz.delete', "Menghapus kuis '{$title}'.", properties: [
            'quiz_id' => $quiz->id,
            'class_id' => $quiz->class_id,
            'subject_id' => $quiz->subject_id,
        ]);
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

        if ((int) $quiz->weight_mc === 0 && $quiz->questions()->where('type', 'multiple_choice')->exists()) {
            return back()->with('error', 'Kuis memiliki soal pilihan ganda, tetapi bobot PG masih 0. Perbaiki pembagian bobot nilai sebelum menerbitkan kuis.');
        }

        if ((int) $quiz->weight_essay === 0 && $quiz->questions()->where('type', 'essay')->exists()) {
            return back()->with('error', 'Kuis memiliki soal esai, tetapi bobot esai masih 0. Perbaiki pembagian bobot nilai sebelum menerbitkan kuis.');
        }

        $quiz->update(['status' => 'published']);

        AuditLogger::log('quiz.publish', "Menerbitkan kuis '{$quiz->title}'.", $quiz);

        NotificationService::notifyQuizPublished($quiz);

        return back()->with('success', "Kuis '{$quiz->title}' berhasil diterbitkan! Siswa di kelas sasaran sekarang dapat mengaksesnya saat jadwal tiba.");
    }

    public function close(Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $quiz->update(['status' => 'closed']);

        AuditLogger::log('quiz.close', "Menutup kuis '{$quiz->title}'.", $quiz);

        return back()->with('success', "Kuis '{$quiz->title}' telah ditutup.");
    }

    /**
     * Gandakan paket kuis (beserta soal & opsi) ke penugasan kelas lain milik guru yang sama.
     */
    public function duplicate(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        $validated = $request->validate([
            'class_subject_id' => [
                'required',
                'integer',
                Rule::exists('class_subjects', 'id')->where(fn ($query) => $query->where('teacher_id', $quiz->teacher_id)),
            ],
        ]);

        $target = ClassSubject::findOrFail($validated['class_subject_id']);

        if ((int) $target->id === (int) $quiz->class_subject_id) {
            return back()->with('error', 'Kuis sudah berada pada penugasan kelas tersebut. Pilih kelas lain.');
        }

        $quiz->load('questions.options');

        $copy = DB::transaction(function () use ($quiz, $target) {
            $newQuiz = Quiz::create([
                'teacher_id' => $quiz->teacher_id,
                'subject_id' => $target->subject_id,
                'class_id' => $target->class_id,
                'class_subject_id' => $target->id,
                'title' => $quiz->title.' (Salinan)',
                'instructions' => $quiz->instructions,
                'start_time' => $quiz->start_time,
                'end_time' => $quiz->end_time,
                'duration_minutes' => $quiz->duration_minutes,
                'weight_mc' => $quiz->weight_mc,
                'weight_essay' => $quiz->weight_essay,
                'show_result' => $quiz->show_result,
                'shuffle_questions' => $quiz->shuffle_questions,
                'require_fullscreen' => $quiz->require_fullscreen,
                'max_violations' => $quiz->max_violations,
                'shuffle_options' => $quiz->shuffle_options,
                'status' => 'draft',
            ]);

            foreach ($quiz->questions as $question) {
                $newQuestion = $newQuiz->questions()->create([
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
                    $newQuestion->options()->create([
                        'option_label' => $option->option_label,
                        'option_text' => $option->option_text,
                        'is_correct' => $option->is_correct,
                    ]);
                }
            }

            return $newQuiz;
        });

        AuditLogger::log('quiz.duplicate', "Menggandakan kuis '{$quiz->title}' ke kelas lain.", $copy, [
            'source_quiz_id' => $quiz->id,
            'class_subject_id' => $target->id,
        ]);

        return redirect()->route('guru.quizzes.show', $copy)
            ->with('success', "Kuis berhasil digandakan ke penugasan kelas tujuan sebagai draf.");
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
