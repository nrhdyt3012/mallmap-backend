<?php
use App\Http\Controllers\{AuthController, DataController, SiteController, FloorController, CategoryController,
    VenueController, EventController, VideotronController, AdContentController, AdScheduleController};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// VIEWER (publik, tanpa login): seluruh data aplikasi dalam satu panggilan
Route::get('/data', [DataController::class, 'index']);

// ADMIN (wajib token)
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', fn (Request $r) => $r->user());

    // jadwal tayang videotron per blok jam (lihat AdScheduleController)
    Route::post('/ad-schedules/block', [AdScheduleController::class, 'saveBlock']);
    Route::post('/ad-schedules/block/delete', [AdScheduleController::class, 'deleteBlock']);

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