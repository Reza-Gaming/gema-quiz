<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassSubjectController extends Controller
{
    public function index(): View
    {
        $semester = Semester::current();
        $subjects = Subject::orderBy('name')->get();

        $classSubjects = collect();
        $classes = collect();
        $classOverview = collect();
        $stats = [
            'total_classes' => 0,
            'total_assignments' => 0,
            'total_subjects' => $subjects->count(),
            'covered_subjects' => 0,
            'classes_without_assignment' => 0,
            'classes_incomplete' => 0,
        ];

        if ($semester) {
            $classSubjects = ClassSubject::with(['classroom', 'subject', 'teacher'])
                ->withCount('quizzes')
                ->where('semester_id', $semester->id)
                ->orderBy('class_id')
                ->orderBy('subject_id')
                ->get();

            $classes = SchoolClass::where('academic_year_id', $semester->academic_year_id)
                ->orderBy('name')
                ->get();

            $assignmentsByClass = $classSubjects->groupBy('class_id');

            $classOverview = $classes->map(function (SchoolClass $class) use ($assignmentsByClass, $subjects) {
                $assignments = $assignmentsByClass->get($class->id, collect());
                $assignedSubjectIds = $assignments->pluck('subject_id')->unique();
                $missingSubjects = $subjects->reject(
                    fn (Subject $subject) => $assignedSubjectIds->contains($subject->id)
                )->values();

                return [
                    'id' => $class->id,
                    'name' => $class->name,
                    'academic_year' => $class->academic_year,
                    'assignment_count' => $assignments->count(),
                    'quiz_count' => (int) $assignments->sum('quizzes_count'),
                    'assigned_subject_count' => $assignedSubjectIds->count(),
                    'missing_subject_count' => $missingSubjects->count(),
                    'duplicate_subject_count' => $assignments->groupBy('subject_id')
                        ->filter(fn ($group) => $group->count() > 1)
                        ->count(),
                    'assignments' => $assignments->map(fn (ClassSubject $classSubject) => [
                        'id' => $classSubject->id,
                        'subject_id' => $classSubject->subject_id,
                        'subject_code' => $classSubject->subject?->code ?? '—',
                        'subject_name' => $classSubject->subject?->name ?? 'Mata pelajaran tidak tersedia',
                        'teacher_name' => $classSubject->teacher?->name ?? 'Guru tidak tersedia',
                        'quizzes_count' => (int) $classSubject->quizzes_count,
                    ])->sortBy('subject_name')->values()->all(),
                    'missing_subjects' => $missingSubjects->map(fn (Subject $subject) => [
                        'id' => $subject->id,
                        'code' => $subject->code,
                        'name' => $subject->name,
                    ])->all(),
                ];
            })->values();

            $stats = [
                'total_classes' => $classes->count(),
                'total_assignments' => $classSubjects->count(),
                'total_subjects' => $subjects->count(),
                'covered_subjects' => $classSubjects->pluck('subject_id')->unique()->count(),
                'classes_without_assignment' => $classOverview->where('assignment_count', 0)->count(),
                'classes_incomplete' => $classOverview->where('missing_subject_count', '>', 0)->count(),
            ];
        }

        $teachers = User::where('role', 'guru')->where('is_active', true)->orderBy('name')->get();

        return view('admin.class-subjects.index', compact(
            'semester',
            'classSubjects',
            'classes',
            'subjects',
            'teachers',
            'classOverview',
            'stats'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $semester = Semester::current();
        if ($semester === null) {
            return back()->with('error', 'Belum ada semester aktif. Aktifkan semester terlebih dahulu.');
        }

        $validated = $request->validate([
            'class_id' => [
                'required',
                'integer',
                Rule::exists('classes', 'id')->where(fn ($query) => $query->where('academic_year_id', $semester->academic_year_id)),
            ],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'guru')->where('is_active', true)),
            ],
        ]);

        $exists = ClassSubject::where('semester_id', $semester->id)
            ->where('class_id', $validated['class_id'])
            ->where('subject_id', $validated['subject_id'])
            ->where('teacher_id', $validated['teacher_id'])
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'subject_id' => 'Penugasan guru, kelas, dan mata pelajaran tersebut sudah tersedia pada semester aktif.',
            ]);
        }

        $classSubject = ClassSubject::create($validated + ['semester_id' => $semester->id]);

        $classSubject->load(['classroom', 'subject', 'teacher']);
        AuditLogger::log(
            'class_subject.create',
            'Menugaskan guru '.($classSubject->teacher?->name ?? '#'.$validated['teacher_id'])
                .' untuk '.($classSubject->subject?->name ?? 'mata pelajaran')
                .' di kelas '.($classSubject->classroom?->name ?? '#'.$validated['class_id']).'.',
            $classSubject,
            [
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
                'teacher_id' => $validated['teacher_id'],
                'semester_id' => $semester->id,
            ],
        );

        return back()->with('success', 'Penugasan mata pelajaran untuk kelas dan semester aktif berhasil dibuat.');
    }

    public function destroy(ClassSubject $classSubject): RedirectResponse
    {
        if ($classSubject->quizzes()->exists()) {
            return back()->with('error', 'Penugasan tidak dapat dihapus karena sudah memiliki kuis. Riwayat nilai harus tetap terjaga.');
        }

        $classSubject->load(['classroom', 'subject', 'teacher']);
        AuditLogger::log(
            'class_subject.delete',
            'Menghapus penugasan '.($classSubject->subject?->name ?? 'mata pelajaran')
                .' di kelas '.($classSubject->classroom?->name ?? '#'.$classSubject->class_id).'.',
            properties: [
                'class_subject_id' => $classSubject->id,
                'class_id' => $classSubject->class_id,
                'subject_id' => $classSubject->subject_id,
                'teacher_id' => $classSubject->teacher_id,
            ],
        );
        $classSubject->delete();

        return back()->with('success', 'Penugasan kelas berhasil dihapus.');
    }
}
