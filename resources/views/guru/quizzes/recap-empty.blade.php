@extends('layouts.app', ['title' => 'Statistik Nilai'])

@section('content')
<div class="space-y-6">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#17664e]">Ruang guru</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#143e32] sm:text-[28px]">Statistik nilai</h1>
        <p class="mt-1.5 text-xs text-slate-500">Dari angka menjadi langkah belajar yang lebih baik.</p>
    </div>

    <div class="card !rounded-2xl p-12 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-[#17664e]">
            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </div>
        <h2 class="mt-4 text-base font-bold text-slate-800">Belum Ada Kuis</h2>
        <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500">Buat kuis pertama Anda dan tunggu siswa mengerjakan untuk melihat statistik mendalam dan analisis nilai.</p>
        <div class="mt-6">
            <a href="{{ route('guru.quizzes.create') }}" class="btn btn-primary !rounded-xl !px-5 !py-2.5 !text-xs">
                Buat kuis baru →
            </a>
        </div>
    </div>
</div>
@endsection
