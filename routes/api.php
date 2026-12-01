<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\CameraImageController;
use App\Http\Controllers\FarmerAuthController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\PhoneCameraImageController;
use App\Http\Controllers\SectorReportController;
use App\Http\Controllers\SensorDataController;
use App\Http\Controllers\WheatDiseaseController;
use Illuminate\Support\Facades\Route;

// Service health check
Route::get('/health', fn () => response()->json(['status' => 'ok']));

// IoT Field Device Ingestion Endpoints (protected via X-API-Key when IOT_API_KEY is configured)
Route::middleware('iot.auth')->group(function () {
    Route::post('/sensor-data/receive', [SensorDataController::class, 'store']);
    Route::post('/wheat-diseases/store', [WheatDiseaseController::class, 'store']);
    Route::post('/camera/upload', [CameraImageController::class, 'store']);
    Route::post('/sensor/camera/upload', [CameraImageController::class, 'storeFromSensor']);
});

// Farmer Authentication & Login Code Recovery
Route::post('/farmers/retrieve-login-code', [FarmerAuthController::class, 'retrieveLoginCode']);
Route::post('/farmers/login', [FarmerController::class, 'login']);

// Authenticated Farmer Endpoints (Bearer Token via Laravel Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/farmers/update-location', [FarmerController::class, 'updateLocation']);
    Route::post('/farmers/update-profile', [FarmerController::class, 'updateProfile']);
    Route::get('/farmer/profile', [FarmerController::class, 'getProfile']);
    Route::post('/farmers/logout', [FarmerController::class, 'logout']);

    Route::get('/sectors/farm-data', [FarmerController::class, 'getFarmData']);
    Route::get('/sectors/{internal_id}/nutrients-report', [SectorReportController::class, 'getNutrientsReportForSector']);
    Route::get('/sectors/{id}/latest-image', [CameraImageController::class, 'getLatestImage']);
    Route::get('/camera/images/{sector_id}', [CameraImageController::class, 'getImagesBySector']);

    Route::get('/alerts/notifications', [FarmerController::class, 'getNotifications']);
    Route::get('/preventive-tasks', [AlertController::class, 'getPreventiveTasks']);
    Route::get('/weather', [FarmerController::class, 'getWeather']);

    Route::prefix('phone-camera')->controller(PhoneCameraImageController::class)->group(function () {
        Route::post('/upload', 'store');
        Route::get('/images/{sector_id}', 'getBySector');
    });
});

// Unauthenticated JSON fallback
Route::get('/login', function () {
    return response()->json(['message' => 'Unauthorized. Please log in.'], 401);
})->name('login');
