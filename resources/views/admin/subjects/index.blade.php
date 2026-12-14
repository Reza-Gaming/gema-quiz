@extends('layouts.app', ['title' => 'Mata Pelajaran'])

@section('content')
<div class="space-y-5">

    <div class="page-header">
        <div>
            <p class="page-header-eyebrow">Administrator</p>
            <h1 class="page-header-title">Mata Pelajaran</h1>
            <p class="page-header-desc">Kelola kurikulum dan mata pelajaran untuk bank evaluasi kuis.</p>
        </div>
        <a href="{{ route('admin.subjects.create') }}" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Mata Pelajaran
        </a>
    </div>

    <div class="card overflow-hidden">
        <div class="table-scroll" role="region" aria-label="Daftar mata pelajaran, geser untuk melihat kolom lainnya" tabindex="0">
            <table class="data-table min-w-[560px]">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Mata Pelajaran</th>
                        <th>Jumlah Kuis</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subjects as $sub)
                    <tr>
                        <td>
                            <span class="font-mono font-bold text-xs text-brand-700 bg-brand-50 px-2 py-1 rounded-md">{{ $sub->code }}</span>
                        </td>
                        <td class="font-semibold text-slate-800">{{ $sub->name }}</td>
                        <td>
                            <span class="badge badge-slate">{{ $sub->quizzes_count }} kuis</span>
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('admin.subjects.edit', $sub) }}" class="text-xs font-semibold text-brand-700 hover:text-brand-900">Edit</a>
                                <form action="{{ route('admin.subjects.destroy', $sub) }}" method="POST"
                                      data-confirm="Hapus mata pelajaran {{ $sub->name }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                <svg class="h-8 w-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                Belum ada mata pelajaran terdaftar.
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
