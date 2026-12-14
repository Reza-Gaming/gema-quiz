<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\ClassEnrollmentChange;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StudentClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClassEnrollmentController extends Controller
{
    public function index(Request $request): View
    {
        $semester = Semester::current();
        $classes = $semester
            ? SchoolClass::where('academic_year_id', $semester->academic_year_id)->orderBy('name')->get()
            : collect();
        $enrollments = $semester
            ? ClassEnrollment::with(['student', 'schoolClass'])
                ->where('semester_id', $semester->id)
                ->orderBy('class_id')
                ->orderBy('id')
                ->get()
            : collect();
        $students = User::where('role', 'siswa')
            ->where('is_active', true)
            ->with([
                'classEnrollments' => fn ($query) => $query
                    ->when($semester, fn ($enrollmentQuery) => $enrollmentQuery->where('semester_id', $semester->id))
                    ->with('schoolClass'),
            ])
            ->orderBy('name')
            ->get();

        $requestedClassId = old('class_id', $request->query('class_id'));
        $selectedClassId = $classes->contains(
            fn (SchoolClass $class): bool => (string) $class->id === (string) $requestedClassId
        ) ? (string) $requestedClassId : '';

        return view('admin.enrollments.index', compact('semester', 'classes', 'enrollments', 'students', 'selectedClassId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $semester = Semester::current();
        if ($semester === null) {
            return back()->with('error', 'Belum ada semester aktif. Aktifkan semester terlebih dahulu.');
        }

        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1', 'max:75'],
            'student_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'siswa')->where('is_active', true)),
            ],
            'class_id' => [
                'required',
                'integer',
                Rule::exists('classes', 'id')->where(fn ($query) => $query->where('academic_year_id', $semester->academic_year_id)),
            ],
        ], [
            'student_ids.required' => 'Pilih setidaknya satu siswa.',
            'student_ids.min' => 'Pilih setidaknya satu siswa.',
            'student_ids.max' => 'Penempatan dibatasi maksimal 75 siswa sekali simpan.',
            'student_ids.*.exists' => 'Siswa yang dipilih tidak aktif atau bukan akun siswa.',
            'student_ids.*.distinct' => 'Siswa yang sama tidak dapat dipilih lebih dari sekali.',
        ]);

        [$placedCount, $unchangedCount] = DB::transaction(function () use ($validated, $semester): array {
            $students = User::whereKey($validated['student_ids'])
                ->where('role', 'siswa')
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($students->count() !== count($validated['student_ids'])) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Sebagian siswa sudah tidak aktif atau bukan akun siswa.',
                ]);
            }

            $enrollments = ClassEnrollment::where('semester_id', $semester->id)
                ->whereIn('student_id', $students->modelKeys())
                ->lockForUpdate()
                ->get()
                ->keyBy('student_id');
            $placedCount = 0;
            $unchangedCount = 0;

            foreach ($students as $student) {
                $enrollment = $enrollments->get($student->id);
                if ($enrollment && (int) $enrollment->class_id === (int) $validated['class_id']) {
                    $unchangedCount++;

                    continue;
                }

                $fromClassId = $enrollment?->class_id;
                if ($enrollment) {
                    $enrollment->update(['class_id' => $validated['class_id']]);
                } else {
                    ClassEnrollment::create([
                        'student_id' => $student->id,
                        'class_id' => $validated['class_id'],
                        'semester_id' => $semester->id,
                    ]);
                }

                ClassEnrollmentChange::create([
                    'student_id' => $student->id,
                    'semester_id' => $semester->id,
                    'from_class_id' => $fromClassId,
                    'to_class_id' => $validated['class_id'],
                    'changed_by' => Auth::id(),
                ]);

                StudentClass::where('student_id', $student->id)
                    ->where('class_id', '!=', $validated['class_id'])
                    ->get()
                    ->each
                    ->delete();
                StudentClass::firstOrCreate([
                    'student_id' => $student->id,
                    'class_id' => $validated['class_id'],
                ]);
                $placedCount++;
            }

            return [$placedCount, $unchangedCount];
        });

        if ($placedCount === 0) {
            return back()->with('success', "{$unchangedCount} siswa yang dipilih sudah terdaftar di kelas tujuan.");
        }

        $message = "{$placedCount} siswa berhasil ditempatkan atau dipindahkan.";
        if ($unchangedCount > 0) {
            $message .= " {$unchangedCount} siswa lainnya sudah terdaftar di kelas tujuan.";
        }

        return back()->with('success', $message);
    }

    public function destroy(ClassEnrollment $classEnrollment): RedirectResponse
    {
        if ((int) $classEnrollment->semester_id !== (int) (Semester::current()?->id ?? 0)) {
            return back()->with('error', 'Penempatan pada semester sebelumnya tidak dapat dihapus dari pengaturan semester aktif.');
        }

        DB::transaction(function () use ($classEnrollment): void {
            ClassEnrollmentChange::create([
                'student_id' => $classEnrollment->student_id,
                'semester_id' => $classEnrollment->semester_id,
                'from_class_id' => $classEnrollment->class_id,
                'to_class_id' => null,
                'changed_by' => Auth::id(),
            ]);
            $classEnrollment->delete();
        });

        return back()->with('success', 'Penempatan siswa pada semester aktif berhasil dihapus.');
    }
}
