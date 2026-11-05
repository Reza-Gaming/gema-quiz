<?php

use App\Http\Controllers\Admin\ClassController as AdminClassController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\GradingController as GuruGradingController;
use App\Http\Controllers\Guru\QuestionController as GuruQuestionController;
use App\Http\Controllers\Guru\QuizController as GuruQuizController;
use App\Http\Controllers\Guru\QuizReportController as GuruQuizReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\QuizController as SiswaQuizController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Platform Kuis Online SMKS GEMA BANGSA
|--------------------------------------------------------------------------
*/

// Beranda: Redirect ke dashboard sesuai role jika sudah login
Route::get('/', [HomeController::class, 'index'])->name('home');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// =========================================================================
// ROUTE ADMINISTRATOR (FR-01, FR-02)
// =========================================================================
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // CRUD Pengguna (Admin, Guru, Siswa)
        Route::resource('users', AdminUserController::class);

        // CRUD Kelas & Penempatan Siswa
        Route::resource('classes', AdminClassController::class);
        Route::get('/classes/{class}/students', [AdminClassController::class, 'students'])->name('classes.students');
        Route::post('/classes/{class}/students', [AdminClassController::class, 'assignStudent'])->name('classes.students.assign');
        Route::delete('/classes/{class}/students/{student}', [AdminClassController::class, 'removeStudent'])->name('classes.students.remove');

        // CRUD Mata Pelajaran
        Route::resource('subjects', AdminSubjectController::class);
    });

// =========================================================================
// ROUTE GURU (FR-03, FR-04, FR-05, FR-10, FR-12)
// =========================================================================
Route::middleware(['auth', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');

        // CRUD Paket Kuis
        Route::resource('quizzes', GuruQuizController::class);
        Route::post('/quizzes/{quiz}/publish', [GuruQuizController::class, 'publish'])->name('quizzes.publish');
        Route::post('/quizzes/{quiz}/close', [GuruQuizController::class, 'close'])->name('quizzes.close');

        // Kelola Butir Soal PG & Esai
        Route::get('/quizzes/{quiz}/questions/create', [GuruQuestionController::class, 'create'])->name('quizzes.questions.create');
        Route::post('/quizzes/{quiz}/questions', [GuruQuestionController::class, 'store'])->name('quizzes.questions.store');
        Route::get('/questions/{question}/edit', [GuruQuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/questions/{question}', [GuruQuestionController::class, 'update'])->name('questions.update');
        Route::delete('/questions/{question}', [GuruQuestionController::class, 'destroy'])->name('questions.destroy');

        // Pemeriksaan Lembar Jawaban & Penilaian Esai
        Route::get('/quizzes/{quiz}/attempts', [GuruGradingController::class, 'index'])->name('quizzes.attempts.index');
        Route::get('/quizzes/{quiz}/live', [GuruGradingController::class, 'liveMonitoring'])->name('quizzes.live');
        Route::get('/quizzes/{quiz}/live-data', [GuruGradingController::class, 'liveData'])->name('quizzes.live.data');
        Route::get('/attempts/{attempt}/grade', [GuruGradingController::class, 'showGradeForm'])->name('attempts.grade');
        Route::post('/attempts/{attempt}/grade', [GuruGradingController::class, 'saveGrades'])->name('attempts.grade.save');

        // Rekapitulasi Nilai Kuis
        Route::get('/quizzes/{quiz}/recap', [GuruQuizReportController::class, 'recap'])->name('quizzes.recap');
    });

// =========================================================================
// ROUTE SISWA (FR-06, FR-07, FR-08, FR-09, FR-11)
// =========================================================================
Route::middleware(['auth', 'role:siswa'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');

        // Detail Instruksi Kuis & Mulai Attempt (Fisher-Yates)
        Route::get('/quizzes/{quiz}', [SiswaQuizController::class, 'show'])->name('quizzes.show');
        Route::post('/quizzes/{quiz}/start', [SiswaQuizController::class, 'start'])->name('quizzes.start');

        // Ruang Pengerjaan Ujian, Auto-save & Submit
        Route::get('/attempts/{attempt}', [SiswaQuizController::class, 'take'])->name('attempts.take');
        Route::post('/attempts/{attempt}/save-answer', [SiswaQuizController::class, 'saveAnswer'])->name('attempts.save-answer');
        Route::post('/attempts/{attempt}/log-violation', [SiswaQuizController::class, 'logViolation'])->name('attempts.log-violation');
        Route::post('/attempts/{attempt}/heartbeat', [SiswaQuizController::class, 'heartbeat'])->name('attempts.heartbeat');
        Route::post('/attempts/{attempt}/submit', [SiswaQuizController::class, 'submit'])->name('attempts.submit');
        Route::get('/attempts/{attempt}/result', [SiswaQuizController::class, 'result'])->name('attempts.result');
    });
