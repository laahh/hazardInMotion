<?php

declare(strict_types=1);

namespace App\Models\OASe;

use Illuminate\Database\Eloquent\Model;

/** Site assignment role Safety Operation. Tanpa FK ke users (lihat migrasi). */
class OaseUserSite extends Model
{
    protected $table = 'oase_user_sites';

    protected $fillable = [
        'user_id',
        'site_code',
        'assigned_by',
    ];
}
