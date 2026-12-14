<?php

namespace App\Services;

use App\Models\ClassEnrollment;
use App\Models\Quiz;
use App\Models\Semester;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    /**
     * Kirim notifikasi ke satu pengguna.
     */
    public static function send(
        User|int $user,
        string $title,
        ?string $body = null,
        ?string $url = null,
        string $type = 'info',
    ): SystemNotification {
        return SystemNotification::create([
            'user_id' => $user instanceof User ? $user->id : $user,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ]);
    }

    /**
     * Kirim notifikasi yang sama ke banyak pengguna sekaligus.
     *
     * @param  iterable<User|int>  $users
     * @return int Jumlah notifikasi yang dibuat.
     */
    public static function sendMany(
        iterable $users,
        string $title,
        ?string $body = null,
        ?string $url = null,
        string $type = 'info',
    ): int {
        $ids = collect($users)
            ->map(fn ($user) => $user instanceof User ? $user->id : (int) $user)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return 0;
        }

        $now = now();

        $rows = $ids->map(fn (int $id) => [
            'user_id' => $id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        SystemNotification::insert($rows);

        return count($rows);
    }

    /**
     * Ambil ID siswa yang terdaftar pada sebuah kelas untuk semester aktif.
     *
     * @return Collection<int, int>
     */
    public static function studentIdsForClass(int $classId): Collection
    {
        $semester = Semester::current();

        if ($semester !== null) {
            $ids = ClassEnrollment::query()
                ->where('class_id', $classId)
                ->where('semester_id', $semester->id)
                ->pluck('student_id');

            if ($ids->isNotEmpty()) {
                return $ids->unique()->values();
            }
        }

        return ClassEnrollment::query()
            ->where('class_id', $classId)
            ->pluck('student_id')
            ->unique()
            ->values();
    }

    /**
     * Beri tahu seluruh siswa di kelas bahwa kuis baru tersedia.
     */
    public static function notifyQuizPublished(Quiz $quiz): int
    {
        return self::sendMany(
            self::studentIdsForClass($quiz->class_id),
            'Kuis baru tersedia',
            "Kuis \"{$quiz->title}\" telah diterbitkan. Periksa jadwal dan kerjakan sesuai waktu yang tersedia.",
            route('siswa.quizzes.index'),
            'quiz',
        );
    }

    /**
     * Beri tahu siswa bahwa nilai esainya sudah dinilai/diperbarui.
     */
    public static function notifyGradesUpdated(User|int $student, Quiz $quiz): SystemNotification
    {
        return self::send(
            $student,
            'Nilai kuis diperbarui',
            "Guru telah memperbarui nilai Anda untuk kuis \"{$quiz->title}\".",
            route('siswa.results.index'),
            'grade',
        );
    }
}
