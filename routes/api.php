<?php

use App\Events\PriceUpdated;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PortfolioController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/portfolio', [PortfolioController::class, 'show']);
    Route::get('portfolio/performance', [PortfolioController::class, 'performance']);
});

// At the bottom of routes/api.php — for testing only, remove later
Route::get('/test-broadcast', function () {
    PriceUpdated::dispatch(
        'RELIANCE',
        2900.00,
        2845.50,
        1.92,
        now()->toIso8601String()
    );

    return response()->json(['message' => 'Broadcast sent']);
});
