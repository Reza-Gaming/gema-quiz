@extends('layouts.app', ['title' => 'Penempatan Siswa'])

@section('content')
@php
    $selectedStudentIds = collect(old('student_ids', []))
        ->map(fn ($id) => (int) $id)
        ->all();
@endphp
<div class="space-y-5">
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Penempatan siswa</h1>
            <p class="page-header-desc">Penempatan disimpan per semester. Perubahan periode tidak menghapus keanggotaan sebelumnya.</p>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif

    @if($semester)
        <section class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
            <p class="text-sm font-bold text-emerald-900">Periode aktif: {{ $semester->academicYear->name }} • {{ $semester->name }}</p>
            <p class="mt-1 text-xs text-slate-600">Jika siswa pindah kelas pada semester ini, pilih kelas baru lalu simpan. Penempatan semester lain tetap tersimpan.</p>
        </section>

        <section class="card p-5"
                 x-data="enrollmentBulk"
                 data-selected-student-ids="{{ json_encode($selectedStudentIds) }}"
                 data-has-classes="{{ $classes->isNotEmpty() ? 'true' : 'false' }}">
            <h2 class="section-title">Tempatkan atau pindahkan siswa</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih beberapa siswa sekaligus, lalu tentukan kelas tujuan. Siswa yang sudah di kelas lain akan dipindahkan untuk semester aktif.</p>
            <form action="{{ route('admin.enrollments.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="class-id" class="form-label">Kelas {{ $semester->academicYear->name }}</label>
                    <select id="class-id" name="class_id" required class="form-select">
                        <option value="">Pilih kelas</option>
                        @foreach($classes as $class)<option value="{{ $class->id }}" @selected($selectedClassId === (string) $class->id)>{{ $class->name }}</option>@endforeach
                    </select>
                    @error('class_id')<p class="form-hint text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="rounded-xl border border-slate-200">
                    <div class="flex flex-col gap-3 border-b border-slate-100 p-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-bold text-slate-700">Pilih siswa</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                Terpilih: <span class="font-bold text-slate-700" x-text="selectedStudentIds.length"></span>
                                dari {{ $students->count() }} siswa aktif
                            </p>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2 lg:flex">
                            <label for="student-current-class" class="sr-only">Filter kelas saat ini</label>
                            <select id="student-current-class" x-model="currentClassFilter" class="form-select !py-2 text-xs">
                                <option value="all">Semua kelas saat ini</option>
                                <option value="unassigned">Belum ditempatkan</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                            <label for="student-search" class="sr-only">Cari siswa</label>
                            <input id="student-search" type="search" x-model="search" placeholder="Cari nama, NIS, atau username"
                                   class="form-input !py-2 text-xs lg:w-64">
                            <button type="button" @click="selectVisible" class="btn btn-secondary !py-2 !text-xs">
                                Pilih hasil (<span x-text="visibleCount"></span>)
                            </button>
                            <button type="button" @click="clearSelection" class="btn btn-secondary !py-2 !text-xs">
                                Hapus pilihan
                            </button>
                        </div>
                    </div>

                    @if(collect($errors->keys())->contains(fn ($key) => $key === 'student_ids' || str_starts_with($key, 'student_ids.')))
                        <div class="mx-3 mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                            @foreach($errors->get('student_ids') as $error)<p>{{ $error }}</p>@endforeach
                            @foreach(collect($errors->keys())->filter(fn ($key) => str_starts_with($key, 'student_ids.')) as $key)
                                @foreach($errors->get($key) as $error)<p>{{ $error }}</p>@endforeach
                            @endforeach
                        </div>
                    @endif

                    <div class="max-h-80 overflow-y-auto p-2" role="group" aria-label="Pilih beberapa siswa">
                        @forelse($students as $student)
                            @php
                                $identity = $student->nis ?: $student->username;
                                $currentEnrollment = $student->classEnrollments->first();
                                $currentClass = $currentEnrollment?->schoolClass?->name;
                                $currentClassId = $currentEnrollment?->class_id;
                                $studentSearch = mb_strtolower($student->name.' '.$identity.' '.($currentClass ?? ''));
                            @endphp
                            <label data-enrollment-student
                                   data-student-id="{{ $student->id }}"
                                   data-search="{{ $studentSearch }}"
                                   data-class-id="{{ $currentClassId ?? 'unassigned' }}"
                                   x-show="matchesStudent($el.dataset.search, $el.dataset.classId)"
                                   x-cloak
                                   class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-slate-50">
                                <input type="checkbox"
                                       name="student_ids[]"
                                       value="{{ $student->id }}"
                                       @checked(in_array($student->id, $selectedStudentIds, true))
                                       x-model.number="selectedStudentIds"
                                       class="h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-semibold text-slate-800">{{ $student->name }}</span>
                                    <span class="block truncate text-[11px] text-slate-500">{{ $identity }}</span>
                                </span>
                                @if($currentClass)
                                    <span class="badge badge-green shrink-0">{{ $currentClass }}</span>
                                @else
                                    <span class="badge badge-slate shrink-0">Belum ditempatkan</span>
                                @endif
                            </label>
                        @empty
                            <p class="px-3 py-8 text-center text-sm text-slate-500">Belum ada siswa aktif.</p>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            @disabled($students->isEmpty() || $classes->isEmpty())
                            :disabled="cannotSubmit"
                            class="btn btn-primary disabled:cursor-not-allowed disabled:opacity-50">
                        Tempatkan siswa terpilih
                    </button>
                </div>
            </form>
            @if($classes->isEmpty())<p class="form-hint mt-3 text-amber-700">Belum ada kelas pada tahun ajaran aktif. Buat kelas terlebih dahulu.</p>@endif
        </section>

        <section class="card overflow-hidden" x-data="enrollmentRoster" data-class-filter="{{ $selectedClassId }}">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="section-title">Penempatan aktif</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Menampilkan <span x-text="visibleCount"></span> dari {{ $enrollments->count() }} siswa
                    </p>
                </div>
                <div>
                    <label for="enrollment-class-filter" class="form-label">Filter kelas penempatan</label>
                    <select id="enrollment-class-filter" x-model="classFilter" class="form-select !py-2 text-xs sm:min-w-56">
                        <option value="all">Semua kelas</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table min-w-[620px]">
                    <thead><tr><th>Nama siswa</th><th>NIS / Username</th><th>Kelas</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                        @forelse($enrollments as $enrollment)
                            <tr data-enrollment-roster-row
                                data-class-id="{{ $enrollment->class_id }}"
                                x-show="matchesClass($el.dataset.classId)"
                                x-cloak>
                                <td class="font-semibold text-slate-800">{{ $enrollment->student->name }}</td>
                                <td class="font-mono text-xs text-slate-500">{{ $enrollment->student->nis ?: $enrollment->student->username }}</td>
                                <td>{{ $enrollment->schoolClass->name }}</td>
                                <td class="text-right">
                                    <form action="{{ route('admin.enrollments.destroy', $enrollment) }}" method="POST" data-confirm="Hapus penempatan {{ $enrollment->student->name }} dari semester ini?">
                                        @csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-sm text-slate-400">Belum ada penempatan untuk semester aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($enrollments->isNotEmpty())
                    <p x-show="visibleCount === 0" x-cloak class="px-5 py-8 text-center text-sm text-slate-500">
                        Tidak ada siswa pada filter kelas ini.
                    </p>
                @endif
            </div>
        </section>
    @else
        <div class="card empty-state">
            <p>Belum ada semester aktif.</p>
            <a href="{{ route('admin.semesters.index') }}" class="font-semibold text-emerald-800">Pilih semester aktif →</a>
        </div>
    @endif
</div>
@endsection