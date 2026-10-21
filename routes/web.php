
<?php

use App\Http\Controllers\MetricsController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Liveness: confirms that the application is responding.
Route::get('/health/live', function () {
    return response()->json([
        'status' => 'ok',
    ]);
});

// Readiness: confirms that the required dependencies are available.
Route::get('/health/ready', function () {
    try {
        DB::connection()->select('SELECT 1');
        Redis::connection()->ping();

        return response()->json([
            'status' => 'ready',
        ]);
    } catch (Throwable $exception) {
        report($exception);

        return response()->json([
            'status' => 'unavailable',
        ], 503);
    }
});
Route::get('/metrics', MetricsController::class);
