@extends('layouts.app', ['title' => 'Kenaikan Kelas'])

@section('content')
<div class="space-y-5">
    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Kenaikan kelas</h1>
            <p class="page-header-desc">Tempatkan siswa ke kelas pada tahun ajaran berikutnya tanpa mengubah riwayat kelas dan nilai sebelumnya.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <section class="card p-5">
        <div class="mb-4">
            <h2 class="section-title">Pilih periode asal dan tujuan</h2>
            <p class="mt-1 text-xs text-slate-500">Semester tujuan tidak perlu diaktifkan. Sistem akan menyimpan penempatan khusus untuk semester tersebut.</p>
        </div>
        <form action="{{ route('admin.promotions.index') }}" method="GET" class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="source-semester" class="form-label">Tahun ajaran dan semester asal</label>
                <select id="source-semester" name="source_semester_id" required class="form-select">
                    <option value="">Pilih periode asal</option>
                    @foreach($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected($sourceSemester?->id === $semester->id)>
                            {{ $semester->academicYear->name }} • {{ $semester->name }}{{ $semester->is_active ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="target-semester" class="form-label">Tahun ajaran dan semester tujuan</label>
                <select id="target-semester" name="target_semester_id" required class="form-select">
                    <option value="">Pilih periode tujuan</option>
                    @foreach($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected($targetSemester?->id === $semester->id)>
                            {{ $semester->academicYear->name }} • {{ $semester->name }}{{ $semester->is_active ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="btn btn-secondary">Tampilkan siswa dan pemetaan</button>
            </div>
        </form>
    </section>

    @if(! $sourceSemester)
        <section class="card border border-amber-200 bg-amber-50 p-5">
            <h2 class="text-sm font-bold text-amber-900">Pilih periode asal</h2>
            <p class="mt-1 text-xs leading-5 text-amber-800">Pilih tahun ajaran dan semester asal untuk melihat siswa yang dapat diproses.</p>
        </section>
    @elseif(! $targetSemester)
        <section class="card border border-amber-200 bg-amber-50 p-5">
            <h2 class="text-sm font-bold text-amber-900">Semester tujuan belum tersedia</h2>
            <p class="mt-1 text-xs leading-5 text-amber-800">Buat tahun ajaran baru beserta semester Ganjil terlebih dahulu. Kelas tujuan akan dibuat otomatis saat proses kenaikan disimpan.</p>
            <div class="mt-3 flex flex-wrap gap-3 text-xs font-semibold">
                <a href="{{ route('admin.academic-years.create') }}" class="text-amber-900 underline">Buat tahun ajaran</a>
                <a href="{{ route('admin.semesters.create') }}" class="text-amber-900 underline">Buat semester</a>
            </div>
        </section>
    @elseif($sourceSemester && (int) $sourceSemester->academic_year_id === (int) $targetSemester->academic_year_id)
        <div class="alert alert-error">Periode tujuan harus berada pada tahun ajaran setelah periode asal.</div>
    @else
        <section class="card p-5"
                 x-data="classPromotion"
                 data-selected-student-ids="{{ json_encode($selectedStudentIds) }}">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="section-title">Tinjau kelas dan siswa</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Asal: {{ $sourceSemester?->academicYear->name }} • {{ $sourceSemester?->name }}
                        &rarr; Tujuan: {{ $targetSemester->academicYear->name }} • {{ $targetSemester->name }}
                    </p>
                </div>
                <p class="text-xs font-semibold text-slate-600">
                    Total dipilih: <span class="text-emerald-800" x-text="selectedStudentIds.length"></span> siswa
                </p>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if($promotionGroups->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center text-sm text-slate-500">
                    Belum ada kelas pada tahun ajaran asal.
                </div>
            @else
                <form action="{{ route('admin.promotions.store') }}" method="POST"
                      data-confirm="Proses kenaikan untuk siswa yang dipilih? Penempatan dan nilai pada periode asal tidak akan diubah.">
                    @csrf
                    <input type="hidden" name="source_semester_id" value="{{ $sourceSemester?->id }}">
                    <input type="hidden" name="target_semester_id" value="{{ $targetSemester->id }}">

                    <div class="space-y-4">
                        @foreach($promotionGroups as $group)
                            @php
                                $sourceClass = $group['class'];
                                $sourceClassId = $sourceClass->id;
                                $targetNameError = $errors->first("mappings.{$sourceClassId}.target_name");
                            @endphp
                            <section class="rounded-xl border border-slate-200">
                                <header class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-end lg:justify-between">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Kelas asal</p>
                                        <h3 class="mt-1 text-sm font-bold text-slate-800">{{ $sourceClass->name }}</h3>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Dipilih <span class="font-semibold text-slate-700" x-text="selectedCountForClass('{{ $sourceClassId }}')"></span>
                                            dari {{ $group['students']->count() }} siswa
                                        </p>
                                    </div>
                                    <div class="w-full lg:max-w-sm">
                                        <label for="target-class-{{ $sourceClassId }}" class="form-label">Nama kelas tujuan</label>
                                        <input id="target-class-{{ $sourceClassId }}"
                                               type="text"
                                               name="mappings[{{ $sourceClassId }}][target_name]"
                                               value="{{ $group['target_name'] }}"
                                               maxlength="100"
                                               class="form-input {{ $targetNameError ? 'border-rose-400' : '' }}"
                                               placeholder="Contoh: XI RPL 1">
                                        <p class="mt-1 text-[11px] text-slate-500">
                                            @if($group['target_exists'])
                                                Kelas sudah ada; siswa akan dimasukkan ke kelas tersebut.
                                            @elseif($group['target_name'] !== '')
                                                Kelas belum ada dan akan dibuat otomatis.
                                            @elseif($group['suggested_name'] === null)
                                                Kelas tingkat akhir tidak dipilih otomatis; isi nama tujuan jika siswa tertentu akan mengulang.
                                            @else
                                                Isi nama kelas tujuan.
                                            @endif
                                        </p>
                                        @if($targetNameError)
                                            <p class="form-hint text-rose-600">{{ $targetNameError }}</p>
                                        @endif
                                    </div>
                                    <button type="button"
                                            @click="toggleClassStudents('{{ $sourceClassId }}')"
                                            class="btn btn-secondary shrink-0 !py-2 !text-xs">
                                        <span x-text="allStudentsSelected('{{ $sourceClassId }}') ? 'Batalkan pilihan kelas' : 'Pilih semua siswa'"></span>
                                    </button>
                                </header>

                                @if($group['students']->isEmpty())
                                    <p class="px-4 py-5 text-xs text-slate-500">Tidak ada siswa terdaftar pada kelas dan semester asal ini.</p>
                                @else
                                    <div class="grid gap-2 p-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach($group['students'] as $student)
                                            @php
                                                $existingPlacement = $group['target_enrollments']->get($student->id);
                                            @endphp
                                            <label class="flex min-w-0 cursor-pointer items-center gap-2 rounded-lg border border-slate-100 px-3 py-2 hover:bg-slate-50">
                                                <input type="checkbox"
                                                       name="mappings[{{ $sourceClassId }}][student_ids][]"
                                                       value="{{ $student->id }}"
                                                       data-promotion-student
                                                       data-source-class-id="{{ $sourceClassId }}"
                                                       @checked(in_array($student->id, $group['selected_student_ids'], true))
                                                       @disabled($existingPlacement)
                                                       x-model.number="selectedStudentIds"
                                                       class="h-4 w-4 shrink-0 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                                <span class="min-w-0">
                                                    <span class="block truncate text-xs font-semibold text-slate-800">{{ $student->name }}</span>
                                                    <span class="block truncate text-[11px] text-slate-500">
                                                        @if($existingPlacement)
                                                            Sudah ditempatkan di {{ $existingPlacement->schoolClass->name }}
                                                        @else
                                                            {{ $student->nis ?: $student->username }}
                                                        @endif
                                                    </span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endforeach
                    </div>

                    <div class="mt-5 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs leading-5 text-slate-500">
                            Siswa yang tidak dipilih tidak akan dipindahkan. Riwayat dan nilai semester asal tetap tersimpan.
                        </p>
                        <button type="submit"
                                :disabled="cannotSubmit"
                                class="btn btn-primary shrink-0 disabled:cursor-not-allowed disabled:opacity-50">
                            Proses kenaikan (<span x-text="selectedStudentIds.length"></span>)
                        </button>
                    </div>
                </form>
            @endif
        </section>
    @endif
</div>
@endsection
