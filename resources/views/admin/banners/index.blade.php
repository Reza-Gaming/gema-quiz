@extends('layouts.app', ['title' => 'Kelola Banner Login'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#17664e]">Pengaturan login</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#143e32] sm:text-[28px]">Banner & Slider Login</h1>
            <p class="mt-1.5 text-xs text-slate-500">Kelola gambar, judul, dan pesan motivasi di panel hijau halaman login.</p>
        </div>
        <a href="{{ route('admin.banners.create') }}" class="btn btn-primary !rounded-xl !px-4 !py-2.5 !text-xs shadow-sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah banner baru
        </a>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="card overflow-hidden !rounded-2xl border border-slate-100 shadow-sm">
        <div class="table-scroll" role="region" aria-label="Daftar banner login, geser untuk melihat kolom lainnya" tabindex="0">
            <table class="data-table min-w-[700px]">
                <thead>
                    <tr>
                        <th class="!py-3.5 !pl-6 text-left !text-xs !font-bold">Preview / Gambar</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Tag & Judul</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Deskripsi</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Urutan</th>
                        <th class="!py-3.5 text-left !text-xs !font-bold">Status</th>
                        <th class="!py-3.5 !pr-6 text-right !text-xs !font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($banners as $banner)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="!py-3.5 !pl-6">
                                <div class="relative h-14 {{ ($banner->image_ratio ?? '16:9') === '9:16' ? 'w-8' : 'w-20' }} overflow-hidden rounded-lg bg-emerald-800 text-white shadow-inner flex items-center justify-center text-[10px] font-bold">
                                    @if($banner->image_path)
                                        <img src="{{ asset('storage/' . $banner->image_path) }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        <div class="p-1 text-center text-emerald-200 leading-tight">GemaQuiz</div>
                                    @endif
                                </div>
                            </td>
                            <td class="!py-3.5">
                                <span class="inline-block rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-[#17664e]">{{ $banner->tag ?? 'Belajar Tanpa Batas' }}</span>
                                <p class="mt-1 text-xs font-bold text-slate-800">{{ $banner->title }} {{ $banner->subtitle }}</p>
                            </td>
                            <td class="!py-3.5 max-w-xs text-xs text-slate-500 truncate" title="{{ $banner->description }}">
                                {{ $banner->description ?? '—' }}
                            </td>
                            <td class="!py-3.5 text-xs font-mono font-bold text-slate-600">
                                #{{ $banner->order }}
                            </td>
                            <td class="!py-3.5">
                                <span class="badge {{ $banner->is_active ? 'badge-green' : 'badge-slate' }} !text-[10px]">
                                    {{ $banner->is_active ? 'Aktif' : 'Non-aktif' }}
                                </span>
                            </td>
                            <td class="!py-3.5 !pr-6 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-secondary !px-3 !py-1.5 !text-[11px]">Edit</a>
                                <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST" class="inline-block" data-confirm="Hapus banner ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn !bg-rose-50 !text-rose-600 hover:!bg-rose-100 !px-3 !py-1.5 !text-[11px]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-400">Belum ada banner login.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($banners->hasPages())
            <div class="border-t border-slate-100 p-4">
                {{ $banners->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
