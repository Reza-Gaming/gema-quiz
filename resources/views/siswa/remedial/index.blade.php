@extends('layouts.app', ['title' => 'Ujian Susulan'])

@section('content')
@php
    $statusLabels = [
        'in_progress'     => ['label' => 'Sedang dikerjakan', 'class' => 'badge-amber'],
        'submitted'       => ['label' => 'Dikumpulkan', 'class' => 'badge-blue'],
        'grading_pending' => ['label' => 'Menunggu penilaian', 'class' => 'badge-amber'],
        'completed'       => ['label' => 'Selesai dinilai', 'class' => 'badge-green'],
    ];
    $oldCode = (string) old('code', '');
    $initialDigits = array_pad(array_slice(str_split($oldCode), 0, 6), 6, '');
@endphp

<div class="space-y-6">

    <!-- Header Bersih & Ringkas -->
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#17664e]">Ruang siswa</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#143e32] sm:text-[28px]">Ujian Susulan</h1>
            <p class="mt-1 text-xs text-slate-500">Masukkan kode 6 digit dari guru untuk memulai ujian susulan atau remedial.</p>
        </div>
    </div>

    <!-- Card Input Kode Bersih & Rapi Terpusat -->
    <div class="card !rounded-2xl border border-slate-100 p-6 sm:p-8 shadow-sm">
        @if(session('error'))
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                <svg class="h-4 w-4 shrink-0 text-rose-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <form
            action="{{ route('siswa.remedial.redeem') }}"
            method="POST"
            class="space-y-6"
            x-data='{
                digits: @json($initialDigits),
                code: @json($oldCode),
                sync() {
                    this.code = this.digits.join("");
                },
                focusInput(idx) {
                    this.$nextTick(() => {
                        const el = document.getElementById("otp-" + (idx + 1));
                        if (el) {
                            el.focus();
                            el.select();
                        }
                    });
                },
                handleInput(idx, e) {
                    const val = e.target.value.replace(/\D/g, "");
                    if (val.length === 0) {
                        this.digits[idx] = "";
                        this.sync();
                        return;
                    }
                    if (val.length === 1) {
                        this.digits[idx] = val;
                        this.sync();
                        if (idx < 5) {
                            this.focusInput(idx + 1);
                        }
                    } else {
                        // Jika input lebih dari 1 angka (misal auto-complete atau copy-paste)
                        const chars = val.split("").slice(0, 6 - idx);
                        chars.forEach((c, offset) => {
                            if (idx + offset < 6) {
                                this.digits[idx + offset] = c;
                            }
                        });
                        this.sync();
                        const nextIdx = Math.min(idx + chars.length, 5);
                        this.focusInput(nextIdx);
                    }
                },
                handleKeydown(idx, e) {
                    if (e.key === "Backspace") {
                        if (!this.digits[idx] && idx > 0) {
                            e.preventDefault();
                            this.digits[idx - 1] = "";
                            this.sync();
                            this.focusInput(idx - 1);
                        }
                    } else if (e.key === "ArrowLeft" && idx > 0) {
                        e.preventDefault();
                        this.focusInput(idx - 1);
                    } else if (e.key === "ArrowRight" && idx < 5) {
                        e.preventDefault();
                        this.focusInput(idx + 1);
                    }
                },
                handlePaste(e) {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData).getData("text").replace(/\D/g, "");
                    if (!pasted) return;
                    const chars = pasted.split("").slice(0, 6);
                    chars.forEach((c, idx) => {
                        this.digits[idx] = c;
                    });
                    this.sync();
                    const nextIdx = Math.min(chars.length, 5);
                    this.focusInput(nextIdx);
                },
                init() {
                    this.$nextTick(() => this.focusInput(0));
                }
            }'
        >
            @csrf
            <input type="hidden" name="code" value="{{ $oldCode }}" :value="code">

            <div class="flex flex-col items-center">
                <label class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-600">Kode Ujian Dari Guru</label>

                <!-- 6 Kotak Digit Otomatis Pindah Saat Diketik -->
                <div class="flex items-center justify-center gap-2.5 sm:gap-4">
                    <template x-for="(digit, idx) in digits" :key="idx">
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="1"
                            data-otp-digit
                            :id="'otp-' + (idx + 1)"
                            :value="digit"
                            :class="digit !== '' ? 'is-filled border-[#17664e] bg-emerald-50/50' : 'border-slate-300 bg-white'"
                            class="otp-digit h-14 w-12 sm:h-16 sm:w-14 rounded-xl text-center text-xl sm:text-2xl font-black text-[#143e32] shadow-sm transition-all focus:border-[#17664e] focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-700/10"
                            @input="handleInput(idx, $event)"
                            @keydown="handleKeydown(idx, $event)"
                            @paste="handlePaste($event)"
                            @focus="$event.target.select()"
                            autocomplete="off"
                        >
                    </template>
                </div>

                @error('code')
                    <p class="mt-3 text-center text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror

                <!-- Tombol Gunakan Kode -->
                <div class="mt-6 w-full max-w-sm">
                    <button
                        type="submit"
                        :disabled="code.length !== 6"
                        class="btn btn-primary w-full !rounded-xl !py-3.5 !text-xs !font-bold shadow-sm transition active:scale-[0.99] disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        Mulai Ujian Susulan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Riwayat Ujian Susulan -->
    <section class="card overflow-hidden !rounded-2xl border border-slate-100 shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Riwayat Ujian Susulan</h2>
                <p class="mt-0.5 text-xs text-slate-400">Daftar pengerjaan kuis menggunakan kode khusus dari guru.</p>
            </div>
            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                {{ $attempts->count() }} pengerjaan
            </span>
        </div>

        @if($attempts->isEmpty())
            <div class="px-4 py-12 text-center text-xs text-slate-400">
                Belum ada riwayat ujian susulan.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table min-w-[720px]">
                    <thead>
                        <tr>
                            <th class="!py-3.5 !pl-6 text-left !text-xs !font-bold">Kuis</th>
                            <th class="!py-3.5 text-left !text-xs !font-bold">Kelas</th>
                            <th class="!py-3.5 text-left !text-xs !font-bold">Kode</th>
                            <th class="!py-3.5 text-left !text-xs !font-bold">Waktu</th>
                            <th class="!py-3.5 text-left !text-xs !font-bold">Status</th>
                            <th class="!py-3.5 text-left !text-xs !font-bold">Nilai</th>
                            <th class="!py-3.5 !pr-6 text-right !text-xs !font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($attempts as $attempt)
                            @php
                                $meta = $statusLabels[$attempt->status] ?? ['label' => ucfirst($attempt->status), 'class' => 'badge-slate'];
                                $scoreVisible = $attempt->quiz->show_result && $attempt->final_score !== null;
                            @endphp
                            <tr class="transition hover:bg-slate-50/70 @include('partials.remedial-row-class', ['attempt' => $attempt])">
                                <td class="!py-3.5 !pl-6 max-w-[220px]">
                                    <p class="truncate text-xs font-bold text-slate-800">{{ $attempt->quiz->title }}</p>
                                    <p class="mt-0.5 truncate text-[11px] text-slate-400">{{ $attempt->quiz->subject?->name ?? 'Mata pelajaran' }}</p>
                                    @include('partials.remedial-attempt-badge', ['attempt' => $attempt])
                                </td>
                                <td class="!py-3.5 text-xs text-slate-600">{{ $attempt->quiz->schoolClass?->name ?? '—' }}</td>
                                <td class="!py-3.5 font-mono text-xs font-bold tracking-widest text-[#17664e]">
                                    {{ $attempt->remedialCode?->code ?? '—' }}
                                </td>
                                <td class="!py-3.5 text-xs text-slate-500">
                                    {{ $attempt->started_at?->translatedFormat('d M Y, H:i') ?? '—' }}
                                </td>
                                <td class="!py-3.5">
                                    <span class="badge {{ $meta['class'] }} !text-[11px]">{{ $meta['label'] }}</span>
                                </td>
                                <td class="!py-3.5 text-xs font-bold">
                                    @if($scoreVisible)
                                        <span class="{{ (float) $attempt->final_score >= ($attempt->quiz->teacher?->kkmValue() ?? 75) ? 'text-[#17664e] font-extrabold' : 'text-rose-600 font-extrabold' }}">
                                            {{ number_format((float) $attempt->final_score, 1, ',', '.') }}
                                        </span>
                                    @elseif($attempt->isSubmitted())
                                        <span class="text-[11px] font-medium text-slate-400">
                                            {{ $attempt->quiz->show_result ? 'Menunggu penilaian' : 'Belum diumumkan' }}
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="!py-3.5 !pr-6 text-right">
                                    @if($attempt->isInProgress())
                                        <a href="{{ route('siswa.attempts.take', $attempt) }}" class="btn btn-primary !rounded-xl !px-3.5 !py-1.5 !text-xs">
                                            Lanjutkan
                                        </a>
                                    @else
                                        <a href="{{ route('siswa.attempts.result', $attempt) }}" class="btn btn-secondary !rounded-xl !px-3.5 !py-1.5 !text-xs">
                                            Lihat hasil
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

</div>
@endsection
