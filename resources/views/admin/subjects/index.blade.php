@extends('layouts.app', ['title' => 'Mata Pelajaran'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Mata Pelajaran</h1>
            <p class="text-slate-500 text-sm">Kelola kurikulum dan mata pelajaran untuk bank evaluasi kuis.</p>
        </div>
        <div>
            <a href="{{ route('admin.subjects.create') }}" class="inline-flex items-center space-x-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Mata Pelajaran</span>
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Kode Mapel</th>
                        <th class="py-3.5 px-4">Nama Mata Pelajaran</th>
                        <th class="py-3.5 px-4">Jumlah Kuis Dibuat</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($subjects as $sub)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-mono font-bold text-xs text-emerald-700">
                            {{ $sub->code }}
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800">
                            {{ $sub->name }}
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 text-xs">
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 font-semibold">{{ $sub->quizzes_count }} kuis</span>
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-2">
                            <a href="{{ route('admin.subjects.edit', $sub) }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800">Edit</a>
                            <form action="{{ route('admin.subjects.destroy', $sub) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus mata pelajaran {{ $sub->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center py-8 text-slate-400 text-sm">Belum ada mata pelajaran terdaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

