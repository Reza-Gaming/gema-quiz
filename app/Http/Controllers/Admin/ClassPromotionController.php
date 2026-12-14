<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\ClassEnrollmentChange;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClassPromotionController extends Controller
{
    public function index(Request $request): View
    {
        $semesters = Semester::with('academicYear')
            ->orderByDesc('academic_year_id')
            ->orderBy('name')
            ->get();
        $sourceSemesterId = old('source_semester_id', $request->query('source_semester_id', Semester::current()?->id));
        $sourceSemester = $sourceSemesterId
            ? $semesters->firstWhere('id', (int) $sourceSemesterId)
            : null;
        $targetSemesterId = old('target_semester_id', $request->query('target_semester_id'));
        $targetSemester = $targetSemesterId
            ? $semesters->firstWhere('id', (int) $targetSemesterId)
            : $this->nextGanjilSemester($semesters, $sourceSemester);
        $sourceClasses = $sourceSemester
            ? SchoolClass::with([
                'enrollments' => fn ($query) => $query
                    ->where('semester_id', $sourceSemester->id)
                    ->with('student'),
            ])
                ->where('academic_year_id', $sourceSemester->academic_year_id)
                ->orderBy('name')
                ->get()
            : collect();
        $targetClassNames = $targetSemester
            ? SchoolClass::where('academic_year_id', $targetSemester->academic_year_id)->pluck('name')->all()
            : [];
        $targetEnrollments = $targetSemester
            ? ClassEnrollment::with('schoolClass')
                ->where('semester_id', $targetSemester->id)
                ->get()
                ->keyBy('student_id')
            : collect();
        $oldMappings = old('mappings', []);
        $promotionCompleted = (bool) session('promotion_complete', false);
        $selectedStudentIds = [];
        $promotionGroups = $sourceClasses->map(function (SchoolClass $class) use (
            $oldMappings,
            $promotionCompleted,
            $targetClassNames,
            $targetEnrollments,
            &$selectedStudentIds,
        ): array {
            $students = $class->enrollments
                ->map(fn (ClassEnrollment $enrollment) => $enrollment->student)
                ->filter(fn (?User $student) => $student && $student->is_active && $student->role === 'siswa')
                ->values();
            $suggestedName = $this->promotedClassName($class->name);
            $oldMapping = $oldMappings[$class->id] ?? $oldMappings[(string) $class->id] ?? null;
            $oldTargetName = is_array($oldMapping) ? ($oldMapping['target_name'] ?? $suggestedName) : $suggestedName;
            $targetName = is_string($oldTargetName) ? $oldTargetName : ($suggestedName ?? '');
            $oldStudentIds = is_array($oldMapping) ? ($oldMapping['student_ids'] ?? null) : null;
            $studentIds = is_array($oldStudentIds)
                ? array_map('intval', $oldStudentIds)
                : (is_array($oldMapping) || $promotionCompleted
                    ? []
                    : ($suggestedName !== null ? $students->pluck('id')->all() : []));
            $eligibleStudentIds = $students->pluck('id')
                ->reject(fn (int $studentId): bool => $targetEnrollments->has($studentId))
                ->all();
            $studentIds = array_values(array_intersect($studentIds, $eligibleStudentIds));

            $selectedStudentIds = array_merge($selectedStudentIds, $studentIds);

            return [
                'class' => $class,
                'students' => $students,
                'suggested_name' => $suggestedName,
                'target_name' => $targetName,
                'target_exists' => in_array($targetName, $targetClassNames, true),
                'selected_student_ids' => $studentIds,
                'target_enrollments' => $targetEnrollments,
            ];
        });

        return view('admin.promotions.index', compact(
            'semesters',
            'sourceSemester',
            'targetSemester',
            'promotionGroups',
            'selectedStudentIds',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'target_semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'mappings' => ['required', 'array', 'min:1'],
            'mappings.*.target_name' => ['nullable', 'string', 'max:100'],
            'mappings.*.student_ids' => ['sometimes', 'array', 'max:75'],
            'mappings.*.student_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'siswa')
                    ->where('is_active', true)),
            ],
        ], [
            'mappings.required' => 'Pilih setidaknya satu siswa untuk dinaikkan.',
            'mappings.min' => 'Pilih setidaknya satu siswa untuk dinaikkan.',
            'mappings.*.student_ids.*.exists' => 'Siswa yang dipilih tidak aktif atau bukan akun siswa.',
            'mappings.*.student_ids.*.distinct' => 'Siswa yang sama tidak dapat dipilih lebih dari sekali.',
        ]);

        [$studentCount, $createdClassCount, $targetSemester] = DB::transaction(function () use ($validated): array {
            $sourceSemester = Semester::with('academicYear')
                ->lockForUpdate()
                ->findOrFail($validated['source_semester_id']);
            $targetSemester = Semester::with('academicYear')
                ->lockForUpdate()
                ->findOrFail($validated['target_semester_id']);

            if ((int) $sourceSemester->academic_year_id === (int) $targetSemester->academic_year_id) {
                throw ValidationException::withMessages([
                    'target_semester_id' => 'Semester tujuan harus berada pada tahun ajaran yang berbeda.',
                ]);
            }

            $sourceYearStartsOn = $sourceSemester->academicYear->starts_on;
            $targetYearStartsOn = $targetSemester->academicYear->starts_on;
            if ($sourceYearStartsOn && $targetYearStartsOn && ! $targetYearStartsOn->gt($sourceYearStartsOn)) {
                throw ValidationException::withMessages([
                    'target_semester_id' => 'Tahun ajaran tujuan harus setelah tahun ajaran asal.',
                ]);
            }

            $mappings = $validated['mappings'];
            $sourceClassIds = array_map('intval', array_keys($mappings));
            $sourceClasses = SchoolClass::whereIn('id', $sourceClassIds)
                ->where('academic_year_id', $sourceSemester->academic_year_id)
                ->get()
                ->keyBy('id');

            if ($sourceClasses->count() !== count(array_unique($sourceClassIds))) {
                throw ValidationException::withMessages([
                    'mappings' => 'Sebagian kelas asal tidak termasuk pada tahun ajaran yang dipilih.',
                ]);
            }

            $groups = [];
            foreach ($mappings as $sourceClassId => $mapping) {
                $studentIds = array_values(array_unique(array_map('intval', $mapping['student_ids'] ?? [])));
                if ($studentIds === []) {
                    continue;
                }

                $targetName = trim((string) ($mapping['target_name'] ?? ''));
                if ($targetName === '') {
                    throw ValidationException::withMessages([
                        "mappings.{$sourceClassId}.target_name" => 'Isi nama kelas tujuan untuk siswa yang dipilih.',
                    ]);
                }

                $groups[(int) $sourceClassId] = [
                    'target_name' => $targetName,
                    'student_ids' => $studentIds,
                ];
            }

            $studentIds = collect($groups)
                ->flatMap(fn (array $group): array => $group['student_ids'])
                ->values();
            if ($studentIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'mappings' => 'Pilih setidaknya satu siswa untuk dinaikkan.',
                ]);
            }
            if ($studentIds->count() > 75) {
                throw ValidationException::withMessages([
                    'mappings' => 'Proses kenaikan kelas dibatasi maksimal 75 siswa sekali simpan.',
                ]);
            }
            if ($studentIds->unique()->count() !== $studentIds->count()) {
                throw ValidationException::withMessages([
                    'mappings' => 'Siswa yang sama tidak dapat dipilih pada lebih dari satu kelas asal.',
                ]);
            }

            $students = User::whereKey($studentIds)
                ->where('role', 'siswa')
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($students->count() !== $studentIds->count()) {
                throw ValidationException::withMessages([
                    'mappings' => 'Sebagian siswa sudah tidak aktif atau bukan akun siswa.',
                ]);
            }

            $sourceEnrollments = ClassEnrollment::where('semester_id', $sourceSemester->id)
                ->whereIn('student_id', $studentIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('student_id');
            foreach ($groups as $sourceClassId => $group) {
                foreach ($group['student_ids'] as $studentId) {
                    $enrollment = $sourceEnrollments->get($studentId);
                    if (! $enrollment || (int) $enrollment->class_id !== $sourceClassId) {
                        throw ValidationException::withMessages([
                            'mappings' => 'Sebagian siswa tidak terdaftar pada kelas asal dan semester yang dipilih.',
                        ]);
                    }
                }
            }

            if (ClassEnrollment::where('semester_id', $targetSemester->id)
                ->whereIn('student_id', $studentIds)
                ->exists()) {
                throw ValidationException::withMessages([
                    'mappings' => 'Sebagian siswa sudah memiliki penempatan di semester tujuan. Periksa penempatan tujuan sebelum melanjutkan.',
                ]);
            }

            $createdClassCount = 0;
            foreach ($groups as $sourceClassId => $group) {
                $targetClass = SchoolClass::firstOrCreate(
                    [
                        'name' => $group['target_name'],
                        'academic_year_id' => $targetSemester->academic_year_id,
                    ],
                    ['academic_year' => $targetSemester->academicYear->name],
                );
                $createdClassCount += $targetClass->wasRecentlyCreated ? 1 : 0;

                foreach ($group['student_ids'] as $studentId) {
                    ClassEnrollment::create([
                        'student_id' => $studentId,
                        'class_id' => $targetClass->id,
                        'semester_id' => $targetSemester->id,
                    ]);
                    ClassEnrollmentChange::create([
                        'student_id' => $studentId,
                        'semester_id' => $targetSemester->id,
                        'from_class_id' => $sourceClassId,
                        'to_class_id' => $targetClass->id,
                        'changed_by' => Auth::id(),
                    ]);
                }
            }

            return [$studentIds->count(), $createdClassCount, $targetSemester];
        });

        $message = "{$studentCount} siswa berhasil ditempatkan pada {$targetSemester->academicYear->name} • {$targetSemester->name}.";
        if ($createdClassCount > 0) {
            $message .= " {$createdClassCount} kelas tujuan baru dibuat.";
        }

        return redirect()->route('admin.promotions.index', [
            'source_semester_id' => $request->input('source_semester_id'),
            'target_semester_id' => $request->input('target_semester_id'),
        ])->with('success', $message)->with('promotion_complete', true);
    }

    private function nextGanjilSemester(Collection $semesters, ?Semester $sourceSemester): ?Semester
    {
        if (! $sourceSemester || ! $sourceSemester->academicYear->starts_on) {
            return null;
        }

        return $semesters
            ->filter(fn (Semester $semester): bool => $semester->name === 'Ganjil'
                && (int) $semester->academic_year_id !== (int) $sourceSemester->academic_year_id
                && $semester->academicYear->starts_on
                && $semester->academicYear->starts_on->gt($sourceSemester->academicYear->starts_on))
            ->sortBy(fn (Semester $semester) => $semester->academicYear->starts_on)
            ->first();
    }

    private function promotedClassName(string $sourceName): ?string
    {
        if (! preg_match('/^(XII|XI|X)(?=\s|$)/i', $sourceName, $matches)) {
            return null;
        }

        $nextGrade = match (strtoupper($matches[1])) {
            'X' => 'XI',
            'XI' => 'XII',
            default => '',
        };

        return $nextGrade === ''
            ? null
            : $nextGrade.substr($sourceName, strlen($matches[1]));
    }
}
