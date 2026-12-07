<?php

declare(strict_types=1);

namespace App\Models\OASe;

use Illuminate\Database\Eloquent\Model;

class OaseCompany extends Model
{
    protected $table = 'oase_companies';

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
