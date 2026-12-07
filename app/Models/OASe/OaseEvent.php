<?php

declare(strict_types=1);

namespace App\Models\OASe;

use App\Enums\OaseEventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OaseEvent extends Model
{
    protected $table = 'oase_events';

    protected $fillable = [
        'event_code',
        'type',
        'year',
        'company',
        'site',
        'theme',
        'references',
        'critical_controls',
        'assessor_user_id',
        'assessor_name',
        'plan_week',
        'planned_date',
        'actual_date',
        'actual_week',
        'status',
        'stop_operation',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'references' => 'array',
        'critical_controls' => 'array',
        'planned_date' => 'date',
        'actual_date' => 'date',
    ];

    public function findings(): HasMany
    {
        return $this->hasMany(OaseFinding::class, 'event_id');
    }

    public function statusEnum(): OaseEventStatus
    {
        return OaseEventStatus::from($this->status);
    }

    public function hasCriticalFinding(): bool
    {
        return $this->findings()->where('critical_flag', true)->exists();
    }
}
