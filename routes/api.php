
<?php

use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\CustomerImportController;
use App\Http\Controllers\Api\IssuanceController;
use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Api\ReinsuranceReportController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

// Liveness: confirms that the application is responding.
Route::get('/health/live', function () {
    return response()->json(['status' => 'ok']);
});

// Readiness: confirms that the required dependencies are available.
Route::get('/health/ready', function () {
    try {
        DB::connection()->select('SELECT 1');
        Redis::connection()->ping();

        return response()->json(['status' => 'ready']);
    } catch (\Throwable $exception) {
        report($exception);

        return response()->json(['status' => 'unavailable'], 503);
    }
});

Route::middleware('tenant')->prefix('v1')->group(function () {

    // Authentication
    Route::middleware('throttle:auth')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/mfa/verify', [AuthController::class, 'verifyMfa']);
        Route::post('/auth/mfa/enroll/confirm', [AuthController::class, 'confirmMfaEnrollment']);
    });

    // Authenticated business APIs
    Route::middleware([
        'throttle:api',
        'auth:sanctum',
        'session.timeout',
    ])->group(function () {

        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Claims and customers
        Route::post('/claims', [ClaimController::class, 'store']);
        Route::post('/customers/import', [CustomerImportController::class, 'store']);

        // Policy issuance
        Route::post('/issuance/{policyId}', [IssuanceController::class, 'issue']);

        // Payments
        Route::post('/payments/callback', [PaymentCallbackController::class, 'handle']);
        Route::post('/payments/create', [PaymentController::class, 'create']);
        Route::post('/payments/initiate', [PaymentController::class, 'create']);

        // Admin
        Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('permission:admin.dashboard');

        // Quotes
        Route::post('/quotes', [QuoteController::class, 'store']);

        // Reinsurance
        Route::get('/reinsurance/report', [ReinsuranceReportController::class, 'index']);
    });
});
