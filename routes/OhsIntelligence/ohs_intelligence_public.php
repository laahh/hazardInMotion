<?php

use App\Http\Controllers\OhsIntelligence\OhsIntelligenceController;
use Illuminate\Support\Facades\Route;

Route::get('/ohs-intelligence-center', [OhsIntelligenceController::class, 'index'])
    ->name('ohs-intelligence.index');

Route::get('/ohs-intelligence-center/data/line', [OhsIntelligenceController::class, 'lineData'])
    ->middleware('throttle:60,1')
    ->name('ohs-intelligence.data.line');

Route::get('/ohs-intelligence-center/data/{domain}', [OhsIntelligenceController::class, 'domainData'])
    ->where('domain', '[a-z0-9-]+')
    ->middleware('throttle:60,1')
    ->name('ohs-intelligence.data.domain');

Route::get('/ohs-intelligence-center/snapshots', [OhsIntelligenceController::class, 'snapshots'])
    ->middleware('throttle:60,1')
    ->name('ohs-intelligence.snapshots');
