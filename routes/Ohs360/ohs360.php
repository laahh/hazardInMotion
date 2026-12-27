<?php

declare(strict_types=1);

use App\Http\Controllers\Ohs360\Ohs360Controller;
use Illuminate\Support\Facades\Route;

// OHS 360 (rancangan: docs/superpowers/specs/2026-12-27-ohs-360-design.md).
// Isinya masih data contoh. Dimuat di dalam grup auth pada web.php.
Route::get('/ohs-360/{sudut?}', [Ohs360Controller::class, 'index'])
    ->whereIn('sudut', ['manajemen', 'departemen', 'intervensi', 'evaluator'])
    ->name('ohs-360.index');
