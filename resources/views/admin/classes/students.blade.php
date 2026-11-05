@extends('layouts.app', ['title' => 'Penempatan Siswa - ' . $class->name])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('admin.classes.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">&larr; Kembali ke Daftar Kelas</a>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 mt-1">Penempatan Siswa: {{ $class->name }}</h1>
            <p class="text-slate-500 text-sm">Tahun Ajaran {{ $class->academic_year }} &bull; Total Terdaftar: {{ $class->students->count() }} Siswa</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Tambah Siswa ke Kelas Ini -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 h-fit">
            <h3 class="font-bold text-slate-800 mb-1">Tambahkan Siswa ke Kelas</h3>
            <p class="text-xs text-slate-500 mb-4">Pilih siswa aktif yang belum ditempatkan ke kelas ini.</p>

            <form action="{{ route('admin.classes.students.assign', $class) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pilih Siswa</label>
                    <select name="student_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
                        <option value="">-- Pilih Nama Siswa --</option>
                        @foreach($availableStudents as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->username }})</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" {{ $availableStudents->isEmpty() ? 'disabled' : '' }} class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-semibold text-sm rounded-xl shadow-sm transition">
                    + Masukkan ke {{ $class->name }}
                </button>
            </form>
        </div>

        <!-- Daftar Siswa yang Sudah Ada di Kelas Ini -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <h3 class="font-bold text-slate-800 mb-4">Daftar Anggota Kelas ({{ $class->students->count() }} Siswa)</h3>

            @if($class->students->isEmpty())
                <div class="text-center py-12 text-slate-400 text-sm">
                    Belum ada siswa yang ditempatkan di kelas ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase">
                                <th class="py-3 px-3">No</th>
                                <th class="py-3 px-3">Nama Siswa</th>
                                <th class="py-3 px-3">NIS / Username</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($class->students as $idx => $student)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-3 text-xs text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3 font-semibold text-slate-800">{{ $student->name }}</td>
                                <td class="py-3 px-3 font-mono text-xs text-slate-600">{{ $student->username }}</td>
                                <td class="py-3 px-3 text-right">
                                    <form action="{{ route('admin.classes.students.remove', [$class, $student]) }}" method="POST" class="inline-block" onsubmit="return confirm('Keluarkan siswa {{ $student->name }} dari kelas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">
                                            Keluarkan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

