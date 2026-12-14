<?php

namespace App\Services;

use App\Models\Semester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SemesterFilter
{
    /**
     * Daftar semester untuk pilihan filter, periode terbaru lebih dulu.
     *
     * @return Collection<int, array{id: int, academic_year_id: int, name: string, label: string, is_active: bool}>
     */
    public static function options(): Collection
    {
        return Semester::query()
            ->with('academicYear:id,name')
            ->orderByDesc('academic_year_id')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Semester $semester) => [
                'id' => (int) $semester->id,
                'academic_year_id' => (int) $semester->academic_year_id,
                'name' => $semester->name,
                'label' => ($semester->academicYear?->name ?? 'Tahun ajaran').' • '.$semester->name,
                'is_active' => (bool) $semester->is_active,
            ])
            ->values();
    }

    /**
     * Semester terpilih untuk data yang ditampilkan.
     *
     * Tanpa parameter semester_id, semester aktif menjadi default. Bila form
     * mengirim semester_id kosong, pengguna memilih "semua semester".
     */
    public static function resolve(Request $request): ?Semester
    {
        if ($request->exists('semester_id')) {
            $id = $request->query('semester_id');

            if ($id === null || $id === '' || $id === 'all') {
                return null;
            }

            return Semester::query()->with('academicYear')->find((int) $id);
        }

        return Semester::current();
    }

    /**
     * Apakah pengguna secara eksplisit memilih seluruh periode.
     */
    public static function showsAllPeriods(Request $request): bool
    {
        return $request->exists('semester_id')
            && in_array($request->query('semester_id'), [null, '', 'all'], true);
    }

    /**
     * Batasi query kuis pada semester terpilih. Mendukung kuis lama yang belum
     * memiliki penugasan kelas (class_subject_id) lewat tahun ajaran kelasnya.
     */
    public static function constrainQuizzes(Builder $query, ?Semester $semester): Builder
    {
        if (! $semester) {
            return $query;
        }

        return $query->where(function (Builder $periodQuery) use ($semester): void {
            $periodQuery
                ->whereHas('classSubject', fn (Builder $assignmentQuery) => $assignmentQuery->where('semester_id', $semester->id))
                ->orWhere(function (Builder $legacyQuery) use ($semester): void {
                    $legacyQuery->whereNull('class_subject_id')
                        ->whereHas('schoolClass', fn (Builder $classQuery) => $classQuery->where('academic_year_id', $semester->academic_year_id));
                });
        });
    }

    /**
     * Batasi query pengerjaan/attempt melalui periode kuisnya.
     */
    public static function constrainAttempts(Builder|Relation $query, ?Semester $semester): Builder|Relation
    {
        if (! $semester) {
            return $query;
        }

        return $query->whereHas('quiz', fn (Builder $quizQuery) => self::constrainQuizzes($quizQuery, $semester));
    }
}
