@extends('layouts.app', ['title' => 'Dashboard Administrator'])

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Panel Administrator</h1>
            <p class="text-slate-500 text-sm mt-0.5">Kelola data master pengguna, kelas, mata pelajaran, dan pantau aktivitas evaluasi sekolah.</p>
        </div>
        <div class="flex items-center space-x-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                Sistem Aktif & Terhubung
            </span>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Guru</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['total_guru'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Pengajar terdaftar</div>
        </div>
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Siswa</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['total_siswa'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Peserta didik</div>
        </div>
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Kelas</div>
            <div class="text-3xl font-extrabold text-purple-600 mt-2">{{ $stats['total_classes'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Rombel aktif</div>
        </div>
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Kuis Dibuat</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2">{{ $stats['total_quizzes'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $stats['total_attempts'] }} kali dikerjakan</div>
        </div>
    </div>

    <!-- Quick Navigation Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <a href="{{ route('admin.users.index') }}" class="group bg-white p-5 rounded-2xl shadow-sm border border-slate-200 hover:border-emerald-500 hover:shadow-md transition">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold mb-3 group-hover:scale-105 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </div>
            <h3 class="font-bold text-slate-800 group-hover:text-emerald-700 transition">Manajemen Pengguna</h3>
            <p class="text-xs text-slate-500 mt-1">Tambah, ubah, atau atur peran akun admin, guru, dan siswa.</p>
        </a>

        <a href="{{ route('admin.classes.index') }}" class="group bg-white p-5 rounded-2xl shadow-sm border border-slate-200 hover:border-blue-500 hover:shadow-md transition">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold mb-3 group-hover:scale-105 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </div>
            <h3 class="font-bold text-slate-800 group-hover:text-blue-700 transition">Kelas & Penempatan Siswa</h3>
            <p class="text-xs text-slate-500 mt-1">Atur daftar kelas rombongan belajar dan masukkan siswa ke kelas sasaran.</p>
        </a>

        <a href="{{ route('admin.subjects.index') }}" class="group bg-white p-5 rounded-2xl shadow-sm border border-slate-200 hover:border-purple-500 hover:shadow-md transition">
            <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold mb-3 group-hover:scale-105 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
            <h3 class="font-bold text-slate-800 group-hover:text-purple-700 transition">Mata Pelajaran</h3>
            <p class="text-xs text-slate-500 mt-1">Kelola kurikulum kode dan nama mata pelajaran sekolah.</p>
        </a>
    </div>

    <!-- Recent Quizzes List -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-800 mb-4">Aktivitas Kuis Terbaru</h2>
        @if($recentQuizzes->isEmpty())
            <p class="text-sm text-slate-400 text-center py-6">Belum ada kuis yang dibuat.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                            <th class="py-3 px-2">Kuis</th>
                            <th class="py-3 px-2">Guru</th>
                            <th class="py-3 px-2">Mapel / Kelas</th>
                            <th class="py-3 px-2">Jadwal</th>
                            <th class="py-3 px-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentQuizzes as $q)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3 px-2 font-medium text-slate-800">{{ $q->title }}</td>
                            <td class="py-3 px-2 text-slate-600">{{ $q->teacher->name }}</td>
                            <td class="py-3 px-2">
                                <span class="font-semibold text-slate-700">{{ $q->subject->code }}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600">{{ $q->schoolClass->name }}</span>
                            </td>
                            <td class="py-3 px-2 text-xs text-slate-500">
                                {{ $q->start_time->format('d/m/Y H:i') }} - {{ $q->end_time->format('d/m/Y H:i') }}
                            </td>
                            <td class="py-3 px-2">
                                @if($q->status === 'published')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Terbit</span>
                                @elseif($q->status === 'closed')
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Ditutup</span>
                                @else
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">Draf</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

