@extends('layouts.app', ['title' => 'Buat Kuis Baru'])

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Buat Paket Kuis Baru</h1>
            <p class="text-slate-500 text-sm">Tentukan judul, kelas sasaran, jadwal, durasi, serta bobot nilai.</p>
        </div>
        <a href="{{ route('guru.quizzes.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8"
         x-data="{
             mcWeight: {{ old('weight_mc', 50) }},
             essayWeight: {{ old('weight_essay', 50) }},
             updateFromMc() {
                 this.mcWeight = Math.min(100, Math.max(0, parseInt(this.mcWeight) || 0));
                 this.essayWeight = 100 - this.mcWeight;
             },
             updateFromEssay() {
                 this.essayWeight = Math.min(100, Math.max(0, parseInt(this.essayWeight) || 0));
                 this.mcWeight = 100 - this.essayWeight;
             }
         }">
        <form action="{{ route('guru.quizzes.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Judul Kuis / Ujian *</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Evaluasi Tengah Semester Pemrograman Web" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 font-semibold">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Mata Pelajaran *</label>
                    <select name="subject_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}" {{ old('subject_id') == $sub->id ? 'selected' : '' }}>
                                [{{ $sub->code }}] {{ $sub->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kelas Sasaran *</label>
                    <select name="class_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ old('class_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->academic_year }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Petunjuk & Instruksi Pengerjaan</label>
                <textarea name="instructions" rows="3" placeholder="Tuliskan petunjuk pengerjaan soal, aturan kejujuran, dan catatan penting untuk siswa..." class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">{{ old('instructions') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Waktu Mulai Akses *</label>
                    <input type="datetime-local" name="start_time" value="{{ old('start_time', now()->format('Y-m-d\TH:i')) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Waktu Selesai Akses *</label>
                    <input type="datetime-local" name="end_time" value="{{ old('end_time', now()->addDays(7)->format('Y-m-d\TH:i')) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Durasi Pengerjaan (Menit) *</label>
                    <input type="number" name="duration_minutes" value="{{ old('duration_minutes', 60) }}" min="1" max="600" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 font-bold">
                </div>
            </div>

            <!-- Pembobotan PG & Esai Sesuai PRD Bagian 6.4 (Total harus 100) -->
            <div class="bg-emerald-50/60 p-5 rounded-2xl border border-emerald-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-900">Pembagian Bobot Penilaian (Total Wajib 100)</span>
                    <span class="text-xs font-bold text-emerald-700">Total: <span x-text="parseInt(mcWeight) + parseInt(essayWeight)">100</span>%</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bobot Pilihan Ganda (%)</label>
                        <input type="number" name="weight_mc" x-model="mcWeight" @input="updateFromMc" min="0" max="100" required class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-white text-sm font-bold focus:ring-2 focus:ring-emerald-500">
                        <span class="text-[11px] text-slate-500 mt-0.5 block">Diperiksa otomatis oleh sistem.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bobot Esai (%)</label>
                        <input type="number" name="weight_essay" x-model="essayWeight" @input="updateFromEssay" min="0" max="100" required class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-white text-sm font-bold focus:ring-2 focus:ring-emerald-500">
                        <span class="text-[11px] text-slate-500 mt-0.5 block">Diperiksa secara manual oleh guru.</span>
                    </div>
                </div>
            </div>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="{{ route('guru.quizzes.index') }}" class="px-5 py-2.5 border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-md transition">
                    Simpan & Lanjutkan ke Input Soal &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

