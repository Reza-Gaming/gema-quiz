<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\BackupController as AdminBackupController;
use App\Http\Controllers\Admin\ClassController as AdminClassController;
use App\Http\Controllers\Admin\ClassPromotionController as AdminClassPromotionController;
use App\Http\Controllers\Admin\AcademicYearController as AdminAcademicYearController;
use App\Http\Controllers\Admin\ClassEnrollmentController as AdminClassEnrollmentController;
use App\Http\Controllers\Admin\ClassSubjectController as AdminClassSubjectController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LoginBannerController as AdminLoginBannerController;
use App\Http\Controllers\Admin\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Admin\SemesterController as AdminSemesterController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\GradingController as GuruGradingController;
use App\Http\Controllers\Guru\QuestionBankController as GuruQuestionBankController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Guru\QuestionController as GuruQuestionController;
use App\Http\Controllers\Guru\QuizController as GuruQuizController;
use App\Http\Controllers\Guru\QuizReportController as GuruQuizReportController;
use App\Http\Controllers\Guru\RemedialCodeController as GuruRemedialCodeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\QuizController as SiswaQuizController;
use App\Http\Controllers\Siswa\QuizListController as SiswaQuizListController;
use App\Http\Controllers\Siswa\RemedialController as SiswaRemedialController;
use App\Http\Controllers\Siswa\StatisticsController as SiswaStatisticsController;
use App\Http\Controllers\TwoFactorController;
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
    Route::get('/two-factor-challenge', [AuthController::class, 'showTwoFactorChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [AuthController::class, 'verifyTwoFactorChallenge'])->name('two-factor.verify');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account', [ProfileController::class, 'edit'])->name('account.edit');
    Route::put('/account', [ProfileController::class, 'update'])->name('account.update');
    Route::put('/account/password', [ProfileController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/account/avatar', [ProfileController::class, 'avatar'])->name('account.avatar');

    // Autentikasi dua faktor (admin & guru)
    Route::post('/account/two-factor', [TwoFactorController::class, 'enable'])->name('account.two-factor.enable');
    Route::post('/account/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('account.two-factor.confirm');
    Route::post('/account/two-factor/disable', [TwoFactorController::class, 'disable'])->name('account.two-factor.disable');
    Route::post('/account/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->name('account.two-factor.recovery-codes');

    // Pusat notifikasi in-app
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});

// =========================================================================
// ROUTE ADMINISTRATOR (FR-01, FR-02)
// =========================================================================
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('academic-years', AdminAcademicYearController::class)->except(['show']);
        Route::resource('semesters', AdminSemesterController::class)->except(['show']);
        Route::post('/semesters/{semester}/activate', [AdminSemesterController::class, 'activate'])->name('semesters.activate');
        Route::get('/enrollments', [AdminClassEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::post('/enrollments', [AdminClassEnrollmentController::class, 'store'])->name('enrollments.store');
        Route::delete('/enrollments/{classEnrollment}', [AdminClassEnrollmentController::class, 'destroy'])->name('enrollments.destroy');
        Route::get('/promotions', [AdminClassPromotionController::class, 'index'])->name('promotions.index');
        Route::post('/promotions', [AdminClassPromotionController::class, 'store'])->name('promotions.store');
        Route::get('/class-subjects', [AdminClassSubjectController::class, 'index'])->name('class-subjects.index');
        Route::post('/class-subjects', [AdminClassSubjectController::class, 'store'])->name('class-subjects.store');
        Route::delete('/class-subjects/{classSubject}', [AdminClassSubjectController::class, 'destroy'])->name('class-subjects.destroy');

        // CRUD Pengguna (Admin, Guru, Siswa)
        Route::get('/users/import', [AdminUserController::class, 'importForm'])->name('users.import.form');
        Route::post('/users/import', [AdminUserController::class, 'import'])->name('users.import');
        Route::resource('users', AdminUserController::class)->except(['show']);

        // CRUD Kelas & Penempatan Siswa
        Route::resource('classes', AdminClassController::class)->except(['show']);
        Route::get('/classes/{class}/students', [AdminClassController::class, 'students'])->name('classes.students');

        // CRUD Mata Pelajaran
        Route::resource('subjects', AdminSubjectController::class)->except(['show']);

        // CRUD Banner Login Slider
        Route::resource('banners', AdminLoginBannerController::class)->except(['show']);

        Route::get('/settings/contact', [AdminSiteSettingController::class, 'edit'])->name('settings.contact.edit');
        Route::put('/settings/contact', [AdminSiteSettingController::class, 'update'])->name('settings.contact.update');

        // Audit trail & backup database
        Route::get('/activity', [AdminActivityController::class, 'index'])->name('activity.index');
        Route::get('/backups', [AdminBackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [AdminBackupController::class, 'create'])->name('backups.create');
        Route::get('/backups/download', [AdminBackupController::class, 'download'])->name('backups.download');
        Route::delete('/backups', [AdminBackupController::class, 'destroy'])->name('backups.destroy');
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
        Route::post('/quizzes/{quiz}/duplicate', [GuruQuizController::class, 'duplicate'])->name('quizzes.duplicate');
        Route::patch('/quizzes/{quiz}/weights', [GuruQuizController::class, 'updateWeights'])->name('quizzes.weights');
        Route::patch('/quizzes/{quiz}/settings', [GuruQuizController::class, 'updateSettings'])->name('quizzes.settings');

        // Kode Ujian Susulan / Remedial
        Route::post('/quizzes/{quiz}/remedial-codes', [GuruRemedialCodeController::class, 'store'])->name('quizzes.remedial-codes.store');
        Route::post('/remedial-codes/{remedialCode}/deactivate', [GuruRemedialCodeController::class, 'deactivate'])->name('remedial-codes.deactivate');

        // Kelola Butir Soal PG & Esai
        Route::get('/quizzes/{quiz}/questions/create', [GuruQuestionController::class, 'create'])->name('quizzes.questions.create');
        Route::post('/quizzes/{quiz}/questions', [GuruQuestionController::class, 'store'])->name('quizzes.questions.store');
        Route::get('/quizzes/{quiz}/questions/bulk-edit', [GuruQuestionController::class, 'bulkEdit'])->name('quizzes.questions.bulk-edit');
        Route::put('/quizzes/{quiz}/questions/bulk', [GuruQuestionController::class, 'bulkUpdate'])->name('quizzes.questions.bulk-update');

        // Tambah Soal dari Bank Soal
        Route::get('/quizzes/{quiz}/questions/bank', [GuruQuestionBankController::class, 'picker'])->name('quizzes.questions.bank');
        Route::post('/quizzes/{quiz}/questions/bank', [GuruQuestionBankController::class, 'copySelected'])->name('quizzes.questions.bank.copy');

        // Import Soal dari Word (.docx)
        Route::get('/quizzes/{quiz}/questions/import', [GuruQuestionController::class, 'importForm'])->name('quizzes.questions.import');
        Route::post('/quizzes/{quiz}/questions/import', [GuruQuestionController::class, 'importPreview'])->name('quizzes.questions.import.preview');
        Route::get('/quizzes/{quiz}/questions/import/preview', [GuruQuestionController::class, 'importPreviewShow'])->name('quizzes.questions.import.preview.show');
        Route::put('/quizzes/{quiz}/questions/import/preview', [GuruQuestionController::class, 'importPreviewBulkUpdate'])->name('quizzes.questions.import.preview.bulk');
        Route::put('/quizzes/{quiz}/questions/import/preview/{index}', [GuruQuestionController::class, 'importPreviewUpdate'])->name('quizzes.questions.import.preview.update');
        Route::delete('/quizzes/{quiz}/questions/import/preview/{index}', [GuruQuestionController::class, 'importPreviewDestroy'])->name('quizzes.questions.import.preview.destroy');
        Route::post('/quizzes/{quiz}/questions/import/confirm', [GuruQuestionController::class, 'importConfirm'])->name('quizzes.questions.import.confirm');
        Route::get('/quizzes/{quiz}/questions/import/template', [GuruQuestionController::class, 'downloadTemplate'])->name('quizzes.questions.import.template');

        Route::get('/questions/{question}/edit', [GuruQuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/questions/{question}', [GuruQuestionController::class, 'update'])->name('questions.update');
        Route::delete('/questions/{question}', [GuruQuestionController::class, 'destroy'])->name('questions.destroy');

        // Pemeriksaan Lembar Jawaban & Penilaian Esai
        Route::get('/quizzes/{quiz}/attempts', [GuruGradingController::class, 'index'])->name('quizzes.attempts.index');
        Route::get('/quizzes/{quiz}/live', [GuruGradingController::class, 'liveMonitoring'])->name('quizzes.live');
        Route::get('/quizzes/{quiz}/live-data', [GuruGradingController::class, 'liveData'])->name('quizzes.live.data');
        Route::get('/attempts/{attempt}/grade', [GuruGradingController::class, 'showGradeForm'])->name('attempts.grade');
        Route::post('/attempts/{attempt}/grade', [GuruGradingController::class, 'saveGrades'])->name('attempts.grade.save');
        Route::get('/attempts/{attempt}/scores/edit', [GuruGradingController::class, 'editScores'])->name('attempts.scores.edit');
        Route::put('/attempts/{attempt}/scores', [GuruGradingController::class, 'updateScores'])->name('attempts.scores.update');
        Route::post('/attempts/{attempt}/reset', [GuruGradingController::class, 'resetAttempt'])->name('attempts.reset');
        Route::post('/attempts/{attempt}/force-submit', [GuruGradingController::class, 'forceSubmit'])->name('attempts.force-submit');

        // Rekapitulasi Nilai & Statistik Kuis
        Route::get('/statistics', [GuruQuizReportController::class, 'index'])->name('statistics.index');
        Route::get('/quizzes/{quiz}/recap/print', [GuruQuizReportController::class, 'print'])->name('quizzes.recap.print');
        Route::get('/quizzes/{quiz}/recap/export', [GuruQuizReportController::class, 'export'])->name('quizzes.recap.export');
        Route::get('/quizzes/{quiz}/recap/analysis', [GuruQuizReportController::class, 'itemAnalysis'])->name('quizzes.recap.analysis');
        Route::get('/quizzes/{quiz}/recap', [GuruQuizReportController::class, 'recap'])->name('quizzes.recap');

        // Bank Soal lintas paket kuis
        Route::get('/bank', [GuruQuestionBankController::class, 'index'])->name('bank.index');
        Route::post('/bank/questions/{question}/copy', [GuruQuestionBankController::class, 'copy'])->name('bank.questions.copy');
    });

// =========================================================================
// ROUTE SISWA (FR-06, FR-07, FR-08, FR-09, FR-11)
// =========================================================================
Route::middleware(['auth', 'role:siswa'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');

        // Halaman mandiri menu siswa
        Route::get('/kuis', [SiswaQuizListController::class, 'myQuizzes'])->name('quizzes.index');
        Route::get('/hasil', [SiswaQuizListController::class, 'results'])->name('results.index');
        Route::get('/statistik', [SiswaStatisticsController::class, 'index'])->name('statistics.index');
        Route::get('/jadwal', [SiswaQuizListController::class, 'schedule'])->name('schedule.index');

        // Ujian Susulan / Remedial dengan Kode 6 Digit
        Route::get('/ujian-susulan', [SiswaRemedialController::class, 'index'])->name('remedial.index');
        Route::post('/ujian-susulan', [SiswaRemedialController::class, 'redeem'])->name('remedial.redeem');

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
