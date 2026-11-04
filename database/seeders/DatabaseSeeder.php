<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Models\StudentClass;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pengguna
        $admin = User::create([
            'name'      => 'Administrator SMKS GEMA BANGSA',
            'username'  => 'admin',
            'email'     => 'admin@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $guru1 = User::create([
            'name'      => 'Budi Santoso, S.Kom',
            'username'  => 'guru1',
            'email'     => 'budi.santoso@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guru2 = User::create([
            'name'      => 'Siti Rahma, M.Pd',
            'username'  => 'guru2',
            'email'     => 'siti.rahma@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswa1 = User::create([
            'name'      => 'Ahmad Fauzi',
            'username'  => 'siswa1', // NIS 2026001
            'email'     => 'ahmad.fauzi@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswa2 = User::create([
            'name'      => 'Bunga Citra Lestari',
            'username'  => 'siswa2', // NIS 2026002
            'email'     => 'bunga.citra@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswa3 = User::create([
            'name'      => 'Dimas Pratama',
            'username'  => 'siswa3', // NIS 2026003
            'email'     => 'dimas.pratama@gemabangsa.sch.id',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        // 2. Data Kelas
        $kelasXRpl1 = SchoolClass::create([
            'name'          => 'X RPL 1',
            'academic_year' => '2026/2027',
        ]);

        $kelasXRpl2 = SchoolClass::create([
            'name'          => 'X RPL 2',
            'academic_year' => '2026/2027',
        ]);

        $kelasXiTkj1 = SchoolClass::create([
            'name'          => 'XI TKJ 1',
            'academic_year' => '2026/2027',
        ]);

        // 3. Hubungkan Siswa dengan Kelas
        StudentClass::create(['student_id' => $siswa1->id, 'class_id' => $kelasXRpl1->id]);
        StudentClass::create(['student_id' => $siswa2->id, 'class_id' => $kelasXRpl1->id]);
        StudentClass::create(['student_id' => $siswa3->id, 'class_id' => $kelasXiTkj1->id]);

        // 4. Data Mata Pelajaran
        $pwpb = Subject::create([
            'code' => 'PWPB',
            'name' => 'Pemrograman Web dan Perangkat Bergerak',
        ]);

        $pbo = Subject::create([
            'code' => 'PBO',
            'name' => 'Pemrograman Berorientasi Objek',
        ]);

        $mat = Subject::create([
            'code' => 'MAT',
            'name' => 'Matematika Terapan',
        ]);

        // 5. Data Kuis Contoh (PWPB - Kelas X RPL 1)
        $now = Carbon::now();
        $quiz1 = Quiz::create([
            'teacher_id'       => $guru1->id,
            'subject_id'       => $pwpb->id,
            'class_id'         => $kelasXRpl1->id,
            'title'            => 'Evaluasi Tengah Semester: Pemrograman Web & PHP',
            'instructions'     => 'Bacalah setiap butir soal dengan teliti. Soal terdiri dari Pilihan Ganda (PG) dan Esai. Urutan soal diacak otomatis. Kerjakan sendiri dengan jujur.',
            'start_time'       => $now->copy()->subHours(2),
            'end_time'         => $now->copy()->addDays(7),
            'duration_minutes' => 60,
            'weight_mc'        => 40, // Sesuai contoh di PRD
            'weight_essay'     => 60, // Sesuai contoh di PRD
            'status'           => 'published',
        ]);

        // Soal PG 1
        $q1 = Question::create([
            'quiz_id'       => $quiz1->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Tag HTML manakah yang digunakan untuk membuat judul utama paling besar pada halaman web?',
            'score_weight'  => 10.00,
        ]);
        QuestionOption::create(['question_id' => $q1->id, 'option_label' => 'A', 'option_text' => '<h6>', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q1->id, 'option_label' => 'B', 'option_text' => '<h1>', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q1->id, 'option_label' => 'C', 'option_text' => '<head>', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q1->id, 'option_label' => 'D', 'option_text' => '<title>', 'is_correct' => false]);

        // Soal PG 2
        $q2 = Question::create([
            'quiz_id'       => $quiz1->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Simbol yang digunakan untuk mendefinisikan sebuah variabel dalam bahasa pemrograman PHP adalah...',
            'score_weight'  => 10.00,
        ]);
        QuestionOption::create(['question_id' => $q2->id, 'option_label' => 'A', 'option_text' => '#', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q2->id, 'option_label' => 'B', 'option_text' => '@', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q2->id, 'option_label' => 'C', 'option_text' => '$', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q2->id, 'option_label' => 'D', 'option_text' => '&', 'is_correct' => false]);

        // Soal PG 3
        $q3 = Question::create([
            'quiz_id'       => $quiz1->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Fungsi dalam PHP yang digunakan untuk menampilkan teks atau nilai variabel ke browser adalah...',
            'score_weight'  => 10.00,
        ]);
        QuestionOption::create(['question_id' => $q3->id, 'option_label' => 'A', 'option_text' => 'echo atau print', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q3->id, 'option_label' => 'B', 'option_text' => 'console.log()', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q3->id, 'option_label' => 'C', 'option_text' => 'System.out.println()', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q3->id, 'option_label' => 'D', 'option_text' => 'document.write()', 'is_correct' => false]);

        // Soal PG 4
        $q4 = Question::create([
            'quiz_id'       => $quiz1->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Metode HTTP manakah yang paling aman untuk mengirimkan data sensitif seperti password dari form ke server?',
            'score_weight'  => 10.00,
        ]);
        QuestionOption::create(['question_id' => $q4->id, 'option_label' => 'A', 'option_text' => 'GET', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q4->id, 'option_label' => 'B', 'option_text' => 'POST', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q4->id, 'option_label' => 'C', 'option_text' => 'CONNECT', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q4->id, 'option_label' => 'D', 'option_text' => 'TRACE', 'is_correct' => false]);

        // Soal Esai 1
        Question::create([
            'quiz_id'            => $quiz1->id,
            'type'               => 'essay',
            'question_text'      => 'Jelaskan perbedaan mendasar antara metode HTTP GET dan POST saat mengirim data formulir pada aplikasi web!',
            'score_weight'       => 30.00,
            'grading_guidelines' => 'Kriteria: Menyebutkan bahwa GET mengirim parameter di URL (kurang aman, batas ukuran) sedangkan POST di body HTTP (lebih aman, kapasitas lebih besar). Poin penuh 30 jika kedua perbedaan dijelaskan.',
        ]);

        // Soal Esai 2
        Question::create([
            'quiz_id'            => $quiz1->id,
            'type'               => 'essay',
            'question_text'      => 'Tuliskan contoh struktur kontrol perulangan (looping `for` atau `foreach`) dalam PHP untuk mencetak angka 1 sampai 5 beserta sintaks dasarnya!',
            'score_weight'       => 30.00,
            'grading_guidelines' => 'Kriteria: Sintaks PHP benar, inisialisasi, kondisi, dan increment tepat. Poin penuh 30 jika kode valid dan dapat dieksekusi.',
        ]);

        // 6. Data Kuis Contoh 2: Hanya PG (Bobot PG = 100)
        $quiz2 = Quiz::create([
            'teacher_id'       => $guru1->id,
            'subject_id'       => $pbo->id,
            'class_id'         => $kelasXRpl1->id,
            'title'            => 'Kuis Cepat: Konsep Dasar OOP',
            'instructions'     => 'Kuis pilihan ganda singkat. Nilai akan otomatis langsung keluar setelah selesai.',
            'start_time'       => $now->copy()->subHour(),
            'end_time'         => $now->copy()->addDays(5),
            'duration_minutes' => 30,
            'weight_mc'        => 100,
            'weight_essay'     => 0,
            'status'           => 'published',
        ]);

        $q2_1 = Question::create([
            'quiz_id'       => $quiz2->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Prinsip OOP yang membungkus data dan metode ke dalam satu unit class disebut...',
            'score_weight'  => 50.00,
        ]);
        QuestionOption::create(['question_id' => $q2_1->id, 'option_label' => 'A', 'option_text' => 'Encapsulation (Enkapsulasi)', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q2_1->id, 'option_label' => 'B', 'option_text' => 'Inheritance (Pewarisan)', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q2_1->id, 'option_label' => 'C', 'option_text' => 'Polymorphism', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q2_1->id, 'option_label' => 'D', 'option_text' => 'Abstraction', 'is_correct' => false]);

        $q2_2 = Question::create([
            'quiz_id'       => $quiz2->id,
            'type'          => 'multiple_choice',
            'question_text' => 'Kata kunci (keyword) yang digunakan untuk mewarisi sifat dari class induk di PHP adalah...',
            'score_weight'  => 50.00,
        ]);
        QuestionOption::create(['question_id' => $q2_2->id, 'option_label' => 'A', 'option_text' => 'implements', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q2_2->id, 'option_label' => 'B', 'option_text' => 'extends', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q2_2->id, 'option_label' => 'C', 'option_text' => 'inherits', 'is_correct' => false]);
        QuestionOption::create(['question_id' => $q2_2->id, 'option_label' => 'D', 'option_text' => 'instanceof', 'is_correct' => false]);
    }
}
