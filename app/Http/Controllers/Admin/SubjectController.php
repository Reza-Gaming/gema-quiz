<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        $subjects = Subject::withCount('quizzes')
            ->orderBy('code')
            ->get();

        return view('admin.subjects.index', compact('subjects'));
    }

    public function create(): View
    {
        return view('admin.subjects.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $subject = Subject::create($validated);

        return redirect()->route('admin.subjects.index')
            ->with('success', "Mata pelajaran [{$subject->code}] {$subject->name} berhasil ditambahkan.");
    }

    public function edit(Subject $subject): View
    {
        return view('admin.subjects.edit', compact('subject'));
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:subjects,code,' . $subject->id],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $subject->update($validated);

        return redirect()->route('admin.subjects.index')
            ->with('success', "Mata pelajaran [{$subject->code}] {$subject->name} berhasil diperbarui.");
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        if ($subject->quizzes()->exists()) {
            return back()->with('error', "Mata pelajaran {$subject->name} masih dipakai oleh paket kuis. Hapus atau pindahkan kuis tersebut terlebih dahulu agar nilai siswa tidak ikut terhapus.");
        }

        $subjectName = $subject->name;
        $subject->delete();

        return redirect()->route('admin.subjects.index')
            ->with('success', "Mata pelajaran {$subjectName} berhasil dihapus.");
    }
}

