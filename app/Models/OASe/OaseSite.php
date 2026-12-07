<?php

declare(strict_types=1);

namespace App\Models\OASe;

use Illuminate\Database\Eloquent\Model;

class OaseSite extends Model
{
    protected $table = 'oase_sites';

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
