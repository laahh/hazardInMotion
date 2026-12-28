<?php

declare(strict_types=1);

use App\Http\Controllers\OASe\OaseAccessController;
use App\Http\Controllers\OASe\OaseBeatsController;
use App\Http\Controllers\OASe\OaseBeatsLookupController;
use App\Http\Controllers\OASe\OaseDashboardController;
use App\Http\Controllers\OASe\OaseEventController;
use App\Http\Controllers\OASe\OaseExecutionController;
use App\Http\Controllers\OASe\OaseFindingController;
use App\Http\Controllers\OASe\OaseImprovementController;
use App\Http\Controllers\OASe\OaseLeaderboardController;
use App\Http\Controllers\OASe\OaseMasterChecklistController;
use Illuminate\Support\Facades\Route;

/**
 * OASe Mini CA module (PDF: OASe_End_to_End_Workflow_2026.pdf). Semua rute
 * mensyaratkan salah satu role oase-*; sub-grup membatasi lebih lanjut
 * sesuai matriks akses (PDF hlm. 4).
 */
Route::prefix('oase')
    ->name('oase.')
    ->middleware('oase.permission')
    ->group(function () {
        Route::get('/', [OaseDashboardController::class, 'index'])
            ->middleware('oase.permission:oase.analytics.view')
            ->name('dashboard');

        Route::prefix('events')->name('events.')->group(function () {
            Route::get('/', [OaseEventController::class, 'index'])->name('index');

            Route::middleware('oase.permission:oase.plan.manage')->group(function () {
                Route::get('/create', [OaseEventController::class, 'create'])->name('create');
                Route::post('/', [OaseEventController::class, 'store'])->name('store');
                Route::get('/{event}/edit', [OaseEventController::class, 'edit'])->name('edit');
                Route::put('/{event}', [OaseEventController::class, 'update'])->name('update');
            });
        });

        Route::prefix('execution')
            ->name('execution.')
            ->middleware('oase.permission:oase.execution.input')
            ->group(function () {
                Route::get('/', [OaseExecutionController::class, 'index'])->name('index');
                // Modal "Rencana" sebelum checklist: lengkapi Reference & Critical Control.
                Route::put('/{event}/rencana', [OaseExecutionController::class, 'siapkan'])->name('siapkan');
                Route::get('/{event}', [OaseExecutionController::class, 'edit'])->name('edit');
                Route::put('/{event}', [OaseExecutionController::class, 'update'])->name('update');
                Route::get('/{event}/report', [OaseExecutionController::class, 'downloadReport'])->name('report');
                Route::get('/{event}/laporan-pdf', [OaseExecutionController::class, 'unduhLaporanPdf'])->name('laporan-pdf');
            });

        Route::prefix('findings')->name('findings.')->group(function () {
            Route::get('/', [OaseFindingController::class, 'index'])->name('index');
            Route::get('/event/{event}', [OaseFindingController::class, 'byEvent'])->name('by-event');
            Route::get('/{finding}', [OaseFindingController::class, 'show'])->name('show');

            Route::middleware('oase.permission:oase.capa.manage')->group(function () {
                Route::put('/{finding}', [OaseFindingController::class, 'update'])->name('update');
            });
        });

        Route::prefix('beats')
            ->name('beats.')
            ->middleware('oase.permission:oase.beats.manage')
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
            Route::get('/pic-identity', [OaseBeatsLookupController::class, 'picIdentity'])->name('pic-identity');
            Route::get('/pelapor', [OaseBeatsLookupController::class, 'pelapor'])->name('pelapor');
            Route::get('/area-pja-bc', [OaseBeatsLookupController::class, 'areaPjaBc'])->name('area-pja-bc');
            Route::get('/area-pja-mitra', [OaseBeatsLookupController::class, 'areaPjaMitra'])->name('area-pja-mitra');
        });

        Route::prefix('improvements')
            ->name('improvements.')
            ->middleware('oase.permission:oase.improvement.manage')
            ->group(function () {
                Route::get('/', [OaseImprovementController::class, 'index'])->name('index');
                Route::put('/{event}/{item}', [OaseImprovementController::class, 'updateDueDate'])->name('update-due-date');
            });

        Route::get('/leaderboard', [OaseLeaderboardController::class, 'index'])
            ->middleware('oase.permission:oase.leaderboard.view')
            ->name('leaderboard');

        Route::prefix('access')
            ->name('access.')
            ->middleware('oase.permission:oase.access.manage')
            ->group(function () {
                Route::get('/', [OaseAccessController::class, 'index'])->name('index');
                Route::post('/', [OaseAccessController::class, 'store'])->name('store');
                Route::delete('/{userSite}', [OaseAccessController::class, 'destroy'])->name('destroy');

                Route::prefix('roles')->name('roles.')->group(function () {
                    Route::post('/', [OaseAccessController::class, 'storeRole'])->name('store');
                    Route::put('/{role}', [OaseAccessController::class, 'updateRole'])->name('update');
                    Route::delete('/{role}', [OaseAccessController::class, 'destroyRole'])->name('destroy');
                });
            });

        Route::prefix('master-checklist')
            ->name('master-checklist.')
            ->middleware('oase.permission:oase.checklist.manage')
            ->group(function () {
                Route::get('/', [OaseMasterChecklistController::class, 'index'])->name('index');
                Route::post('/', [OaseMasterChecklistController::class, 'store'])->name('store');
                Route::get('/{checklist}', [OaseMasterChecklistController::class, 'edit'])->name('edit');
                Route::put('/{checklist}', [OaseMasterChecklistController::class, 'update'])->name('update');
                Route::delete('/{checklist}', [OaseMasterChecklistController::class, 'destroy'])->name('destroy');
            });
    });
