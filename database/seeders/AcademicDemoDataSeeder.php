<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\ClassSubject;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StudentAnswer;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AcademicDemoDataSeeder extends Seeder
{
    private const STUDENT_COUNT_PER_CLASS = 25;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seeder data dummy tidak dapat dijalankan pada environment production.');
        }

        DB::transaction(function (): void {
            $teachers = User::query()
                ->where('role', 'guru')
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            if ($teachers->count() < 2) {
                throw new RuntimeException('Dibutuhkan minimal dua akun guru aktif untuk data dummy.');
            }

            $students = $this->getStudents();
            $academicYear = AcademicYear::updateOrCreate(
                ['name' => '2026/2027'],
                [
                    'starts_on' => '2026-07-01',
                    'ends_on' => '2027-06-30',
                    'is_active' => true,
                ],
            );

            $ganjil = Semester::updateOrCreate(
                ['academic_year_id' => $academicYear->id, 'name' => 'Ganjil'],
                ['starts_on' => '2026-07-01', 'ends_on' => '2026-10-31', 'is_active' => false],
            );
            $genap = Semester::updateOrCreate(
                ['academic_year_id' => $academicYear->id, 'name' => 'Genap'],
                ['starts_on' => '2026-11-01', 'ends_on' => '2027-06-30', 'is_active' => true],
            );

            Semester::query()->update(['is_active' => false]);
            Semester::query()
                ->whereKey($genap->id)
                ->update(['is_active' => true, 'updated_at' => now()]);
            AcademicYear::query()
                ->whereKeyNot($academicYear->id)
                ->update(['is_active' => false]);

            $classes = collect(['X RPL 1', 'X RPL 2', 'XI RPL 1'])
                ->map(fn (string $name) => SchoolClass::updateOrCreate(
                    ['name' => $name, 'academic_year_id' => $academicYear->id],
                    ['academic_year' => $academicYear->name],
                ));

            $subjects = collect([
                ['code' => 'PWPB', 'name' => 'Pemrograman Web dan Perangkat Bergerak'],
                ['code' => 'PBO', 'name' => 'Pemrograman Berorientasi Objek'],
                ['code' => 'BD', 'name' => 'Basis Data'],
                ['code' => 'MAT', 'name' => 'Matematika Terapan'],
                ['code' => 'DPLG', 'name' => 'Dasar-Dasar PPLG'],
                ['code' => 'PD', 'name' => 'Pemrograman Dasar'],
                ['code' => 'JARKOM', 'name' => 'Jaringan Komputer'],
                ['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak'],
            ])->map(fn (array $subject) => Subject::updateOrCreate(
                ['code' => $subject['code']],
                ['name' => $subject['name']],
            ));
            $existingSubjectCodes = ['PWPB', 'PBO', 'BD', 'MAT'];

            foreach ($classes as $classIndex => $class) {
                $classStudents = $students->slice(
                    $classIndex * self::STUDENT_COUNT_PER_CLASS,
                    self::STUDENT_COUNT_PER_CLASS,
                )->values();

                foreach ([$ganjil, $genap] as $semester) {
                    foreach ($classStudents as $student) {
                        $enrollment = ClassEnrollment::firstOrCreate(
                            [
                                'student_id' => $student->id,
                                'semester_id' => $semester->id,
                            ],
                            ['class_id' => $class->id],
                        );

                        if ((int) $enrollment->class_id !== (int) $class->id) {
                            throw new RuntimeException("Siswa {$student->id} sudah ditempatkan pada kelas lain di semester {$semester->name}.");
                        }

                        StudentClass::firstOrCreate([
                            'student_id' => $student->id,
                            'class_id' => $class->id,
                        ]);
                    }

                    foreach ($subjects as $subjectIndex => $subject) {
                        $teacher = $teachers[$subjectIndex % $teachers->count()];
                        $assignment = ClassSubject::firstOrCreate([
                            'class_id' => $class->id,
                            'subject_id' => $subject->id,
                            'teacher_id' => $teacher->id,
                            'semester_id' => $semester->id,
                        ]);

                        if (in_array($subject->code, $existingSubjectCodes, true)) {
                            $quiz = $this->createQuiz($assignment, $class, $subject, $semester, $classIndex, $subjectIndex);
                            $this->createQuestionsAndAttempts($quiz, $classStudents, $subject, $classIndex, $subjectIndex);
                        } else {
                            $quizCount = $this->randomQuizCount($class, $subject, $semester);
                            for ($quizNumber = 1; $quizNumber <= $quizCount; $quizNumber++) {
                                $quiz = $this->createAssessment(
                                    $assignment,
                                    $class,
                                    $subject,
                                    $semester,
                                    'Kuis Acak '.$quizNumber,
                                    $classIndex,
                                    $subjectIndex,
                                    $quizNumber,
                                );
                                $this->createQuestionsAndAttempts(
                                    $quiz,
                                    $classStudents,
                                    $subject,
                                    $classIndex,
                                    $subjectIndex,
                                    $quiz->title,
                                );
                            }
                        }

                        foreach (['UTS', 'UAS'] as $examType) {
                            $exam = $this->createAssessment(
                                $assignment,
                                $class,
                                $subject,
                                $semester,
                                $examType,
                                $classIndex,
                                $subjectIndex,
                            );
                            $this->createQuestionsAndAttempts(
                                $exam,
                                $classStudents,
                                $subject,
                                $classIndex,
                                $subjectIndex,
                                $exam->title,
                            );
                        }
                    }
                }
            }

            $historySubjects = $subjects
                ->filter(fn (Subject $subject) => in_array($subject->code, ['PWPB', 'PBO', 'BD', 'MAT'], true))
                ->values();

            $this->createGradeXHistory(
                $students->take(self::STUDENT_COUNT_PER_CLASS)->values(),
                $teachers,
                $historySubjects,
            );
        });
    }

    private function createGradeXHistory(Collection $students, Collection $teachers, Collection $subjects): void
    {
        $academicYear = AcademicYear::updateOrCreate(
            ['name' => '2025/2026'],
            [
                'starts_on' => '2025-07-01',
                'ends_on' => '2026-06-30',
                'is_active' => false,
            ],
        );
        $semesters = collect([
            [
                'name' => 'Ganjil',
                'starts_on' => '2025-07-01',
                'ends_on' => '2025-12-31',
            ],
            [
                'name' => 'Genap',
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-06-30',
            ],
        ])->map(fn (array $data) => Semester::updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'name' => $data['name']],
            [
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'is_active' => false,
            ],
        ));
        $class = SchoolClass::updateOrCreate(
            ['name' => 'X RPL 1', 'academic_year_id' => $academicYear->id],
            ['academic_year' => $academicYear->name],
        );

        foreach ($semesters as $semesterIndex => $semester) {
            foreach ($students as $student) {
                $enrollment = ClassEnrollment::firstOrCreate(
                    ['student_id' => $student->id, 'semester_id' => $semester->id],
                    ['class_id' => $class->id],
                );

                if ((int) $enrollment->class_id !== (int) $class->id) {
                    throw new RuntimeException("Siswa {$student->id} sudah ditempatkan pada kelas lain di semester {$semester->name}.");
                }

                StudentClass::firstOrCreate([
                    'student_id' => $student->id,
                    'class_id' => $class->id,
                ]);
            }

            foreach ($subjects as $subjectIndex => $subject) {
                $teacher = $teachers[$subjectIndex % $teachers->count()];
                $assignment = ClassSubject::firstOrCreate([
                    'class_id' => $class->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'semester_id' => $semester->id,
                ]);

                $assessments = $semesterIndex === 0
                    ? [
                        ['type' => 'Kuis', 'date' => '2025-09-15 08:00:00'],
                        ['type' => 'UTS', 'date' => '2025-10-15 08:00:00'],
                        ['type' => 'UAS', 'date' => '2025-12-10 08:00:00'],
                    ]
                    : [
                        ['type' => 'Kuis', 'date' => '2026-02-15 08:00:00'],
                        ['type' => 'UTS', 'date' => '2026-03-15 08:00:00'],
                        ['type' => 'UAS', 'date' => '2026-05-25 08:00:00'],
                    ];

                foreach ($assessments as $assessment) {
                    $startTime = CarbonImmutable::parse($assessment['date']);
                    $title = sprintf(
                        '%s Semester %d - %s - %s',
                        $assessment['type'],
                        $semesterIndex + 1,
                        $class->name,
                        $subject->code,
                    );
                    $quiz = Quiz::updateOrCreate(
                        [
                            'class_subject_id' => $assignment->id,
                            'title' => $title,
                        ],
                        [
                            'teacher_id' => $teacher->id,
                            'subject_id' => $subject->id,
                            'class_id' => $class->id,
                            'instructions' => 'Data dummy ujian tahun ajaran 2025/2026.',
                            'start_time' => $startTime,
                            'end_time' => $startTime->addDay(),
                            'duration_minutes' => 60,
                            'weight_mc' => 100,
                            'weight_essay' => 0,
                            'show_result' => true,
                            'shuffle_questions' => true,
                            'shuffle_options' => true,
                            'status' => 'closed',
                        ],
                    );

                    $this->createQuestionsAndAttempts($quiz, $students, $subject, 0, $subjectIndex, $quiz->title);
                }
            }
        }
    }

    private function getStudents(): Collection
    {
        $students = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($students->count() > 3 * self::STUDENT_COUNT_PER_CLASS) {
            throw new RuntimeException('Jumlah akun siswa aktif melebihi 75; data dummy tidak dibuat agar akun yang ada tidak dikeluarkan dari kelas.');
        }

        for ($number = 1; $students->count() < 3 * self::STUDENT_COUNT_PER_CLASS; $number++) {
            $username = sprintf('demo-siswa-%03d', $number);
            $existingUser = User::where('username', $username)->first();

            if ($existingUser) {
                if ($existingUser->role !== 'siswa' || ! $existingUser->is_active) {
                    throw new RuntimeException("Username {$username} sudah digunakan akun non-siswa atau tidak aktif.");
                }

                if (! $students->contains('id', $existingUser->id)) {
                    $students->push($existingUser);
                }

                continue;
            }

            $student = User::create([
                'name' => sprintf('Siswa Dummy %03d', $number),
                'username' => $username,
                'password' => Hash::make('password123'),
                'role' => 'siswa',
                'is_active' => true,
            ]);
            $students->push($student);
        }

        return $students->values();
    }

    private function createQuiz(
        ClassSubject $assignment,
        SchoolClass $class,
        Subject $subject,
        Semester $semester,
        int $classIndex,
        int $subjectIndex,
    ): Quiz {
        $isGenap = $semester->name === 'Genap';
        $periodStart = CarbonImmutable::parse($isGenap ? '2026-11-05 08:00:00' : '2026-09-08 08:00:00');
        $startTime = $periodStart->addDays(($classIndex * 5) + ($subjectIndex * 2));
        $endTime = $startTime->addDay();
        $title = sprintf('%s - %s - %s', $isGenap ? 'Evaluasi Semester 2' : 'Evaluasi Semester 1', $class->name, $subject->code);

        return Quiz::updateOrCreate(
            [
                'class_subject_id' => $assignment->id,
                'title' => $title,
            ],
            [
                'teacher_id' => $assignment->teacher_id,
                'subject_id' => $subject->id,
                'class_id' => $class->id,
                'instructions' => 'Data dummy untuk demonstrasi. Pilih jawaban yang paling tepat.',
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_minutes' => 60,
                'weight_mc' => 100,
                'weight_essay' => 0,
                'show_result' => true,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'status' => $isGenap ? 'published' : 'closed',
            ],
        );
    }

    private function randomQuizCount(SchoolClass $class, Subject $subject, Semester $semester): int
    {
        $key = implode('|', [$class->name, $subject->code, $semester->academicYear->name, $semester->name]);

        return 1 + (hexdec(substr(hash('sha256', $key), 0, 7)) % 3);
    }

    private function createAssessment(
        ClassSubject $assignment,
        SchoolClass $class,
        Subject $subject,
        Semester $semester,
        string $assessmentType,
        int $classIndex,
        int $subjectIndex,
        int $quizNumber = 0,
    ): Quiz {
        $isGenap = $semester->name === 'Genap';
        $semesterNumber = $isGenap ? 2 : 1;

        if ($assessmentType === 'UTS') {
            $startTime = CarbonImmutable::parse($isGenap ? '2027-03-15 08:00:00' : '2026-08-15 08:00:00');
        } elseif ($assessmentType === 'UAS') {
            $startTime = CarbonImmutable::parse($isGenap ? '2027-06-15 08:00:00' : '2026-10-15 08:00:00');
        } else {
            $periodStart = CarbonImmutable::parse($isGenap ? '2026-11-10 08:00:00' : '2026-07-14 08:00:00');
            $key = implode('|', [
                $class->name,
                $subject->code,
                $semester->academicYear->name,
                $semester->name,
                $assessmentType,
                $quizNumber,
            ]);
            $offset = hexdec(substr(hash('sha256', $key), 0, 7)) % ($isGenap ? 180 : 75);
            $startTime = $periodStart->addDays($offset + ($classIndex * 3) + $subjectIndex);
        }

        $title = sprintf('%s Semester %d - %s - %s', $assessmentType, $semesterNumber, $class->name, $subject->code);

        return Quiz::updateOrCreate(
            [
                'class_subject_id' => $assignment->id,
                'title' => $title,
            ],
            [
                'teacher_id' => $assignment->teacher_id,
                'subject_id' => $subject->id,
                'class_id' => $class->id,
                'instructions' => 'Data dummy untuk demonstrasi. Pilih jawaban yang paling tepat.',
                'start_time' => $startTime,
                'end_time' => $startTime->addDay(),
                'duration_minutes' => 60,
                'weight_mc' => 100,
                'weight_essay' => 0,
                'show_result' => true,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'status' => $isGenap ? 'published' : 'closed',
            ],
        );
    }

    private function createQuestionsAndAttempts(
        Quiz $quiz,
        Collection $students,
        Subject $subject,
        int $classIndex,
        int $subjectIndex,
        ?string $assessmentKey = null,
    ): void {
        $questionTemplates = $this->questionTemplates($subject->code, $assessmentKey ?? $quiz->title);
        $questions = collect($questionTemplates)->map(function (array $template) use ($quiz) {
            $question = Question::firstOrCreate(
                [
                    'quiz_id' => $quiz->id,
                    'question_text' => $template['question'],
                ],
                [
                    'type' => 'multiple_choice',
                    'score_weight' => 25,
                ],
            );

            $options = collect($template['options'])->map(function (string $text, int $optionIndex) use ($question, $template) {
                return QuestionOption::updateOrCreate(
                    ['question_id' => $question->id, 'option_label' => chr(65 + $optionIndex)],
                    ['option_text' => $text, 'is_correct' => $optionIndex === $template['correct']],
                );
            });

            return [
                'question' => $question,
                'correct_option' => $options[$template['correct']],
                'incorrect_option' => $options->first(fn (QuestionOption $option) => ! $option->is_correct),
            ];
        });

        $quizStart = CarbonImmutable::parse($quiz->start_time);
        foreach ($students as $studentIndex => $student) {
            $startedAt = $quizStart->addMinutes($studentIndex * 5);
            $attempt = QuizAttempt::firstOrCreate(
                [
                    'quiz_id' => $quiz->id,
                    'student_id' => $student->id,
                    'attempt_number' => 1,
                ],
                [
                    'started_at' => $startedAt,
                    'submitted_at' => $startedAt->addMinutes(30),
                    'status' => 'completed',
                    'is_in_fullscreen' => true,
                    'violation_count' => 0,
                    'last_activity_at' => $startedAt->addMinutes(30),
                ],
            );

            $correctCount = 2 + (($studentIndex + $classIndex + $subjectIndex) % 3);
            $finalScore = $correctCount * 25;

            $attempt->update([
                'status' => 'completed',
                'mc_score' => $finalScore,
                'essay_score' => 0,
                'final_score' => $finalScore,
            ]);

            foreach ($questions as $questionIndex => $questionData) {
                $isCorrect = $questionIndex < $correctCount;
                StudentAnswer::updateOrCreate(
                    [
                        'quiz_attempt_id' => $attempt->id,
                        'question_id' => $questionData['question']->id,
                    ],
                    [
                        'selected_option_id' => $isCorrect
                            ? $questionData['correct_option']->id
                            : $questionData['incorrect_option']->id,
                        'is_correct' => $isCorrect,
                        'score_earned' => $isCorrect ? 25 : 0,
                    ],
                );
            }
        }
    }

    private function questionTemplates(string $subjectCode, string $assessmentKey): array
    {
        $legacyTemplates = [
            'PWPB' => [
                'Manakah elemen HTML yang tepat untuk menandai area navigasi?',
                ['<nav>', '<span>', '<b>', '<i>'],
                0,
            ],
            'PBO' => [
                'Konsep OOP yang membungkus data dan method dalam satu unit disebut...',
                ['Enkapsulasi', 'Kompilasi', 'Iterasi', 'Deklarasi'],
                0,
            ],
            'BD' => [
                'Perintah SQL untuk mengambil data dari tabel adalah...',
                ['SELECT', 'INSERT', 'UPDATE', 'DELETE'],
                0,
            ],
            'MAT' => [
                'Hasil dari 12 dikalikan 8 adalah...',
                ['96', '86', '108', '92'],
                0,
            ],
        ];

        if (isset($legacyTemplates[$subjectCode])) {
            [$question, $options, $correct] = $legacyTemplates[$subjectCode];

            return array_map(
                fn (int $number) => [
                    'question' => $question.' (soal '.($number + 1).')',
                    'options' => $options,
                    'correct' => $correct,
                ],
                range(0, 3),
            );
        }

        $questionBank = [
            'DPLG' => [
                ['question' => 'PPLG merupakan singkatan dari ...', 'options' => ['Pengembangan Perangkat Lunak dan Gim', 'Pengelolaan Program dan Grafika', 'Pemrograman Lanjut dan Gim', 'Pengembangan Platform dan Game'], 'correct' => 0],
                ['question' => 'Tahap awal untuk memahami kebutuhan pengguna dalam proyek perangkat lunak adalah ...', 'options' => ['Analisis kebutuhan', 'Kompilasi', 'Instalasi', 'Pemeliharaan perangkat'], 'correct' => 0],
                ['question' => 'Contoh produk yang termasuk perangkat lunak adalah ...', 'options' => ['Aplikasi pengolah kata', 'Kabel jaringan', 'Papan ketik', 'Prosesor'], 'correct' => 0],
                ['question' => 'Kegiatan menguji fitur sebelum aplikasi digunakan bertujuan untuk ...', 'options' => ['Menemukan kesalahan', 'Menghapus kebutuhan pengguna', 'Mengganti perangkat keras', 'Memperbesar ukuran berkas'], 'correct' => 0],
                ['question' => 'Dokumentasi proyek berguna untuk ...', 'options' => ['Mencatat kebutuhan dan proses pengembangan', 'Menggantikan seluruh pengujian', 'Menghapus kode sumber', 'Memutus koneksi jaringan'], 'correct' => 0],
                ['question' => 'Sikap yang tepat saat bekerja dalam tim pengembangan aplikasi adalah ...', 'options' => ['Berkomunikasi dan membagi tugas', 'Menyimpan semua informasi sendiri', 'Mengabaikan masukan pengguna', 'Mengubah hasil kerja tanpa koordinasi'], 'correct' => 0],
            ],
            'PD' => [
                ['question' => 'Tempat menyimpan nilai yang dapat berubah selama program berjalan disebut ...', 'options' => ['Variabel', 'Komentar', 'Operator', 'Keluaran'], 'correct' => 0],
                ['question' => 'Struktur yang menjalankan perintah berdasarkan kondisi disebut ...', 'options' => ['Percabangan', 'Deklarasi', 'Komentar', 'Kompresi'], 'correct' => 0],
                ['question' => 'Perulangan digunakan untuk ...', 'options' => ['Menjalankan perintah berulang kali', 'Menghapus semua variabel', 'Menghentikan sistem operasi', 'Mengubah monitor'], 'correct' => 0],
                ['question' => 'Urutan langkah logis untuk menyelesaikan masalah disebut ...', 'options' => ['Algoritma', 'Antarmuka', 'Protokol', 'Database'], 'correct' => 0],
                ['question' => 'Operator untuk membandingkan dua nilai apakah sama pada banyak bahasa pemrograman adalah ...', 'options' => ['==', '=', '+', '%'], 'correct' => 0],
                ['question' => 'Nilai yang dihasilkan oleh sebuah fungsi dan dikirim kembali ke pemanggil disebut ...', 'options' => ['Nilai balik', 'Komentar', 'Parameter jaringan', 'Indeks tabel'], 'correct' => 0],
            ],
            'JARKOM' => [
                ['question' => 'Perangkat yang meneruskan paket data antarjaringan adalah ...', 'options' => ['Router', 'Keyboard', 'Printer', 'Scanner'], 'correct' => 0],
                ['question' => 'Jaringan lokal dalam area terbatas biasanya disebut ...', 'options' => ['LAN', 'WAN', 'MAN', 'PAN'], 'correct' => 0],
                ['question' => 'Alamat yang digunakan untuk mengenali perangkat pada jaringan IP disebut ...', 'options' => ['IP address', 'Nama berkas', 'Tag HTML', 'Nomor seri monitor'], 'correct' => 0],
                ['question' => 'Fungsi utama switch pada jaringan lokal adalah ...', 'options' => ['Menghubungkan perangkat dalam LAN', 'Mencetak dokumen', 'Menyimpan kata sandi browser', 'Mengubah tegangan listrik'], 'correct' => 0],
                ['question' => 'Layanan yang menerjemahkan nama domain menjadi alamat IP adalah ...', 'options' => ['DNS', 'FTP', 'RAM', 'USB'], 'correct' => 0],
                ['question' => 'Kabel yang umum digunakan untuk menghubungkan komputer ke switch Ethernet adalah ...', 'options' => ['UTP', 'HDMI', 'VGA', 'SATA'], 'correct' => 0],
            ],
            'RPL' => [
                ['question' => 'Kumpulan kegiatan sistematis untuk membangun dan memelihara perangkat lunak disebut ...', 'options' => ['Rekayasa perangkat lunak', 'Pengolahan angka', 'Perakitan jaringan', 'Desain perangkat keras'], 'correct' => 0],
                ['question' => 'Diagram UML yang menggambarkan interaksi aktor dengan fungsi sistem adalah ...', 'options' => ['Use case diagram', 'Class diagram', 'Deployment diagram', 'Component diagram'], 'correct' => 0],
                ['question' => 'Pengujian yang memeriksa fungsi aplikasi berdasarkan masukan dan keluaran disebut ...', 'options' => ['Black-box testing', 'Refactoring', 'Kompilasi silang', 'Backup'], 'correct' => 0],
                ['question' => 'Sistem kendali versi membantu tim untuk ...', 'options' => ['Melacak perubahan kode', 'Menghapus semua riwayat kode', 'Mematikan server', 'Mengganti alamat IP'], 'correct' => 0],
                ['question' => 'Kebutuhan yang menjelaskan layanan atau fungsi yang harus disediakan sistem disebut ...', 'options' => ['Kebutuhan fungsional', 'Kebutuhan listrik', 'Kebutuhan dekorasi', 'Kebutuhan jaringan fisik'], 'correct' => 0],
                ['question' => 'Perbaikan struktur kode tanpa mengubah perilaku eksternalnya disebut ...', 'options' => ['Refactoring', 'Debugging jaringan', 'Rendering', 'Instalasi'], 'correct' => 0],
            ],
        ];

        if (! isset($questionBank[$subjectCode])) {
            throw new RuntimeException("Belum ada bank soal dummy untuk mata pelajaran {$subjectCode}.");
        }

        return collect($questionBank[$subjectCode])
            ->sortBy(fn (array $template, int $index) => hash('sha256', $assessmentKey.'|'.$index))
            ->take(4)
            ->values()
            ->all();
    }
}
