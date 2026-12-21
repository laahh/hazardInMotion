<?php

declare(strict_types=1);

namespace App\Models\OASe;

use App\Enums\OaseFindingRisk;
use App\Enums\OaseFindingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OaseFinding extends Model
{
    protected $table = 'oase_findings';

    protected $fillable = [
        'finding_code',
        'event_id',
        'master_checklist_item_id',
        'gap_no',
        'company',
        'site',
        'theme',
        'assessor_name',
        'description',
        'peepo',
        'reference',
        'criteria',
        'criteria_detail',
        'category',
        'analysis',
        'control',
        'risk',
        'critical_flag',
        'followup',
        'owner',
        'due_date',
        'closed_date',
        'status',
        'evidence',
        'created_date',
    ];

    protected $casts = [
        'critical_flag' => 'boolean',
        'due_date' => 'date',
        'closed_date' => 'date',
        'created_date' => 'date',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(OaseEvent::class, 'event_id');
    }

    public function beatsReports(): HasMany
    {
        return $this->hasMany(OaseBeatsReport::class, 'finding_id');
    }

    public function statusEnum(): OaseFindingStatus
    {
        return OaseFindingStatus::from($this->status);
    }

    public function riskEnum(): OaseFindingRisk
    {
        return OaseFindingRisk::from($this->risk);
    }

    public function isOverdue(): bool
    {
        if ($this->status === OaseFindingStatus::Closed->value) {
            return $this->closed_date !== null
                && $this->due_date !== null
                && $this->closed_date->gt($this->due_date);
        }

        return $this->due_date !== null && $this->due_date->isPast();
    }
}
