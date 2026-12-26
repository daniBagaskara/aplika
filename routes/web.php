<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DocumentVerificationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\School\AcademicCalendarController;
use App\Http\Controllers\School\AcademicClassController;
use App\Http\Controllers\School\AcademicTermController;
use App\Http\Controllers\School\AssetController;
use App\Http\Controllers\School\AttendanceController;
use App\Http\Controllers\School\BillingController;
use App\Http\Controllers\School\ClassCategoryController;
use App\Http\Controllers\School\DashboardController as SchoolDashboardController;
use App\Http\Controllers\School\ExamController;
use App\Http\Controllers\School\FinanceController;
use App\Http\Controllers\School\GradeController;
use App\Http\Controllers\School\LeaveRequestController;
use App\Http\Controllers\School\LetterController;
use App\Http\Controllers\School\LetterTemplateController;
use App\Http\Controllers\School\OpportunityController as SchoolOpportunityController;
use App\Http\Controllers\School\PpdbApplicantController;
use App\Http\Controllers\School\PpdbWaveController;
use App\Http\Controllers\School\PublicPpdbController;
use App\Http\Controllers\School\QuickSetupController;
use App\Http\Controllers\School\ReportCardController;
use App\Http\Controllers\School\ReportTemplateController;
use App\Http\Controllers\School\ScheduleController;
use App\Http\Controllers\School\SchoolUnitController;
use App\Http\Controllers\School\SchoolUserController;
use App\Http\Controllers\School\SettingController;
use App\Http\Controllers\School\StudentAccountController;
use App\Http\Controllers\School\StudentController;
use App\Http\Controllers\School\SubjectController;
use App\Http\Controllers\School\SubscriptionStatusController;
use App\Http\Controllers\School\TeacherController;
use App\Http\Controllers\Student\StudentPortalController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\InvoiceController as SuperAdminInvoiceController;
use App\Http\Controllers\SuperAdmin\OpportunityController as SuperAdminOpportunityController;
use App\Http\Controllers\SuperAdmin\PlanController as SuperAdminPlanController;
use App\Http\Controllers\SuperAdmin\SchoolController as SuperAdminSchoolController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('sitemap');

Route::get('/media/school-logo/{school}', [SettingController::class, 'logo'])->name('school.logo');
Route::get('/media/school/{school}/{type}', [SettingController::class, 'media'])
    ->whereIn('type', ['logo_secondary', 'signature', 'stamp'])
    ->name('school.media');
Route::get('/verifikasi-surat/{code}', [LetterController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->name('letters.verify');
Route::get('/verifikasi-dokumen/{type}/{id}/{token}', [DocumentVerificationController::class, 'verify'])
    ->whereIn('type', ['invoice-langganan', 'invoice-spp', 'kwitansi-spp', 'rapor'])
    ->whereNumber('id')
    ->whereAlphaNumeric('token')
    ->middleware('throttle:30,1')
    ->name('documents.verify');
Route::get('/media/opportunities/{opportunity}', [SchoolOpportunityController::class, 'poster'])
    ->middleware('auth')
    ->name('opportunity.poster');

/*
|--------------------------------------------------------------------------
| Halaman Publik PPDB Mandiri Sekolah
|--------------------------------------------------------------------------
*/
Route::prefix('ppdb')->name('ppdb.public.')->group(function (): void {
    Route::get('{token}', [PublicPpdbController::class, 'showForm'])->middleware('throttle:60,1')->name('form');
    Route::post('{token}', [PublicPpdbController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::get('{token}/cek-status', [PublicPpdbController::class, 'statusForm'])->middleware('throttle:60,1')->name('status');
    Route::post('{token}/cek-status', [PublicPpdbController::class, 'checkStatus'])->middleware('throttle:8,1')->name('status.check');
    Route::post('{token}/cek-status/keluar', [PublicPpdbController::class, 'logoutStatus'])->middleware('throttle:30,1')->name('status.logout');
    Route::post('{token}/cek-status/berkas', [PublicPpdbController::class, 'uploadDocument'])->middleware('throttle:15,1')->name('documents.upload');
    Route::get('{token}/cek-status/berkas/{document}', [PublicPpdbController::class, 'viewDocument'])->middleware('throttle:30,1')->name('documents.view');
    Route::get('{token}/bukti/{registrationCode}', [PublicPpdbController::class, 'receipt'])->middleware('throttle:30,1')->name('receipt');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    // Lupa & Reset Kata Sandi via Email
    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:8,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Wajib ganti kata sandi default/sementara (login pertama atau pasca reset)
Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::get('/wajib-ganti-password', [ProfileController::class, 'forceChangeForm'])->name('password.force.form');
    Route::put('/wajib-ganti-password', [ProfileController::class, 'forceChangeUpdate'])->name('password.force.update');
});

// Profil & ganti kata sandi sendiri (semua akun staf, kepala sekolah, bendahara, guru, super admin)
Route::middleware(['auth', 'active.user', 'password.changed', 'role:super_admin,school_admin,treasurer,teacher,principal'])->group(function (): void {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

/*
|--------------------------------------------------------------------------
| Panel Super Admin Aplika (Level Penyedia)
|--------------------------------------------------------------------------
*/
Route::prefix('super-admin')
    ->name('super-admin.')
    ->middleware(['auth', 'active.user', 'password.changed', 'role:super_admin'])
    ->group(function (): void {
        Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('schools', SuperAdminSchoolController::class)->except(['destroy']);
        Route::post('schools/{school}/users/{user}/reset-password', [SuperAdminSchoolController::class, 'resetUserPassword'])->name('schools.users.reset-password');
        Route::resource('plans', SuperAdminPlanController::class)->only(['index', 'edit', 'update']);
        Route::resource('opportunities', SuperAdminOpportunityController::class)->except(['show']);

        Route::get('invoices', [SuperAdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/create', [SuperAdminInvoiceController::class, 'create'])->name('invoices.create');
        Route::post('invoices', [SuperAdminInvoiceController::class, 'store'])->name('invoices.store');
        Route::get('invoices/{invoice}/pdf', [SuperAdminInvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::patch('invoices/{invoice}/mark-paid', [SuperAdminInvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
        Route::patch('invoices/{invoice}/cancel', [SuperAdminInvoiceController::class, 'cancel'])->name('invoices.cancel');
    });

/*
|--------------------------------------------------------------------------
| Halaman Informasi Masa Aktif Terkunci (Expired / Suspended)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active.user', 'role:school_admin,treasurer,teacher,principal,student'])->group(function (): void {
    Route::get('/subscription/locked', [SubscriptionStatusController::class, 'locked'])
        ->name('subscription.locked');
});

// Riwayat Invoice & Kwitansi Langganan Sekolah (tetap bisa diakses meski masa aktif berakhir)
Route::middleware(['auth', 'active.user', 'role:school_admin,principal,treasurer'])->prefix('school')->name('school.')->group(function (): void {
    Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('billing/{invoice}/pdf', [BillingController::class, 'pdf'])->name('billing.pdf');
});

/*
|--------------------------------------------------------------------------
| Portal Siswa (Khusus Paket Pro s/d 1.000 & Premium s/d 5.000 Akun Siswa)
|--------------------------------------------------------------------------
*/
Route::prefix('siswa')
    ->name('student.')
    ->middleware(['auth', 'active.user', 'password.changed', 'role:student', 'school.active', 'plan.feature:student_portal'])
    ->group(function (): void {
        Route::get('/', [StudentPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/absensi', [StudentPortalController::class, 'attendance'])->name('attendance');
        Route::get('/absensi/qr', [StudentPortalController::class, 'attendanceQr'])->middleware('throttle:30,1')->name('attendance.qr');
        Route::post('/izin', [StudentPortalController::class, 'storeLeaveRequest'])->middleware('throttle:10,1')->name('leaves.store');
        Route::get('/izin/{leaveRequest}/lampiran', [StudentPortalController::class, 'leaveAttachment'])->name('leaves.attachment');
        Route::get('/jadwal', [StudentPortalController::class, 'schedules'])->name('schedules');
        Route::get('/nilai', [StudentPortalController::class, 'grades'])->name('grades');
        Route::get('/raport/{reportCard}/pdf', [StudentPortalController::class, 'downloadReportPdf'])->name('reports.pdf');
        Route::get('/ujian', [StudentPortalController::class, 'exams'])->name('exams');
        Route::get('/kartu-ujian/{examCard}/pdf', [StudentPortalController::class, 'downloadExamCardPdf'])->name('exam-cards.pdf');
        Route::get('/info', [StudentPortalController::class, 'opportunities'])->name('opportunities');
        Route::post('/info/{opportunity}/bookmark', [StudentPortalController::class, 'toggleBookmark'])->name('opportunities.bookmark');
        Route::get('/tagihan', [StudentPortalController::class, 'bills'])->name('bills');
        Route::get('/tagihan/{studentBill}/invoice-pdf', [StudentPortalController::class, 'downloadBillInvoicePdf'])->name('bills.invoice-pdf');
        Route::get('/kwitansi/{payment}/pdf', [StudentPortalController::class, 'downloadPaymentReceiptPdf'])->name('payments.receipt-pdf');
        Route::get('/profil', [StudentPortalController::class, 'profile'])->name('profile');
        Route::get('/profil/foto', [StudentPortalController::class, 'photo'])->name('profile.photo');
        Route::put('/profil/password', [StudentPortalController::class, 'updatePassword'])->name('profile.password');
    });

/*
|--------------------------------------------------------------------------
| Area Operasional Sekolah ERP (Full Akses Semua Paket Basic/Pro/Premium)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active.user', 'password.changed', 'role:school_admin,treasurer,teacher,principal', 'school.active'])
    ->group(function (): void {
        Route::get('/dashboard', [SchoolDashboardController::class, 'index'])->name('dashboard');

        Route::prefix('school')->name('school.')->group(function (): void {
            // Setup Cepat 1-Klik (Khusus Admin Sekolah) & Pusat Panduan (Semua Staf/Guru)
            Route::middleware('role:school_admin')->group(function (): void {
                Route::get('setup', [QuickSetupController::class, 'index'])->name('setup.index');
                Route::post('setup', [QuickSetupController::class, 'apply'])->middleware('throttle:10,1')->name('setup.apply');
            });
            Route::get('help', [QuickSetupController::class, 'help'])->name('help.index');

            // Manajemen Akun Staf Sekolah (Khusus Admin Sekolah)
            Route::middleware('role:school_admin')->group(function (): void {
                Route::resource('users', SchoolUserController::class)->except(['show']);
                Route::post('users/{user}/reset-password', [SchoolUserController::class, 'resetPassword'])->name('users.reset-password');
            });

            // Akun Portal Siswa (Khusus Paket Pro & Premium)
            Route::middleware(['role:school_admin', 'plan.feature:student_portal'])->group(function (): void {
                Route::get('student-accounts', [StudentAccountController::class, 'index'])->name('student-accounts.index');
                Route::post('student-accounts/generate', [StudentAccountController::class, 'generateBulk'])->name('student-accounts.generate');
                Route::post('student-accounts/{student}/reset-password', [StudentAccountController::class, 'resetPassword'])->name('student-accounts.reset-password');
                Route::post('student-accounts/{student}/reset-device', [StudentAccountController::class, 'resetDevice'])->name('student-accounts.reset-device');
                Route::patch('student-accounts/{student}/toggle-active', [StudentAccountController::class, 'toggleActive'])->name('student-accounts.toggle-active');
            });

            // Profil & Pengaturan Kop Surat Sekolah
            Route::middleware(['role:school_admin', 'plan.feature:school_profile_basic'])->group(function (): void {
                Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
                Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
                Route::post('settings/ppdb-token/regenerate', [SettingController::class, 'regeneratePpdbToken'])->name('settings.ppdb-token.regenerate');
            });

            // Akademik: Tahun Ajaran & Semester
            Route::middleware(['role:school_admin,principal', 'plan.feature:academic_master'])->group(function (): void {
                Route::get('terms', [AcademicTermController::class, 'index'])->name('terms.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:academic_master'])->group(function (): void {
                Route::post('terms', [AcademicTermController::class, 'store'])->name('terms.store');
                Route::patch('terms/{academicTerm}/activate', [AcademicTermController::class, 'activate'])->name('terms.activate');
                Route::delete('terms/{academicTerm}', [AcademicTermController::class, 'destroy'])->name('terms.destroy');
            });

            // Akademik: Kalender Pendidikan & Hari Libur
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:academic_master'])->group(function (): void {
                Route::get('calendar', [AcademicCalendarController::class, 'index'])->name('calendar.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:academic_master'])->group(function (): void {
                Route::post('calendar', [AcademicCalendarController::class, 'store'])->name('calendar.store');
                Route::delete('calendar/{schoolHoliday}', [AcademicCalendarController::class, 'destroy'])->name('calendar.destroy');
            });

            // Akademik: Kategori Kelas / Jurusan / Program
            Route::middleware(['role:school_admin,principal', 'plan.feature:academic_master'])->group(function (): void {
                Route::get('class-categories', [ClassCategoryController::class, 'index'])->name('class-categories.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:academic_master'])->group(function (): void {
                Route::post('class-categories', [ClassCategoryController::class, 'store'])->name('class-categories.store');
                Route::put('class-categories/{classCategory}', [ClassCategoryController::class, 'update'])->name('class-categories.update');
                Route::delete('class-categories/{classCategory}', [ClassCategoryController::class, 'destroy'])->name('class-categories.destroy');
            });

            // Akademik: Mata Pelajaran
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:academic_master'])->group(function (): void {
                Route::get('subjects', [SubjectController::class, 'index'])->name('subjects.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:academic_master'])->group(function (): void {
                Route::post('subjects', [SubjectController::class, 'store'])->name('subjects.store');
                Route::put('subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
                Route::delete('subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
            });

            // Akademik: Jadwal Pelajaran
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:schedules_management'])->group(function (): void {
                Route::get('schedules', [ScheduleController::class, 'index'])->name('schedules.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:schedules_management'])->group(function (): void {
                Route::post('schedules', [ScheduleController::class, 'store'])->name('schedules.store');
                Route::delete('schedules/{classSchedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
            });

            // Akademik: Input Nilai
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:grades_report_cards'])->group(function (): void {
                Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
                Route::post('grades', [GradeController::class, 'store'])->name('grades.store');
            });

            // Akademik: Template Raport
            Route::middleware(['role:school_admin,principal', 'plan.feature:grades_report_cards'])->group(function (): void {
                Route::get('report-templates', [ReportTemplateController::class, 'index'])->name('report-templates.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:grades_report_cards'])->group(function (): void {
                Route::get('report-templates/create', [ReportTemplateController::class, 'create'])->name('report-templates.create');
                Route::post('report-templates', [ReportTemplateController::class, 'store'])->name('report-templates.store');
                Route::get('report-templates/{reportTemplate}/edit', [ReportTemplateController::class, 'edit'])->name('report-templates.edit');
                Route::put('report-templates/{reportTemplate}', [ReportTemplateController::class, 'update'])->name('report-templates.update');
                Route::delete('report-templates/{reportTemplate}', [ReportTemplateController::class, 'destroy'])->name('report-templates.destroy');
            });

            // Akademik: Raport Siswa
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:grades_report_cards'])->group(function (): void {
                Route::get('reports', [ReportCardController::class, 'index'])->name('reports.index');
                Route::get('reports/{reportCard}/pdf', [ReportCardController::class, 'pdf'])->name('reports.pdf');
                Route::patch('reports/{reportCard}', [ReportCardController::class, 'updateNote'])->name('reports.update');
            });
            Route::middleware(['role:school_admin', 'plan.feature:grades_report_cards'])->group(function (): void {
                Route::post('reports/generate', [ReportCardController::class, 'generate'])->name('reports.generate');
                Route::post('reports/publish-class', [ReportCardController::class, 'publishClass'])->name('reports.publish-class');
            });

            // Akademik: Ujian & Kartu Ujian PDF
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:exams_cards'])->group(function (): void {
                Route::get('exams', [ExamController::class, 'index'])->name('exams.index');
                Route::get('exams/{examEvent}', [ExamController::class, 'show'])->name('exams.show');
                Route::get('exams/{examEvent}/cards-bulk-pdf', [ExamController::class, 'cardsBulkPdf'])->name('exams.cards.bulk-pdf');
                Route::get('exams/{examEvent}/attendance-sheet-pdf', [ExamController::class, 'attendanceSheetPdf'])->name('exams.attendance-sheet-pdf');
                Route::get('exams/{examEvent}/desk-cards-pdf', [ExamController::class, 'deskCardsPdf'])->name('exams.desk-cards-pdf');
                Route::get('exams/{examEvent}/minutes-pdf', [ExamController::class, 'minutesPdf'])->name('exams.minutes-pdf');
                Route::get('exam-cards/{examCard}/pdf', [ExamController::class, 'cardPdf'])->name('exams.cards.pdf');
            });
            Route::middleware(['role:school_admin', 'plan.feature:exams_cards'])->group(function (): void {
                Route::post('exams', [ExamController::class, 'store'])->name('exams.store');
                Route::patch('exams/{examEvent}/settings', [ExamController::class, 'toggleSettings'])->name('exams.settings');
                Route::post('exams/{examEvent}/sessions', [ExamController::class, 'storeSession'])->name('exams.sessions.store');
                Route::delete('exams/{examEvent}/sessions/{examSession}', [ExamController::class, 'destroySession'])->name('exams.sessions.destroy');
                Route::post('exams/{examEvent}/rooms', [ExamController::class, 'storeRoom'])->name('exams.rooms.store');
                Route::delete('exams/{examEvent}/rooms/{examRoom}', [ExamController::class, 'destroyRoom'])->name('exams.rooms.destroy');
                Route::post('exams/{examEvent}/auto-distribute', [ExamController::class, 'autoDistribute'])->name('exams.auto-distribute');
                Route::post('exams/{examEvent}/proctors', [ExamController::class, 'storeProctor'])->name('exams.proctors.store');
                Route::delete('exams/{examEvent}/proctors/{assignment}', [ExamController::class, 'destroyProctor'])->name('exams.proctors.destroy');
                Route::post('exams/{examEvent}/schedules', [ExamController::class, 'storeSchedule'])->name('exams.schedules.store');
                Route::delete('exams/{examEvent}/schedules/{examSchedule}', [ExamController::class, 'destroySchedule'])->name('exams.schedules.destroy');
                Route::post('exams/{examEvent}/issue-cards', [ExamController::class, 'issueCards'])->name('exams.issue-cards');
                Route::delete('exams/{examEvent}', [ExamController::class, 'destroy'])->name('exams.destroy');
            });

            // Kesiswaan: Info Lomba & Beasiswa
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:opportunities_management'])->group(function (): void {
                Route::get('opportunities', [SchoolOpportunityController::class, 'index'])->name('opportunities.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:opportunities_management'])->group(function (): void {
                Route::get('opportunities/create', [SchoolOpportunityController::class, 'create'])->name('opportunities.create');
                Route::post('opportunities', [SchoolOpportunityController::class, 'store'])->name('opportunities.store');
                Route::get('opportunities/{opportunity}/edit', [SchoolOpportunityController::class, 'edit'])->name('opportunities.edit');
                Route::put('opportunities/{opportunity}', [SchoolOpportunityController::class, 'update'])->name('opportunities.update');
                Route::delete('opportunities/{opportunity}', [SchoolOpportunityController::class, 'destroy'])->name('opportunities.destroy');
            });

            // Rombongan Belajar (Rombel)
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('classes', [AcademicClassController::class, 'index'])->name('classes.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('classes/create', [AcademicClassController::class, 'create'])->name('classes.create');
                Route::post('classes', [AcademicClassController::class, 'store'])->name('classes.store');
                Route::get('classes/{academicClass}/edit', [AcademicClassController::class, 'edit'])->name('classes.edit');
                Route::put('classes/{academicClass}', [AcademicClassController::class, 'update'])->name('classes.update');
                Route::delete('classes/{academicClass}', [AcademicClassController::class, 'destroy'])->name('classes.destroy');
            });

            // Data Guru & Staf
            Route::middleware(['role:school_admin,principal', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
                Route::get('teachers/{teacher}/photo', [TeacherController::class, 'photo'])->name('teachers.photo');
            });
            Route::middleware(['role:school_admin', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
                Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
                Route::get('teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
                Route::put('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
                Route::post('teachers/{teacher}/reset-device', [TeacherController::class, 'resetDevice'])->name('teachers.reset-device');
                Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
            });

            // Data Induk Siswa + Impor/Ekspor + Kenaikan Kelas
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('students', [StudentController::class, 'index'])->name('students.index');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
            });
            Route::middleware(['role:school_admin', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
                Route::post('students', [StudentController::class, 'store'])->name('students.store');
                Route::get('students/import', [StudentController::class, 'importForm'])->name('students.import.form');
                Route::post('students/import', [StudentController::class, 'import'])->name('students.import');
                Route::get('students/import/template', [StudentController::class, 'downloadTemplate'])->name('students.import.template');
                Route::get('students/promotion', [StudentController::class, 'promotionForm'])->name('students.promotion.form');
                Route::post('students/promotion', [StudentController::class, 'promote'])->name('students.promotion.process');
                Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
                Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
                Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
            });
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:master_data_basic'])->group(function (): void {
                Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
                Route::get('students/{student}/photo', [StudentController::class, 'photo'])->name('students.photo');
            });

            // PPDB / Penerimaan Siswa Baru Mandiri & Multi-Gelombang
            Route::middleware(['role:school_admin,principal', 'plan.feature:ppdb_basic'])->group(function (): void {
                Route::get('ppdb', [PpdbApplicantController::class, 'index'])->name('ppdb.index');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:ppdb_multi_wave_stats'])->group(function (): void {
                Route::get('ppdb/waves', [PpdbWaveController::class, 'index'])->name('ppdb.waves.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:ppdb_multi_wave_stats'])->group(function (): void {
                Route::get('ppdb/waves/create', [PpdbWaveController::class, 'create'])->name('ppdb.waves.create');
                Route::post('ppdb/waves', [PpdbWaveController::class, 'store'])->name('ppdb.waves.store');
                Route::get('ppdb/waves/{ppdbWave}/edit', [PpdbWaveController::class, 'edit'])->name('ppdb.waves.edit');
                Route::put('ppdb/waves/{ppdbWave}', [PpdbWaveController::class, 'update'])->name('ppdb.waves.update');
                Route::delete('ppdb/waves/{ppdbWave}', [PpdbWaveController::class, 'destroy'])->name('ppdb.waves.destroy');
            });
            Route::middleware(['role:school_admin', 'plan.feature:ppdb_basic'])->group(function (): void {
                Route::get('ppdb/create', [PpdbApplicantController::class, 'create'])->name('ppdb.create');
                Route::post('ppdb', [PpdbApplicantController::class, 'store'])->name('ppdb.store');
                Route::get('ppdb/{ppdbApplicant}/edit', [PpdbApplicantController::class, 'edit'])->name('ppdb.edit');
                Route::put('ppdb/{ppdbApplicant}', [PpdbApplicantController::class, 'update'])->name('ppdb.update');
                Route::post('ppdb/{ppdbApplicant}/convert', [PpdbApplicantController::class, 'convert'])->name('ppdb.convert');
                Route::delete('ppdb/{ppdbApplicant}', [PpdbApplicantController::class, 'destroy'])->name('ppdb.destroy');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:ppdb_basic'])->group(function (): void {
                Route::get('ppdb/{ppdbApplicant}', [PpdbApplicantController::class, 'show'])->name('ppdb.show');
                Route::get('ppdb/{ppdbApplicant}/documents/{document}', [PpdbApplicantController::class, 'viewDocument'])->name('ppdb.documents.view');
            });
            Route::middleware(['role:school_admin', 'plan.feature:ppdb_basic'])->group(function (): void {
                Route::patch('ppdb/{ppdbApplicant}/documents/{document}', [PpdbApplicantController::class, 'verifyDocument'])->name('ppdb.documents.verify');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:ppdb_verification_receipt'])->group(function (): void {
                Route::get('ppdb/{ppdbApplicant}/receipt-pdf', [PpdbApplicantController::class, 'receiptPdf'])->name('ppdb.receipt-pdf');
            });

            // Surat-Menyurat & Template Mandiri
            Route::middleware(['role:school_admin', 'plan.feature:letters_custom_template'])->group(function (): void {
                Route::get('letter-templates', [LetterTemplateController::class, 'index'])->name('letter-templates.index');
                Route::get('letter-templates/create', [LetterTemplateController::class, 'create'])->name('letter-templates.create');
                Route::post('letter-templates', [LetterTemplateController::class, 'store'])->name('letter-templates.store');
                Route::get('letter-templates/{letterTemplate}/edit', [LetterTemplateController::class, 'edit'])->name('letter-templates.edit');
                Route::put('letter-templates/{letterTemplate}', [LetterTemplateController::class, 'update'])->name('letter-templates.update');
                Route::delete('letter-templates/{letterTemplate}', [LetterTemplateController::class, 'destroy'])->name('letter-templates.destroy');
            });

            Route::middleware(['role:school_admin,principal', 'plan.feature:letters_standard'])->group(function (): void {
                Route::get('letters', [LetterController::class, 'index'])->name('letters.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:letters_standard'])->group(function (): void {
                Route::get('letters/create', [LetterController::class, 'create'])->name('letters.create');
                Route::post('letters/preview', [LetterController::class, 'preview'])->name('letters.preview');
                Route::post('letters', [LetterController::class, 'store'])->name('letters.store');
                Route::delete('letters/{letter}', [LetterController::class, 'destroy'])->name('letters.destroy');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:letters_standard'])->group(function (): void {
                Route::get('letters/{letter}', [LetterController::class, 'show'])->name('letters.show');
                Route::get('letters/{letter}/pdf', [LetterController::class, 'pdf'])->name('letters.pdf');
            });

            // Absensi
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:attendance_basic'])->group(function (): void {
                Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
                Route::post('attendance/students', [AttendanceController::class, 'storeStudents'])->name('attendance.students.store');
                Route::get('attendance/scanner', [AttendanceController::class, 'scanner'])->name('attendance.scanner');
                Route::post('attendance/scanner/scan', [AttendanceController::class, 'scan'])->middleware('throttle:120,1')->name('attendance.scanner.scan');
                Route::get('attendance/my-qr', [AttendanceController::class, 'myQr'])->middleware('throttle:30,1')->name('attendance.my-qr');
                Route::get('attendance/my-photo', [AttendanceController::class, 'myPhoto'])->name('attendance.my-photo');
                Route::get('attendance/my-report', [AttendanceController::class, 'myReport'])->name('attendance.my-report');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:attendance_teacher_recap'])->group(function (): void {
                Route::get('attendance/teachers', [AttendanceController::class, 'teachers'])->name('attendance.teachers');
                Route::post('attendance/teachers', [AttendanceController::class, 'storeTeachers'])->name('attendance.teachers.store');
            });
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:attendance_teacher_recap'])->group(function (): void {
                Route::get('attendance/recap', [AttendanceController::class, 'recap'])->name('attendance.recap');
                Route::get('attendance/recap/export', [AttendanceController::class, 'exportRecap'])->middleware('throttle:20,1')->name('attendance.recap.export');
            });
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:attendance_analytics'])->group(function (): void {
                Route::get('attendance/analytics', [AttendanceController::class, 'analytics'])->name('attendance.analytics');
            });

            // Perizinan & Approval (Siswa & Guru)
            Route::middleware(['role:school_admin,principal,teacher', 'plan.feature:attendance_basic'])->group(function (): void {
                Route::get('leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
                Route::post('leaves/teachers', [LeaveRequestController::class, 'storeTeacher'])->middleware('throttle:10,1')->name('leaves.teachers.store');
                Route::post('leaves/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
                Route::post('leaves/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('leaves.reject');
                Route::get('leaves/{leaveRequest}/attachment', [LeaveRequestController::class, 'attachment'])->name('leaves.attachment');
            });

            // Keuangan & Tagihan SPP
            Route::middleware(['role:school_admin,treasurer,principal', 'plan.feature:finance_spp'])->group(function (): void {
                Route::get('finance', [FinanceController::class, 'index'])->name('finance.index');
                Route::get('finance/arrears', [FinanceController::class, 'arrears'])->name('finance.arrears');
                Route::get('finance/arrears/export', [FinanceController::class, 'exportArrears'])->name('finance.arrears.export');
                Route::get('finance/payments/{payment}/receipt-pdf', [FinanceController::class, 'receiptPdf'])->name('finance.payments.receipt-pdf');
            });
            Route::middleware(['role:school_admin,treasurer,principal', 'plan.feature:finance_scholarship_advanced'])->group(function (): void {
                Route::get('finance/report', [FinanceController::class, 'report'])->name('finance.report');
                Route::get('finance/report/export', [FinanceController::class, 'exportReport'])->name('finance.report.export');
            });
            Route::middleware(['role:school_admin,treasurer', 'plan.feature:finance_scholarship_advanced'])->group(function (): void {
                Route::patch('finance/bills/{studentBill}/discount', [FinanceController::class, 'applyDiscount'])->name('finance.bills.discount');
            });
            Route::middleware(['role:school_admin,treasurer', 'plan.feature:finance_spp'])->group(function (): void {
                Route::get('finance/fee-types', [FinanceController::class, 'feeTypesIndex'])->name('finance.fee-types.index');
                Route::get('finance/fee-types/create', [FinanceController::class, 'feeTypeCreate'])->name('finance.fee-types.create');
                Route::post('finance/fee-types', [FinanceController::class, 'feeTypeStore'])->name('finance.fee-types.store');
                Route::get('finance/fee-types/{feeType}/edit', [FinanceController::class, 'feeTypeEdit'])->name('finance.fee-types.edit');
                Route::put('finance/fee-types/{feeType}', [FinanceController::class, 'feeTypeUpdate'])->name('finance.fee-types.update');
                Route::delete('finance/fee-types/{feeType}', [FinanceController::class, 'feeTypeDestroy'])->name('finance.fee-types.destroy');

                Route::get('finance/bills/create', [FinanceController::class, 'createBill'])->name('finance.bills.create');
                Route::post('finance/bills', [FinanceController::class, 'storeBill'])->name('finance.bills.store');
                Route::post('finance/bills/{studentBill}/payments', [FinanceController::class, 'storePayment'])->name('finance.bills.payments.store');
            });
            Route::middleware(['role:school_admin,treasurer,principal', 'plan.feature:finance_spp'])->group(function (): void {
                Route::get('finance/bills/{studentBill}', [FinanceController::class, 'showBill'])->name('finance.bills.show');
                Route::get('finance/bills/{studentBill}/invoice-pdf', [FinanceController::class, 'invoicePdf'])->name('finance.bills.invoice-pdf');
            });

            // Inventaris & Aset Sekolah
            Route::middleware(['role:school_admin,principal', 'plan.feature:inventory_assets'])->group(function (): void {
                Route::get('inventory', [AssetController::class, 'index'])->name('inventory.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:inventory_assets'])->group(function (): void {
                Route::get('inventory/create', [AssetController::class, 'create'])->name('inventory.create');
                Route::post('inventory', [AssetController::class, 'store'])->name('inventory.store');
                Route::get('inventory/{asset}/edit', [AssetController::class, 'edit'])->name('inventory.edit');
                Route::put('inventory/{asset}', [AssetController::class, 'update'])->name('inventory.update');
                Route::delete('inventory/{asset}', [AssetController::class, 'destroy'])->name('inventory.destroy');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:inventory_assets'])->group(function (): void {
                Route::get('inventory/{asset}', [AssetController::class, 'show'])->name('inventory.show');
            });
            Route::middleware(['role:school_admin', 'plan.feature:inventory_maintenance_stock'])->group(function (): void {
                Route::post('inventory/{asset}/logs', [AssetController::class, 'storeLog'])->name('inventory.logs.store');
            });

            // Manajemen Multi-Unit / Jenjang Yayasan
            Route::middleware(['role:school_admin,principal', 'plan.feature:multi_unit'])->group(function (): void {
                Route::get('units', [SchoolUnitController::class, 'index'])->name('units.index');
            });
            Route::middleware(['role:school_admin', 'plan.feature:multi_unit'])->group(function (): void {
                Route::get('units/create', [SchoolUnitController::class, 'create'])->name('units.create');
                Route::post('units', [SchoolUnitController::class, 'store'])->name('units.store');
                Route::get('units/{schoolUnit}/edit', [SchoolUnitController::class, 'edit'])->name('units.edit');
                Route::put('units/{schoolUnit}', [SchoolUnitController::class, 'update'])->name('units.update');
                Route::delete('units/{schoolUnit}', [SchoolUnitController::class, 'destroy'])->name('units.destroy');
            });
            Route::middleware(['role:school_admin,principal', 'plan.feature:multi_unit'])->group(function (): void {
                Route::get('units/{schoolUnit}', [SchoolUnitController::class, 'show'])->name('units.show');
            });
        });
    });
