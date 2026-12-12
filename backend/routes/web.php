<?php

use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminPasswordResetController;
use App\Http\Controllers\Admin\AdminSessionController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ConfigurationController;
use App\Http\Controllers\Admin\CourseResourceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\FaqItemController;
use App\Http\Controllers\Admin\FormationController;
use App\Http\Controllers\Admin\FormationEnrollmentController;
use App\Http\Controllers\Admin\HomeBannerController;
use App\Http\Controllers\Admin\InstructorDashboardController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceRequestController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoSessionController;
use App\Http\Controllers\CertificatePublicController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('site.home');
Route::get('/services', [PublicSiteController::class, 'services'])->name('site.services');
Route::get('/services/{slug}', [PublicSiteController::class, 'serviceShow'])->name('site.services.show');
Route::get('/formations', [PublicSiteController::class, 'formations'])->name('site.formations');
Route::get('/formations/{slug}', [PublicSiteController::class, 'formationShow'])->name('site.formations.show');
Route::get('/blog', [PublicSiteController::class, 'blog'])->name('site.blog.index');
Route::get('/blog/{slug}', [PublicSiteController::class, 'blogShow'])->name('site.blog.show');
Route::get('/faq', [PublicSiteController::class, 'faq'])->name('site.faq');
Route::get('/a-propos', [PublicSiteController::class, 'about'])->name('site.about');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('site.contact');
Route::get('/telecharger', [PublicSiteController::class, 'download'])->name('site.download');
Route::get('/mentions-legales', [PublicSiteController::class, 'legal'])->defaults('page', 'mentions-legales')->name('site.legal.mentions');
Route::get('/cgu', [PublicSiteController::class, 'legal'])->defaults('page', 'cgu')->name('site.legal.cgu');
Route::get('/confidentialite', [PublicSiteController::class, 'legal'])->defaults('page', 'confidentialite')->name('site.legal.privacy');
Route::get('/suppression-compte', [PublicSiteController::class, 'accountDeletion'])->name('site.account-deletion');

Route::get('/verifier-certificat', [CertificatePublicController::class, 'verifyForm'])
    ->name('site.certificates.verify');
Route::post('/verifier-certificat', [CertificatePublicController::class, 'verifyLookup'])
    ->middleware('throttle:30,1')
    ->name('site.certificates.verify.submit');
Route::get('/certificats/{code}', [CertificatePublicController::class, 'show'])
    ->name('certificates.show');

Route::prefix('fichiers')->name('files.')->middleware(['signed', 'throttle:60,1'])->group(function (): void {
    Route::get('/paiements/{payment}', [PrivateFileController::class, 'downloadSignedPaymentProof'])
        ->name('payments.proof');
    Route::get('/paiements/{payment}/recu', [PrivateFileController::class, 'signedPaymentReceipt'])
        ->name('payments.receipt');
    Route::get('/demandes/{serviceRequest}', [PrivateFileController::class, 'downloadSignedServiceAttachment'])
        ->name('service-requests.attachment');
    Route::get('/cours/{course}', [PrivateFileController::class, 'downloadSignedCourseFile'])
        ->name('courses.file');
});

Route::prefix((string) config('security.admin_path', 'admin'))->name('admin.')->group(function (): void {
    Route::get('/login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('/login', [AdminSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/verification-otp', [AdminSessionController::class, 'showOtpForm'])
        ->name('otp.show');
    Route::post('/verification-otp', [AdminSessionController::class, 'verifyOtp'])
        ->middleware('throttle:5,1')
        ->name('otp.verify');
    Route::post('/verification-otp/renvoyer', [AdminSessionController::class, 'resendOtp'])
        ->middleware('throttle:3,1')
        ->name('otp.resend');

    Route::get('/2fa/verification', [TwoFactorController::class, 'showChallenge'])
        ->name('two-factor.challenge');
    Route::post('/2fa/verification', [TwoFactorController::class, 'verifyChallenge'])
        ->middleware('throttle:5,1')
        ->name('two-factor.verify');

    Route::get('/mot-de-passe-oublie', [AdminPasswordResetController::class, 'showLinkRequestForm'])
        ->name('password.request');
    Route::post('/mot-de-passe-oublie', [AdminPasswordResetController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:3,1')
        ->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [AdminPasswordResetController::class, 'showResetForm'])
        ->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [AdminPasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::middleware('admin')->group(function (): void {
        Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
        Route::get('/2fa/configuration', [TwoFactorController::class, 'showSetup'])
            ->name('two-factor.setup');
        Route::post('/2fa/configuration', [TwoFactorController::class, 'confirmSetup'])
            ->middleware('throttle:10,1')
            ->name('two-factor.confirm');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/formateur', [InstructorDashboardController::class, 'index'])->name('instructor-dashboard');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/admins', [UserController::class, 'storeAdmin'])
            ->middleware('throttle:10,1')
            ->name('users.admins.store');
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
            ->name('users.status');
        Route::patch('/users/{user}/verify-email', [UserController::class, 'verifyEmail'])
            ->name('users.verify-email');
        Route::resource('admins', AdminAccountController::class)
            ->parameters(['admins' => 'adminAccount'])
            ->except('show')
            ->names('admins');
        Route::get('/comptabilite', [AccountingController::class, 'index'])
            ->name('accounting.index');
        Route::post('/comptabilite/ecritures', [AccountingController::class, 'store'])
            ->name('accounting.entries.store');
        Route::delete('/comptabilite/ecritures/{entry}', [AccountingController::class, 'destroy'])
            ->name('accounting.entries.destroy');
        Route::get('/comptabilite/export', [AccountingController::class, 'export'])
            ->name('accounting.export');
        Route::get('/exports', [ExportController::class, 'index'])
            ->name('exports.index');
        Route::post('/exports/download', [ExportController::class, 'download'])
            ->name('exports.download');
        Route::get('/demandes', [ServiceRequestController::class, 'index'])
            ->name('service-requests.index');
        Route::post('/demandes/bulk-status', [ServiceRequestController::class, 'bulkUpdateStatus'])
            ->name('service-requests.bulk-status');
        Route::patch('/demandes/{serviceRequest}/status', [ServiceRequestController::class, 'updateStatus'])
            ->name('service-requests.status');
        Route::patch('/demandes/{serviceRequest}/devis', [ServiceRequestController::class, 'updateQuote'])
            ->name('service-requests.quote');
        Route::get('/demandes/{serviceRequest}/piece-jointe', [PrivateFileController::class, 'adminServiceAttachment'])
            ->name('service-requests.attachment');
        Route::get('/inscriptions', [FormationEnrollmentController::class, 'index'])
            ->name('formation-enrollments.index');
        Route::post('/inscriptions', [FormationEnrollmentController::class, 'store'])
            ->name('formation-enrollments.store');
        Route::post('/inscriptions/bulk-status', [FormationEnrollmentController::class, 'bulkUpdateStatus'])
            ->name('formation-enrollments.bulk-status');
        Route::patch('/inscriptions/{formationEnrollment}/status', [FormationEnrollmentController::class, 'updateStatus'])
            ->name('formation-enrollments.status');
        Route::delete('/inscriptions/{formationEnrollment}', [FormationEnrollmentController::class, 'destroy'])
            ->name('formation-enrollments.destroy');
        Route::resource('categories', CategoryController::class)
            ->except('show')
            ->names('categories');
        Route::resource('services', ServiceController::class)
            ->except('show')
            ->names('services');
        Route::resource('modules', ModuleController::class)
            ->except('show')
            ->names('modules');
        Route::resource('formations', FormationController::class)
            ->except('show')
            ->names('formations');
        Route::post('/cours/upload-image', [CourseResourceController::class, 'uploadEditorImage'])
            ->name('courses.upload-image');
        Route::resource('cours', CourseResourceController::class)
            ->parameters(['cours' => 'course'])
            ->except('show')
            ->names('courses');
        Route::get('/cours/{course}/apercu', [CourseResourceController::class, 'preview'])
            ->name('courses.preview');
        Route::get('/cours/{course}/fichier', [PrivateFileController::class, 'adminCourseFile'])
            ->name('courses.file');
        Route::resource('visioconferences', VideoSessionController::class)
            ->parameters(['visioconferences' => 'videoSession'])
            ->except('show')
            ->names('video-sessions');
        Route::resource('quiz', QuizController::class)
            ->parameters(['quiz' => 'quiz'])
            ->except('show')
            ->names('quizzes');
        Route::get('/quiz/{quiz}/apercu', [QuizController::class, 'preview'])
            ->name('quizzes.preview');
        Route::patch('/quiz/{quiz}/publier', [QuizController::class, 'togglePublish'])
            ->name('quizzes.toggle-publish');
        Route::post('/quiz/{quiz}/questions', [QuizController::class, 'storeQuestion'])
            ->name('quizzes.questions.store');
        Route::put('/quiz/{quiz}/questions/{question}', [QuizController::class, 'updateQuestion'])
            ->name('quizzes.questions.update');
        Route::delete('/quiz/{quiz}/questions/{question}', [QuizController::class, 'destroyQuestion'])
            ->name('quizzes.questions.destroy');
        Route::get('/paiements', [PaymentController::class, 'index'])
            ->name('payments.index');
        Route::post('/paiements/bulk-approve', [PaymentController::class, 'bulkApprove'])
            ->name('payments.bulk-approve');
        Route::patch('/paiements/{payment}/status', [PaymentController::class, 'updateStatus'])
            ->name('payments.status');
        Route::get('/paiements/{payment}/preuve', [PrivateFileController::class, 'adminPaymentProof'])
            ->name('payments.proof');
        Route::get('/paiements/{payment}/recu', [PrivateFileController::class, 'adminPaymentReceipt'])
            ->name('payments.receipt');
        Route::get('/configuration', [ConfigurationController::class, 'index'])
            ->name('configuration.index');
        Route::put('/configuration/contact', [ConfigurationController::class, 'updateContact'])
            ->name('configuration.contact.update');
        Route::put('/configuration/paiement', [ConfigurationController::class, 'updatePayment'])
            ->name('configuration.payment.update');
        Route::put('/configuration/quiz', [ConfigurationController::class, 'updateQuiz'])
            ->name('configuration.quiz.update');
        Route::put('/configuration/certificat', [ConfigurationController::class, 'updateCertificate'])
            ->name('configuration.certificate.update');
        Route::get('/configuration/certificat/apercu', [ConfigurationController::class, 'previewCertificate'])
            ->name('configuration.certificate.preview');
        Route::put('/configuration/securite', [ConfigurationController::class, 'updateSecurity'])
            ->name('configuration.security.update');
        Route::post('/configuration/maintenance/purge-accounts', [ConfigurationController::class, 'purgeTestAccounts'])
            ->name('configuration.maintenance.purge-accounts');
        Route::get('/actualites', [AnnouncementController::class, 'index'])
            ->name('announcements.index');
        Route::post('/actualites', [AnnouncementController::class, 'storeAnnouncement'])
            ->name('announcements.store');
        Route::delete('/actualites/{announcement}', [AnnouncementController::class, 'destroyAnnouncement'])
            ->name('announcements.destroy');
        Route::post('/actualites/notifications', [AnnouncementController::class, 'sendNotification'])
            ->name('announcements.notifications.send');
        Route::post('/actualites/messages', [AnnouncementController::class, 'sendMessage'])
            ->name('announcements.messages.send');
        Route::resource('bannieres', HomeBannerController::class)
            ->parameters(['bannieres' => 'banner'])
            ->except('show')
            ->names('banners');
        Route::resource('blog', BlogPostController::class)
            ->except('show')
            ->names('blog');
        Route::resource('faq', FaqItemController::class)
            ->except('show')
            ->names('faq');

        Route::middleware(EnsureSuperAdmin::class)->group(function (): void {
            Route::get('/audit', [AuditLogController::class, 'index'])
                ->name('audit.index');
            Route::post('/admins/{adminAccount}/reset-2fa', [TwoFactorController::class, 'resetForAdmin'])
                ->name('admins.reset-2fa');
        });
    });
});
