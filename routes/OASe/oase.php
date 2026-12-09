<?php

declare(strict_types=1);

use App\Http\Controllers\OASe\OaseAccessController;
use App\Http\Controllers\OASe\OaseBeatsController;
use App\Http\Controllers\OASe\OaseBeatsLookupController;
use App\Http\Controllers\OASe\OaseDashboardController;
use App\Http\Controllers\OASe\OaseEventController;
use App\Http\Controllers\OASe\OaseExecutionController;
use App\Http\Controllers\OASe\OaseFindingController;
use App\Http\Controllers\OASe\OaseLeaderboardController;
use Illuminate\Support\Facades\Route;

/**
 * OASe Mini CA module (PDF: OASe_End_to_End_Workflow_2026.pdf). Semua rute
 * mensyaratkan salah satu role oase-*; sub-grup membatasi lebih lanjut
 * sesuai matriks akses (PDF hlm. 4).
 */
Route::prefix('oase')
    ->name('oase.')
    ->middleware('oase.role:oase-super-admin,oase-assessor,oase-safety-operation')
    ->group(function () {
        Route::get('/', [OaseDashboardController::class, 'index'])->name('dashboard');

        Route::prefix('events')->name('events.')->group(function () {
            Route::get('/', [OaseEventController::class, 'index'])->name('index');

            Route::middleware('oase.role:oase-super-admin')->group(function () {
                Route::get('/create', [OaseEventController::class, 'create'])->name('create');
                Route::post('/', [OaseEventController::class, 'store'])->name('store');
                Route::get('/{event}/edit', [OaseEventController::class, 'edit'])->name('edit');
                Route::put('/{event}', [OaseEventController::class, 'update'])->name('update');
            });
        });

        Route::prefix('execution')
            ->name('execution.')
            ->middleware('oase.role:oase-super-admin,oase-assessor')
            ->group(function () {
                Route::get('/', [OaseExecutionController::class, 'index'])->name('index');
                Route::get('/{event}', [OaseExecutionController::class, 'edit'])->name('edit');
                Route::put('/{event}', [OaseExecutionController::class, 'update'])->name('update');
            });

        Route::prefix('findings')->name('findings.')->group(function () {
            Route::get('/', [OaseFindingController::class, 'index'])->name('index');
            Route::get('/{finding}', [OaseFindingController::class, 'show'])->name('show');

            Route::middleware('oase.role:oase-super-admin,oase-safety-operation')->group(function () {
                Route::put('/{finding}', [OaseFindingController::class, 'update'])->name('update');
            });
        });

        Route::prefix('beats')
            ->name('beats.')
            ->middleware('oase.role:oase-super-admin,oase-assessor')
            ->group(function () {
                Route::post('/finding/{finding}', [OaseBeatsController::class, 'store'])->name('store');
                Route::put('/{beats}', [OaseBeatsController::class, 'update'])->name('update');
                Route::delete('/{beats}', [OaseBeatsController::class, 'destroy'])->name('destroy');
                Route::post('/{beats}/report', [OaseBeatsController::class, 'report'])->name('report');
                Route::post('/finding/{finding}/report-all', [OaseBeatsController::class, 'reportAll'])->name('report-all');
            });

        Route::prefix('beats-lookup')->name('beats-lookup.')->group(function () {
            Route::get('/tools-pengamatan', [OaseBeatsLookupController::class, 'toolsPengamatan'])->name('tools-pengamatan');
            Route::get('/lokasi', [OaseBeatsLookupController::class, 'lokasi'])->name('lokasi');
            Route::get('/detail-lokasi', [OaseBeatsLookupController::class, 'detailLokasi'])->name('detail-lokasi');
            Route::get('/ketidaksesuaian', [OaseBeatsLookupController::class, 'ketidaksesuaian'])->name('ketidaksesuaian');
            Route::get('/sub-ketidaksesuaian', [OaseBeatsLookupController::class, 'subKetidaksesuaian'])->name('sub-ketidaksesuaian');
            Route::get('/quick-action', [OaseBeatsLookupController::class, 'quickAction'])->name('quick-action');
            Route::get('/pic', [OaseBeatsLookupController::class, 'pic'])->name('pic');
            Route::get('/pelapor', [OaseBeatsLookupController::class, 'pelapor'])->name('pelapor');
            Route::get('/area-pja-bc', [OaseBeatsLookupController::class, 'areaPjaBc'])->name('area-pja-bc');
            Route::get('/area-pja-mitra', [OaseBeatsLookupController::class, 'areaPjaMitra'])->name('area-pja-mitra');
        });

        Route::get('/leaderboard', [OaseLeaderboardController::class, 'index'])->name('leaderboard');

        Route::prefix('access')
            ->name('access.')
            ->middleware('oase.role:oase-super-admin')
            ->group(function () {
                Route::get('/', [OaseAccessController::class, 'index'])->name('index');
                Route::post('/', [OaseAccessController::class, 'store'])->name('store');
                Route::delete('/{userSite}', [OaseAccessController::class, 'destroy'])->name('destroy');
            });
    });
