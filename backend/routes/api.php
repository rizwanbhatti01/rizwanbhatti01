<?php

use App\Http\Controllers\Api\{AdminController, AnalysisController, AuthController, BrandingController, DataController, StatementController};
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/verify/{reference}', [StatementController::class, 'verify'])->middleware('throttle:30,1');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::middleware('can:view')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/branding', [BrandingController::class, 'show']);
        Route::get('/customers', [DataController::class, 'customers']);
        Route::get('/accounts/{account}/transactions', [DataController::class, 'transactions']);
        Route::get('/statements', [StatementController::class, 'index']);
        Route::get('/analyses', [AnalysisController::class, 'index']);
        Route::get('/analyses/{analysis}', [AnalysisController::class, 'show']);
        Route::get('/qa/templates', [AnalysisController::class, 'templates']);
        Route::get('/qa/reports', [AnalysisController::class, 'reports']);
        Route::get('/qa/reports/{report}', [AnalysisController::class, 'report_']);
    });

    Route::middleware('can:view_settings')->get('/system', [AdminController::class, 'system']);

    Route::middleware('can:edit_branding')->group(function () {
        Route::put('/branding', [BrandingController::class, 'update']);
        Route::post('/branding/logo', [BrandingController::class, 'logo'])->middleware('throttle:uploads');
        Route::post('/branding/preview', [BrandingController::class, 'preview']);
    });

    Route::middleware('can:manage_demo_data')->group(function () {
        Route::post('/customers', [DataController::class, 'storeCustomer']);
        Route::put('/customers/{customer}', [DataController::class, 'updateCustomer']);
        Route::delete('/customers/{customer}', [DataController::class, 'destroyCustomer']);
        Route::post('/accounts', [DataController::class, 'storeAccount']);
        Route::put('/accounts/{account}', [DataController::class, 'updateAccount']);
        Route::post('/accounts/{account}/transactions', [DataController::class, 'storeTransaction']);
        Route::put('/transactions/{transaction}', [DataController::class, 'updateTransaction']);
        Route::delete('/transactions/{transaction}', [DataController::class, 'destroyTransaction']);
    });

    Route::post('/statements', [StatementController::class, 'store'])->middleware('can:generate');
    Route::middleware('can:download')->group(function () {
        Route::get('/statements/{statement}/file', [StatementController::class, 'file']);
        Route::get('/statements/{statement}/png', [StatementController::class, 'png']);
    });
    Route::post('/statements/{statement}/sign-test', [StatementController::class, 'signTest'])->middleware('can:sign_test');

    Route::post('/statements/{statement}/revoke', [StatementController::class, 'revoke'])->middleware('can:revoke');

    Route::middleware('can:analyze')->group(function () {
        Route::post('/analyses', [AnalysisController::class, 'store'])->middleware('throttle:uploads');
        Route::get('/analyses/{analysis}/report', [AnalysisController::class, 'report']);
    });
    Route::middleware('can:qa')->group(function () {
        Route::post('/qa/templates', [AnalysisController::class, 'storeTemplate']);
        Route::post('/qa/run', [AnalysisController::class, 'run'])->middleware('throttle:uploads');
    });

    Route::middleware('can:view_audit')->get('/audit', [AdminController::class, 'audit']);
    Route::middleware('can:manage_users')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{user}', [AdminController::class, 'updateUser']);
    });
});
