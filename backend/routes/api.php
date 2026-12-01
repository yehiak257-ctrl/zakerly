<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\ExamBankController;
use App\Http\Controllers\Api\V1\ExamController;
use App\Http\Controllers\Api\V1\StudyPackController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\Admin\PaymentRequestController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\Admin\StatsController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:auth');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::post('subjects/{subject}/documents', [DocumentController::class, 'store'])->middleware('throttle:uploads');
        Route::get('documents/{document}', [DocumentController::class, 'show']);
        Route::get('subjects/{subject}/documents', [DocumentController::class, 'index']);
        Route::post('documents/{document}/retry', [DocumentController::class, 'retry'])->middleware('throttle:uploads');

        Route::apiResource('subjects', SubjectController::class)->except('update');

        Route::post('subjects/{subject}/chat', [ChatController::class, 'ask'])->middleware('throttle:chat');

        Route::get('subjects/{subject}/conversations', [ConversationController::class, 'index']);
        Route::get('conversations/{conversation}/messages', [ConversationController::class, 'messages']);
        Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy']);

        Route::post('documents/{document}/study-pack', [StudyPackController::class, 'store'])->middleware('throttle:chat');

        Route::post('documents/{document}/exam-bank', [ExamBankController::class, 'store'])->middleware('throttle:chat');

        Route::post('documents/{document}/exams', [ExamController::class, 'start']);
        Route::post('exams/{examAttempt}/submit', [ExamController::class, 'submit']);
        Route::get('plans', [PaymentController::class, 'plans']);
        Route::get('payment-requests', [PaymentController::class, 'index']);
        Route::post('payment-requests', [PaymentController::class, 'store'])->middleware('throttle:uploads');

        Route::prefix('admin')->middleware(EnsureAdmin::class)->group(function () {
            Route::get('stats', [StatsController::class, 'index']);
            Route::get('payment-requests', [PaymentRequestController::class, 'index']);
            Route::get('payment-requests/{paymentRequest}/screenshot', [PaymentRequestController::class, 'screenshot']);
            Route::post('payment-requests/{paymentRequest}/approve', [PaymentRequestController::class, 'approve']);
            Route::post('payment-requests/{paymentRequest}/reject', [PaymentRequestController::class, 'reject']);
            Route::get('users', [UserController::class, 'index']);
            Route::post('users/{user}/subscription', [UserController::class, 'grant']);
            Route::delete('users/{user}/subscription', [UserController::class, 'revoke']);

            Route::get('reports', [ReportController::class, 'index']);
        });
    });
});
