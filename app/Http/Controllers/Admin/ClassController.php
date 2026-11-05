<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(): View
    {
        $classes = SchoolClass::withCount('students')
            ->orderBy('name')
            ->get();

        return view('admin.classes.index', compact('classes'));
    }

    public function create(): View
    {
        return view('admin.classes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100', 'unique:classes,name'],
            'academic_year' => ['required', 'string', 'max:50'],
        ]);

        $class = SchoolClass::create($validated);

        return redirect()->route('admin.classes.index')
            ->with('success', "Kelas {$class->name} berhasil ditambahkan.");
    }

    public function edit(SchoolClass $class): View
    {
        return view('admin.classes.edit', compact('class'));
    }

    public function update(Request $request, SchoolClass $class): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100', 'unique:classes,name,' . $class->id],
            'academic_year' => ['required', 'string', 'max:50'],
        ]);

        $class->update($validated);

        return redirect()->route('admin.classes.index')
            ->with('success', "Data kelas {$class->name} berhasil diperbarui.");
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        $className = $class->name;
        $class->delete();

        return redirect()->route('admin.classes.index')
            ->with('success', "Kelas {$className} berhasil dihapus.");
    }

    /**
     * Halaman manajemen penempatan siswa ke dalam kelas tertentu
     */
    public function students(SchoolClass $class): View
    {
        $class->load('students');

        // Ambil daftar siswa yang belum masuk ke kelas ini
        $enrolledStudentIds = $class->students->pluck('id')->all();

        $availableStudents = User::where('role', 'siswa')
            ->whereNotIn('id', $enrolledStudentIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.classes.students', compact('class', 'availableStudents'));
    }

    /**
     * Hubungkan siswa ke kelas
     */
    public function assignStudent(Request $request, SchoolClass $class): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
        ]);

        // Cek apakah sudah terdaftar
        $exists = StudentClass::where('class_id', $class->id)
            ->where('student_id', $validated['student_id'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'Siswa sudah terdaftar di kelas ini.');
        }

        StudentClass::create([
            'class_id'   => $class->id,
            'student_id' => $validated['student_id'],
        ]);

        return back()->with('success', 'Siswa berhasil dimasukkan ke kelas ini.');
    }

    /**
     * Lepas siswa dari kelas
     */
    public function removeStudent(SchoolClass $class, User $student): RedirectResponse
    {
        StudentClass::where('class_id', $class->id)
            ->where('student_id', $student->id)
            ->delete();

        return back()->with('success', "Siswa {$student->name} berhasil dikeluarkan dari kelas.");
    }
}

