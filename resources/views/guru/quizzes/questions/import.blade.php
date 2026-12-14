@extends('layouts.app', ['title' => 'Import Soal Word - ' . $quiz->title])

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">
                    {{ $quiz->subject->code }} &bull; {{ $quiz->subject->name }}
                </span>
                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Kelas {{ $quiz->schoolClass->name }}
                </span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Import Soal dari Word</h1>
            <p class="text-sm text-slate-500 mt-1">Kuis: {{ $quiz->title }}</p>
        </div>
        <a href="{{ route('guru.quizzes.show', $quiz) }}" class="inline-flex items-center text-sm font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali ke Kuis
        </a>
    </div>

    @if(session('import_errors'))
        <div class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 shadow-sm">
            <div class="flex items-start space-x-3">
                <svg class="w-5 h-5 text-rose-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-rose-900">Beberapa bagian perlu diperbaiki</h2>
                    <p class="text-xs text-rose-700 mt-1">Perbaiki file Word sesuai daftar berikut, lalu unggah ulang.</p>
                    <ul class="mt-3 space-y-1.5 text-xs list-disc list-inside max-h-64 overflow-y-auto pr-2">
                        @foreach(session('import_errors') as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Upload Card -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
            <div class="flex items-center space-x-3 mb-5">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-bold text-slate-800">Unggah File Word</h2>
                    <p class="text-xs text-slate-500">Format yang didukung: .docx (Word 2007 atau lebih baru), maksimal 5 MB.</p>
                </div>
            </div>

            <form action="{{ route('guru.quizzes.questions.import.preview', $quiz) }}" method="POST" enctype="multipart/form-data"
                  x-data="questionImport">
                @csrf

                <label for="word-file"
                       @dragover.prevent="startDragging"
                       @dragleave.prevent="stopDragging"
                       @drop.prevent="handleDrop"
                       :class="dropZoneClass"
                       class="block cursor-pointer rounded-2xl border-2 border-dashed p-8 text-center transition">
                    <input x-ref="file" id="word-file" type="file" name="file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                           class="sr-only" @change="updateFileName">
                    <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 text-emerald-600 flex items-center justify-center mx-auto mb-3 shadow-sm">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-bold text-slate-700">Tarik file Word ke sini, atau klik untuk memilih</p>
                    <p class="text-xs text-slate-500 mt-1">File akan diproses terlebih dahulu. Anda dapat memeriksa pratinjau sebelum menyimpan.</p>
                    <p x-show="fileName" x-cloak class="mt-3 inline-flex items-center space-x-2 px-3 py-1.5 rounded-lg bg-white border border-emerald-200 text-xs font-semibold text-emerald-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="fileName"></span>
                    </p>
                    <p x-show="hasNoFileName" class="mt-3 text-[11px] text-slate-400">Belum ada file dipilih</p>
                </label>

                @error('file')
                    <p class="text-xs text-rose-600 font-semibold mt-2">{{ $message }}</p>
                @enderror

                <div class="mt-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-[11px] text-slate-500">
                        Soal yang diimpor akan <span class="font-bold text-slate-700">ditambahkan</span> ke kuis ini. Soal lama tidak dihapus.
                    </p>
                    <button type="submit" class="inline-flex items-center justify-center space-x-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                        <span>Lanjut: Pratinjau Soal</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </form>
        </div>

        <!-- Template Card -->
        <div class="space-y-5">
            <div class="bg-emerald-800 rounded-2xl shadow-sm p-6 text-white">
                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center mb-4">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 4h10a2 2 0 012 2v6H5V6a2 2 0 012-2z"/>
                    </svg>
                </div>
                <h2 class="font-bold">Belum punya formatnya?</h2>
                <p class="text-xs text-emerald-100 mt-2 leading-relaxed">Unduh template Word yang sudah disiapkan. Template berisi contoh soal PG dan contoh soal esai.</p>
                <a href="{{ route('guru.quizzes.questions.import.template', $quiz) }}"
                   class="mt-4 inline-flex w-full items-center justify-center space-x-2 px-4 py-2.5 bg-white hover:bg-emerald-50 text-emerald-800 rounded-xl text-xs font-bold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4"/></svg>
                    <span>Unduh Template Word</span>
                </a>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">Tiga Langkah Mudah</h3>
                <ol class="space-y-3 text-xs text-slate-600">
                    <li class="flex items-start space-x-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center flex-shrink-0">1</span>
                        <span>Unduh template, lalu isi soal di Word.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center flex-shrink-0">2</span>
                        <span>Simpan sebagai <span class="font-semibold text-slate-800">.docx</span> dan unggah di halaman ini.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center flex-shrink-0">3</span>
                        <span>Periksa pratinjau, lalu konfirmasi impor.</span>
                    </li>
                </ol>
            </div>
        </div>
    </div>

    <!-- Format Guide -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <div class="flex items-start space-x-3">
            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="flex-1">
                <h2 class="font-bold text-slate-800">Format yang Dibaca Sistem</h2>
                <p class="text-xs text-slate-500 mt-1">Setiap soal diawali nomor urut (<span class="font-mono font-bold text-slate-700">1.</span>, <span class="font-mono font-bold text-slate-700">2.</span>, dst). Jenis soal dikenali otomatis: ada pilihan jawaban berarti PG, tidak ada berarti esai. Baris <span class="font-mono font-bold text-slate-700">Jawaban</span> dipakai untuk kunci PG. Bobot nilai dibagi otomatis sesuai bobot PG dan Esai yang diatur saat membuat kuis.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Contoh Soal PG</p>
                        <pre class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-[11px] leading-relaxed text-slate-700 overflow-x-auto">1. Ibu kota Indonesia adalah ...
A. Bandung
B. Jakarta
C. Surabaya
D. Medan
Jawaban B</pre>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Contoh Soal Esai</p>
                        <pre class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-[11px] leading-relaxed text-slate-700 overflow-x-auto">2. Jelaskan proses fotosintesis.</pre>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-[11px]">
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                        <span class="font-bold block">Nomor urut soal</span>
                        Mulai dari 1., 2., dan seterusnya.
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800">
                        <span class="font-bold block">Hanya .docx</span>
                        File .doc lama perlu disimpan ulang sebagai .docx.
                    </div>
                    <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-800">
                        <span class="font-bold block">Selalu ada pratinjau</span>
                        Tidak ada soal yang tersimpan sebelum Anda konfirmasi.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
