<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(): View
    {
        $semester = Semester::current();
        $classes = SchoolClass::withCount([
            'enrollments as students_count' => fn ($query) => $semester
                ? $query->where('semester_id', $semester->id)
                : $query->whereRaw('1 = 0'),
        ])
            ->orderBy('name')
            ->get();

        return view('admin.classes.index', compact('classes', 'semester'));
    }

    public function create(): View
    {
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('admin.classes.create', compact('academicYears'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'academic_year' => ['required', 'string', 'max:50', 'exists:academic_years,name'],
        ]);
        validator($validated, [
            'name' => [Rule::unique('classes', 'name')->where('academic_year', $validated['academic_year'])],
        ])->validate();

        $class = SchoolClass::create($validated + [
            'academic_year_id' => AcademicYear::where('name', $validated['academic_year'])->value('id'),
        ]);

        return redirect()->route('admin.classes.index')
            ->with('success', "Kelas {$class->name} berhasil ditambahkan.");
    }

    public function edit(SchoolClass $class): View
    {
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('admin.classes.edit', compact('class', 'academicYears'));
    }

    public function update(Request $request, SchoolClass $class): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'academic_year' => ['required', 'string', 'max:50', 'exists:academic_years,name'],
        ]);
        validator($validated, [
            'name' => [Rule::unique('classes', 'name')->where('academic_year', $validated['academic_year'])->ignore($class->id)],
        ])->validate();

        if ($class->enrollments()->exists() || $class->quizzes()->exists()) {
            $newAcademicYearId = AcademicYear::where('name', $validated['academic_year'])->value('id');
            if ((int) $newAcademicYearId !== (int) $class->academic_year_id) {
                return back()->withInput()->with('error', 'Tahun ajaran kelas tidak dapat dipindahkan karena sudah memiliki penempatan siswa atau kuis.');
            }
        }

        $class->update($validated + [
            'academic_year_id' => AcademicYear::where('name', $validated['academic_year'])->value('id'),
        ]);

        return redirect()->route('admin.classes.index')
            ->with('success', "Data kelas {$class->name} berhasil diperbarui.");
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        if ($class->enrollments()->exists()) {
            return back()->with('error', "Kelas {$class->name} masih memiliki siswa. Pindahkan atau keluarkan siswa terlebih dahulu sebelum menghapus kelas.");
        }

        if ($class->quizzes()->exists()) {
            return back()->with('error', "Kelas {$class->name} masih dipakai oleh paket kuis. Hapus atau pindahkan kuis tersebut terlebih dahulu agar nilai siswa tidak ikut terhapus.");
        }

        $className = $class->name;
        $class->delete();

        return redirect()->route('admin.classes.index')
            ->with('success', "Kelas {$className} berhasil dihapus.");
    }

    public function students(SchoolClass $class): RedirectResponse
    {
        return redirect()->route('admin.enrollments.index', ['class_id' => $class->id]);
    }
}
