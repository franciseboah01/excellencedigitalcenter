<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BannerController;
use App\Http\Controllers\Api\V1\CertificateController;
use App\Http\Controllers\Api\V1\ChariowPaymentController;
use App\Http\Controllers\Api\V1\ConfigController;
use App\Http\Controllers\Api\V1\CourseContentController;
use App\Http\Controllers\Api\V1\FormationController;
use App\Http\Controllers\Api\V1\FormationEnrollmentController;
use App\Http\Controllers\Api\V1\LegalController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\QuizController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\ServiceRequestController;
use App\Http\Controllers\Api\V1\VideoSessionController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:60,1')->group(function (): void {
        Route::get('/config', [ConfigController::class, 'index']);
        Route::get('/legal', [LegalController::class, 'index']);
        Route::get('/bannieres', [BannerController::class, 'index']);
        Route::get('/actualites', [AnnouncementController::class, 'index']);
        Route::get('/certificats/verify/{code}', [CertificateController::class, 'verify']);
        Route::get('/services', [ServiceController::class, 'index']);
        Route::get('/formations', [FormationController::class, 'index']);
    });

    Route::post('/webhooks/chariow', [ChariowPaymentController::class, 'webhook'])
        ->middleware('throttle:120,1')
        ->name('api.webhooks.chariow');

    Route::prefix('auth')->middleware('throttle:5,1')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
        Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('throttle:20,1');
        Route::post('/auth/email/verify', [AuthController::class, 'verifyEmail'])->middleware('throttle:10,1');
        Route::post('/auth/email/resend', [AuthController::class, 'resendEmailVerification'])->middleware('throttle:3,1');
        Route::get('/user', fn (Request $request) => UserResource::make($request->user()));

        Route::middleware('throttle:60,1')->group(function (): void {
            Route::get('/notifications', [NotificationController::class, 'index']);
            Route::get('/messages', [MessageController::class, 'index']);
            Route::get('/paiements', [PaymentController::class, 'index']);
            Route::get('/formations/{formation}/cours', [CourseContentController::class, 'show']);
            Route::get('/formations/{formation}/quiz', [QuizController::class, 'showForFormation']);
            Route::get('/certificats', [CertificateController::class, 'index']);
            Route::get('/visioconferences', [VideoSessionController::class, 'index']);
            Route::get('/fichiers/paiements/{payment}', [PrivateFileController::class, 'apiPaymentProof'])
                ->name('api.files.payments.proof');
            Route::get('/fichiers/paiements/{payment}/url', [PrivateFileController::class, 'apiPaymentProofUrl'])
                ->name('api.files.payments.proof-url');
            Route::get('/fichiers/demandes/{serviceRequest}', [PrivateFileController::class, 'apiServiceAttachment'])
                ->name('api.files.service-requests.attachment');
            Route::get('/fichiers/demandes/{serviceRequest}/url', [PrivateFileController::class, 'apiServiceAttachmentUrl'])
                ->name('api.files.service-requests.attachment-url');
            Route::get('/fichiers/cours/{course}', [PrivateFileController::class, 'apiCourseFile'])
                ->name('api.files.courses.file');
            Route::get('/fichiers/cours/{course}/url', [PrivateFileController::class, 'apiCourseFileUrl'])
                ->name('api.files.courses.file-url');
        });

        Route::middleware('throttle:30,1')->group(function (): void {
            Route::post('/paiements', [PaymentController::class, 'store'])
                ->middleware(['throttle:daily-payment-proofs', 'idempotent']);
            Route::post('/paiements/initier', [PaymentController::class, 'initiate'])
                ->middleware('throttle:daily-payment-proofs');
            Route::post('/paiements/chariow/initier', [ChariowPaymentController::class, 'initiate'])
                ->middleware('throttle:daily-payment-proofs');
            Route::post('/paiements/{payment}/preuve', [PaymentController::class, 'attachProof'])
                ->middleware('throttle:daily-payment-proofs');
            Route::delete('/paiements/{payment}', [PaymentController::class, 'cancelPending']);
            Route::post('/cours/{courseResource}/start', [CourseContentController::class, 'startReading']);
            Route::post('/cours/{courseResource}/complete', [CourseContentController::class, 'toggleComplete']);
            Route::post('/quiz/{quiz}/submit', [QuizController::class, 'submit']);
            Route::patch('/user/profile', [ProfileController::class, 'update']);
            Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:5,1,profile_delete');
            Route::get('/profile/export', [ProfileController::class, 'export'])->middleware('throttle:5,60,profile_export');
            Route::post('/messages', [MessageController::class, 'store']);
            Route::post('/messages/read', [MessageController::class, 'markRead']);
            Route::post('/device-tokens', [NotificationController::class, 'registerDeviceToken']);
            Route::delete('/device-tokens', [NotificationController::class, 'unregisterDeviceToken']);
            Route::get('/demandes', [ServiceRequestController::class, 'index']);
            Route::post('/demandes', [ServiceRequestController::class, 'store'])
                ->middleware(['throttle:daily-service-requests', 'idempotent']);
            Route::delete('/demandes/{serviceRequest}', [ServiceRequestController::class, 'destroy']);
            Route::get('/inscriptions-formations', [FormationEnrollmentController::class, 'index']);
            Route::post('/inscriptions-formations', [FormationEnrollmentController::class, 'store'])
                ->middleware('idempotent');
            Route::delete('/inscriptions-formations/{formationEnrollment}', [FormationEnrollmentController::class, 'destroy']);
        });
    });
});
