<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\RemedialCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RemedialCodeController extends Controller
{
    /**
     * Buat kode ujian susulan/remedial 6 digit untuk sebuah kuis.
     */
    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->authorizeQuiz($quiz);

        if ($quiz->status !== 'closed') {
            return back()->with(
                'error',
                'Kode ujian susulan hanya dapat dibuat setelah kuis ditutup.'
            );
        }

        if (! $quiz->questions()->exists()) {
            return back()->with('error', 'Kuis ini belum memiliki soal, sehingga kode ujian susulan belum dapat dibuat.');
        }

        $request->merge([
            'type' => $request->input('type', 'remedial'),
        ]);

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:remedial,susulan,both'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:4320'],
        ], [
            'type.required' => 'Pilih peruntukan kode (Remedial atau Ujian Susulan).',
            'type.in' => 'Pilihan peruntukan kode tidak valid.',
            'duration_minutes.required' => 'Isi masa berlaku kode dalam menit.',
            'duration_minutes.integer' => 'Masa berlaku kode harus berupa angka menit.',
            'duration_minutes.min' => 'Masa berlaku kode minimal 1 menit.',
            'duration_minutes.max' => 'Masa berlaku kode maksimal 4320 menit (72 jam).',
        ]);

        $code = RemedialCode::create([
            'quiz_id' => $quiz->id,
            'teacher_id' => Auth::id(),
            'code' => RemedialCode::generateUniqueCode(),
            'type' => $validated['type'],
            'expires_at' => now()->addMinutes((int) $validated['duration_minutes']),
            'is_active' => true,
        ]);

        $typeLabel = match ($code->type) {
            'remedial' => 'Remedial',
            'susulan' => 'Ujian Susulan',
            default => 'Remedial & Susulan',
        };

        return back()
            ->withFragment('remedial')
            ->with(
                'success',
                "Kode {$typeLabel} [{$code->code}] berhasil dibuat dan berlaku sampai "
                .$code->expires_at->translatedFormat('d M Y, H:i').'.'
            );
    }

    /**
     * Nonaktifkan kode agar tidak dapat dipakai lagi.
     */
    public function deactivate(RemedialCode $remedialCode): RedirectResponse
    {
        $this->authorizeQuiz($remedialCode->quiz);

        if (! $remedialCode->is_active) {
            return back()
                ->withFragment('remedial')
                ->with('error', "Kode {$remedialCode->code} sudah tidak aktif.");
        }

        $remedialCode->update(['is_active' => false]);

        return back()
            ->withFragment('remedial')
            ->with('success', "Kode {$remedialCode->code} berhasil dinonaktifkan.");
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        if (Auth::user()->role === 'admin') {
            return;
        }

        if ($quiz->teacher_id !== Auth::id()) {
            abort(403, 'Akses Ditolak: Anda bukan pemilik kuis ini.');
        }
    }
}
