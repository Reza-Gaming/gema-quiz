<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(): View
    {
        $semesters = Semester::with('academicYear')
            ->withCount(['classEnrollments', 'classSubjects'])
            ->orderByDesc('academic_year_id')
            ->orderBy('name')
            ->get();

        return view('admin.semesters.index', compact('semesters'));
    }

    public function create(): View
    {
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('admin.semesters.create', compact('academicYears'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:30'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);
        $this->validateUniqueName($validated['academic_year_id'], $validated['name']);

        Semester::create($validated);

        return redirect()->route('admin.semesters.index')
            ->with('success', 'Semester berhasil dibuat. Aktifkan semester saat siap digunakan.');
    }

    public function edit(Semester $semester): View
    {
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('admin.semesters.edit', compact('semester', 'academicYears'));
    }

    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:30'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);
        $this->validateUniqueName($validated['academic_year_id'], $validated['name'], $semester->id);

        if ($semester->is_active && (int) $validated['academic_year_id'] !== $semester->academic_year_id) {
            return back()->withInput()->with('error', 'Tahun ajaran semester aktif tidak dapat dipindahkan. Nonaktifkan atau aktifkan semester pada tahun ajaran tujuan.');
        }

        $semester->update($validated);

        return redirect()->route('admin.semesters.index')
            ->with('success', 'Data semester berhasil diperbarui.');
    }

    public function activate(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester): void {
            Semester::query()->update(['is_active' => false]);
            AcademicYear::query()->update(['is_active' => false]);
            $semester->update(['is_active' => true]);
            $semester->academicYear()->update(['is_active' => true]);
        });

        return redirect()->route('admin.semesters.index')
            ->with('success', "Periode aktif sekarang {$semester->academicYear->name} • Semester {$semester->name}.");
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        if ($semester->is_active) {
            return back()->with('error', 'Semester aktif tidak dapat dihapus. Aktifkan semester lain terlebih dahulu.');
        }

        if ($semester->classEnrollments()->exists() || $semester->classSubjects()->exists()) {
            return back()->with('error', 'Semester yang sudah memiliki keanggotaan atau penugasan kelas tidak dapat dihapus.');
        }

        $semester->delete();

        return redirect()->route('admin.semesters.index')
            ->with('success', 'Semester berhasil dihapus.');
    }

    private function validateUniqueName(int $academicYearId, string $name, ?int $ignoreId = null): void
    {
        $rule = Rule::unique('semesters', 'name')
            ->where('academic_year_id', $academicYearId);

        if ($ignoreId !== null) {
            $rule->ignore($ignoreId);
        }

        validator(
            ['name' => $name],
            ['name' => ['required', $rule]],
        )->validate();
    }
}