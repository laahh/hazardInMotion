<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ohs360;

use App\Http\Controllers\Controller;
use App\Services\Ohs360\Ohs360DataContoh;
use Illuminate\View\View;

class Ohs360Controller extends Controller
{
    /** Halaman OHS 360. Sementara ini seluruh isinya data contoh. */
    public function index(Ohs360DataContoh $data, string $sudut = 'manajemen'): View
    {
        return view('ohs-360.index', ['sudut' => $sudut, 'data' => $data->muat()]);
    }
}
