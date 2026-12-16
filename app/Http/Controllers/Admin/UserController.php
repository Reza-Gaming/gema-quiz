<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\ClassEnrollmentChange;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->query('role');
        $search = $request->query('search');
        $validated = $request->validate([
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
        ]);

        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : null;
        $classId = $role === 'siswa' ? ($validated['class_id'] ?? null) : null;
        $selectedSemester = $role === 'siswa' && ! empty($validated['semester_id'])
            ? Semester::with('academicYear')->find($validated['semester_id'])
            : null;
        $selectedYearId = $role === 'siswa' ? ($validated['academic_year_id'] ?? null) : null;

        if ($selectedSemester) {
            // Semester selalu berada di satu tahun ajaran, jadi angkatan mengikuti semester terpilih.
            $selectedYearId = $selectedSemester->academic_year_id;
        }

        $query = User::query();

        if ($role && in_array($role, ['admin', 'guru', 'siswa'], true)) {
            $query->where('role', $role);
        }

        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        if ($role === 'siswa' && ($classId || $selectedSemester || $selectedYearId)) {
            $query->where(function ($outer) use ($classId, $selectedSemester, $selectedYearId) {
                $outer->whereHas('classEnrollments', function ($enrollmentQuery) use ($classId, $selectedSemester, $selectedYearId) {
                    if ($selectedSemester) {
                        $enrollmentQuery->where('semester_id', $selectedSemester->id);
                    }

                    if ($classId) {
                        $enrollmentQuery->where('class_id', $classId);
                    }

                    if ($selectedYearId) {
                        $enrollmentQuery->whereHas('schoolClass', fn ($classQuery) => $classQuery
                            ->where('academic_year_id', $selectedYearId));
                    }
                });

                // Dukung data penempatan lama yang belum memakai semester.
                if ($classId && ! $selectedSemester && ! $selectedYearId) {
                    $outer->orWhereHas('classes', fn ($classQuery) => $classQuery->where('classes.id', $classId));
                }
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nism', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->with([
            'classes',
            'classEnrollments' => function ($enrollmentQuery) use ($selectedSemester, $selectedYearId) {
                $enrollmentQuery->with('schoolClass')->orderByDesc('semester_id');

                if ($selectedSemester) {
                    $enrollmentQuery->where('semester_id', $selectedSemester->id);
                } elseif ($selectedYearId) {
                    $enrollmentQuery->whereHas('schoolClass', fn ($classQuery) => $classQuery
                        ->where('academic_year_id', $selectedYearId));
                }
            },
        ])->latest()->paginate(15)->withQueryString();

        $currentSemester = Semester::current();
        $classYearId = $selectedSemester?->academic_year_id ?? $selectedYearId ?? $currentSemester?->academic_year_id;

        $classes = SchoolClass::when($classYearId, fn ($classQuery) => $classQuery->where('academic_year_id', $classYearId))
            ->orderBy('name')
            ->get();

        if ($classes->isEmpty()) {
            $classes = SchoolClass::orderBy('name')->get();
        }

        $filterClasses = SchoolClass::orderByDesc('academic_year')->orderBy('name')->get();
        $semesters = Semester::with('academicYear')->orderByDesc('starts_on')->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('admin.users.index', compact(
            'users',
            'role',
            'search',
            'classes',
            'filterClasses',
            'classId',
            'semesters',
            'academicYears',
            'selectedSemester',
            'selectedYearId',
            'currentSemester',
            'status',
        ));
    }

    public function create(): View
    {
        $semester = Semester::current();
        $classes = SchoolClass::when($semester, fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id))
            ->orderBy('name')
            ->get();

        return view('admin.users.create', compact('classes'));
    }

    public function importForm(): View
    {
        $semester = Semester::current();
        $classes = SchoolClass::when($semester, fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id))
            ->orderBy('name')
            ->get();

        return view('admin.users.import', compact('classes', 'semester'));
    }

    /**
     * Impor siswa massal dari berkas CSV.
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'default_password' => ['nullable', 'string', 'min:6', 'max:100'],
        ], [
            'file.required' => 'Pilih berkas CSV yang ingin diimpor.',
            'file.mimes' => 'Berkas harus berformat CSV.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        $semester = Semester::current();
        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return back()->with('error', 'Berkas tidak dapat dibaca.');
        }

        $firstLine = fgets($handle);
        $delimiter = $this->detectCsvDelimiter($firstLine === false ? '' : $firstLine);
        rewind($handle);

        $raw = [];
        while (($line = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $raw[] = $line;
        }
        fclose($handle);

        if ($raw === []) {
            return back()->with('error', 'Berkas CSV kosong.');
        }

        // Buang BOM di sel pertama.
        $raw[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($raw[0][0] ?? ''));

        $firstRow = array_map(fn ($cell) => Str::lower(trim((string) $cell)), $raw[0]);
        $hasHeader = in_array('nama', $firstRow, true) || in_array('name', $firstRow, true);
        $header = $hasHeader ? $firstRow : [];
        $dataRows = $hasHeader ? array_slice($raw, 1) : $raw;

        $columnIndex = function (array $names, int $fallback) use ($header): int {
            foreach ($names as $name) {
                $index = array_search($name, $header, true);
                if ($index !== false) {
                    return (int) $index;
                }
            }

            return $fallback;
        };

        $nameIdx = $columnIndex(['nama', 'name'], 0);
        $usernameIdx = $columnIndex(['username', 'user'], 1);
        $nisIdx = $columnIndex(['nis'], 2);
        $nismIdx = $columnIndex(['nism'], 3);
        $emailIdx = $columnIndex(['email'], 4);
        $classIdx = $columnIndex(['kelas', 'class'], -1);

        $classByName = SchoolClass::query()
            ->when($semester, fn ($query) => $query->where('academic_year_id', $semester->academic_year_id))
            ->get()
            ->keyBy(fn (SchoolClass $class) => Str::lower(trim($class->name)));

        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($dataRows as $lineNumber => $row) {
            $row = array_map(fn ($cell) => trim((string) $cell), $row);

            if (implode('', $row) === '') {
                continue;
            }

            $rowNumber = $lineNumber + ($hasHeader ? 2 : 1);
            $name = $row[$nameIdx] ?? '';
            $username = Str::lower($row[$usernameIdx] ?? '');
            $nis = $row[$nisIdx] ?? '';
            $nism = $row[$nismIdx] ?? '';
            $email = $row[$emailIdx] ?? '';

            if ($name === '') {
                $errors[] = "Baris {$rowNumber}: nama wajib diisi.";
                $skipped++;

                continue;
            }

            if ($username === '') {
                $username = Str::slug($name, '.');
            }

            if (! preg_match('/^[a-z0-9._-]+$/', $username)) {
                $errors[] = "Baris {$rowNumber}: username '{$username}' hanya boleh huruf, angka, titik, garis bawah, dan strip.";
                $skipped++;

                continue;
            }

            if (User::where('username', $username)->exists()) {
                $errors[] = "Baris {$rowNumber}: username '{$username}' sudah dipakai.";
                $skipped++;

                continue;
            }

            if ($nis !== '' && User::where('nis', $nis)->exists()) {
                $errors[] = "Baris {$rowNumber}: NIS '{$nis}' sudah dipakai.";
                $skipped++;

                continue;
            }

            if ($nism !== '' && User::where('nism', $nism)->exists()) {
                $errors[] = "Baris {$rowNumber}: NISM '{$nism}' sudah dipakai.";
                $skipped++;

                continue;
            }

            if ($email !== '' && (filter_var($email, FILTER_VALIDATE_EMAIL) === false || User::where('email', $email)->exists())) {
                $errors[] = "Baris {$rowNumber}: email '{$email}' tidak valid atau sudah dipakai.";
                $skipped++;

                continue;
            }

            $classId = $validated['class_id'] ?? null;

            if ($classIdx >= 0 && ($row[$classIdx] ?? '') !== '') {
                $classId = $classByName->get(Str::lower($row[$classIdx]))?->id ?? $classId;
            }

            $password = $validated['default_password'] ?? ($nis !== '' ? $nis : $username);

            DB::transaction(function () use ($name, $username, $nis, $nism, $email, $password, $classId, $semester) {
                $user = User::create([
                    'name' => $name,
                    'username' => $username,
                    'nis' => $nis !== '' ? $nis : null,
                    'nism' => $nism !== '' ? $nism : null,
                    'email' => $email !== '' ? $email : null,
                    'password' => Hash::make($password),
                    'role' => 'siswa',
                    'is_active' => true,
                ]);

                if ($classId && $semester) {
                    ClassEnrollment::create([
                        'student_id' => $user->id,
                        'class_id' => $classId,
                        'semester_id' => $semester->id,
                    ]);
                    ClassEnrollmentChange::create([
                        'student_id' => $user->id,
                        'semester_id' => $semester->id,
                        'to_class_id' => $classId,
                        'changed_by' => auth()->id(),
                    ]);
                }
            });

            $created++;
        }

        AuditLogger::log('user.import', "Mengimpor {$created} siswa dari berkas CSV.", properties: [
            'created' => $created,
            'skipped' => $skipped,
        ]);

        if ($created === 0) {
            return back()->with('error', 'Tidak ada siswa yang diimpor. '.implode(' ', array_slice($errors, 0, 5)));
        }

        $message = "{$created} siswa berhasil diimpor.";
        if ($skipped > 0) {
            $message .= " {$skipped} baris dilewati.";
        }

        return redirect()->route('admin.users.index', ['role' => 'siswa'])
            ->with('success', $message)
            ->with('import_errors', array_slice($errors, 0, 50));
    }

    /**
     * Deteksi pemisah kolom CSV dari baris pertama (koma, titik koma, tab, atau pipa).
     */
    private function detectCsvDelimiter(string $line): string
    {
        $counts = [',' => 0, ';' => 0, "\t" => 0, '|' => 0];
        $inQuotes = false;
        $length = strlen($line);

        for ($i = 0; $i < $length; $i++) {
            $char = $line[$i];

            if ($char === '"') {
                if ($inQuotes && $i + 1 < $length && $line[$i + 1] === '"') {
                    $i++;

                    continue;
                }

                $inQuotes = ! $inQuotes;

                continue;
            }

            if (! $inQuotes && isset($counts[$char])) {
                $counts[$char]++;
            }
        }

        arsort($counts);
        $best = array_key_first($counts);

        return ($counts[$best] ?? 0) > 0 ? $best : ',';
    }

    public function store(Request $request): RedirectResponse
    {
        $semester = Semester::current();
        $classRule = Rule::exists('classes', 'id');
        if ($semester) {
            $classRule->where('academic_year_id', $semester->academic_year_id);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'nis' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/', 'unique:users,nis'],
            'nism' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/', 'unique:users,nism'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,guru,siswa'],
            'class_id' => ['nullable', $classRule],
            'is_active' => ['boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'nis' => $validated['nis'] ?? null,
            'nism' => $validated['nism'] ?? null,
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($user->isSiswa() && ! empty($validated['class_id']) && $semester) {
            $class = SchoolClass::findOrFail($validated['class_id']);
            ClassEnrollment::create([
                'student_id' => $user->id,
                'class_id' => $class->id,
                'semester_id' => $semester->id,
            ]);
            ClassEnrollmentChange::create([
                'student_id' => $user->id,
                'semester_id' => $semester->id,
                'to_class_id' => $class->id,
                'changed_by' => auth()->id(),
            ]);
        } elseif ($user->isSiswa() && ! empty($validated['class_id'])) {
            $user->classes()->sync([$validated['class_id']]);
        }

        AuditLogger::log('user.create', "Menambahkan pengguna {$user->name} dengan peran {$user->role}.", $user, [
            'role' => $user->role,
            'username' => $user->username,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$user->name} ({$user->role}) berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        $semester = Semester::current();
        $classes = SchoolClass::when($semester, fn ($classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id))
            ->orderBy('name')
            ->get();
        $currentClassId = $semester
            ? $user->classEnrollments()->where('semester_id', $semester->id)->value('class_id')
            : $user->classes()->first()?->id;

        return view('admin.users.edit', compact('user', 'classes', 'currentClassId', 'semester'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $semester = Semester::current();
        $classRule = Rule::exists('classes', 'id');
        if ($semester) {
            $classRule->where('academic_year_id', $semester->academic_year_id);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users')->ignore($user->id)],
            'nis' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/', Rule::unique('users', 'nis')->ignore($user->id)],
            'nism' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/', Rule::unique('users', 'nism')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'role' => ['required', 'in:admin,guru,siswa'],
            'class_id' => ['nullable', $classRule],
            'is_active' => ['boolean'],
        ]);

        $isSelf = auth()->id() === $user->id;

        if ($isSelf && $validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri dari admin.');
        }

        if ($isSelf && ! $request->boolean('is_active')) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->nis = $validated['nis'] ?? null;
        $user->nism = $validated['nism'] ?? null;
        $user->email = $validated['email'] ?? null;
        $user->role = $validated['role'];
        $user->is_active = $request->boolean('is_active');

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        if ($semester && $user->isSiswa()) {
            $enrollment = $user->classEnrollments()->where('semester_id', $semester->id)->first();
            $newClassId = ! empty($validated['class_id']) ? (int) $validated['class_id'] : null;
            $newClass = $newClassId ? SchoolClass::findOrFail($newClassId) : null;

            $currentClassId = $enrollment ? (int) $enrollment->class_id : null;
            if ($currentClassId !== $newClassId) {
                ClassEnrollmentChange::create([
                    'student_id' => $user->id,
                    'semester_id' => $semester->id,
                    'from_class_id' => $enrollment?->class_id,
                    'to_class_id' => $newClassId,
                    'changed_by' => auth()->id(),
                ]);
                if ($newClass) {
                    $user->classEnrollments()->updateOrCreate(
                        ['semester_id' => $semester->id],
                        ['class_id' => $newClass->id],
                    );
                } else {
                    $enrollment?->delete();
                }
            }
        } elseif (! $semester && $user->isSiswa()) {
            if (! empty($validated['class_id'])) {
                $user->classes()->sync([$validated['class_id']]);
            } else {
                $user->classes()->detach();
            }
        }

        AuditLogger::log('user.update', "Memperbarui data pengguna {$user->name}.", $user, [
            'role' => $user->role,
            'is_active' => $user->is_active,
            'password_changed' => ! empty($validated['password']),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        // Cegah admin menghapus dirinya sendiri
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Akun administrator terakhir tidak dapat dihapus.');
        }

        if ($user->taughtQuizzes()->exists()) {
            return back()->with('error', "Akun {$user->name} masih memiliki paket kuis. Pindahkan atau hapus kuis tersebut terlebih dahulu agar nilai siswa tidak ikut terhapus.");
        }

        if ($user->quizAttempts()->exists()) {
            return back()->with('error', "Akun {$user->name} sudah memiliki riwayat pengerjaan ujian. Nonaktifkan akun ini alih-alih menghapusnya agar nilai siswa tetap tersimpan.");
        }

        $userName = $user->name;
        AuditLogger::log('user.delete', "Menghapus pengguna {$userName} ({$user->role}).", properties: [
            'name' => $userName,
            'role' => $user->role,
            'username' => $user->username,
        ]);
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$userName} berhasil dihapus.");
    }
}
