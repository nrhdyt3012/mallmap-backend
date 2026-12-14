<?php
use App\Http\Controllers\{AuthController, DataController, SiteController, FloorController, CategoryController,
    VenueController, EventController, VideotronController, AdContentController, AdScheduleController, UserController};
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// VIEWER = tamu, tidak punya akun (publik, tanpa login): seluruh data aplikasi dalam satu panggilan
Route::get('/data', [DataController::class, 'index']);

// Semua akun yang sudah masuk
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
});

// SUPERADMIN: kelola akun
Route::middleware(['auth:sanctum', 'role:superadmin'])->prefix('admin')->group(function () {
    Route::apiResource('users', UserController::class)->except('show');
});

// ADMIN dan SUPERADMIN: kelola konten
Route::middleware(['auth:sanctum', 'role:admin,superadmin'])->prefix('admin')->group(function () {
    // jadwal tayang videotron per blok jam (lihat AdScheduleController)
    Route::post('/ad-schedules/block', [AdScheduleController::class, 'saveBlock']);
    Route::post('/ad-schedules/block/delete', [AdScheduleController::class, 'deleteBlock']);

    Route::post('/ad-schedules/copy', [AdScheduleController::class, 'copy']);

    Route::apiResources([
        'sites' => SiteController::class,
        'floors' => FloorController::class,
        'categories' => CategoryController::class,
        'venues' => VenueController::class,
        'events' => EventController::class,
        'videotrons' => VideotronController::class,
        'ad-contents' => AdContentController::class,
    ]);
});