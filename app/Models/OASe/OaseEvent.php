<?php

declare(strict_types=1);

namespace App\Models\OASe;

use App\Enums\OaseEventStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'master_checklist_id',
        'critical_controls',
        'major_events',
        'critical_controls_preventive',
        'critical_controls_mitigative',
        'control_results',
        'assessor_user_id',
        'assessor_name',
        'plan_week',
        'planned_date',
        'actual_date',
        'actual_week',
        'status',
        'stop_operation',
        'notes',
        'conclusion_system_evaluation',
        'conclusion_system_evaluation_note',
        'conclusion_critical_control',
        'conclusion_critical_control_note',
        'conclusion_residual_risk',
        'conclusion_residual_risk_note',
        'conclusion_notes',
        'assessees',
        'continuous_improvements',
        'created_by',
    ];

    protected $casts = [
        'references' => 'array',
        'critical_controls' => 'array',
        'major_events' => 'array',
        'critical_controls_preventive' => 'array',
        'critical_controls_mitigative' => 'array',
        'control_results' => 'array',
        'assessees' => 'array',
        'continuous_improvements' => 'array',
        'planned_date' => 'date',
        'actual_date' => 'date',
    ];

    /** Hasil verifikasi (Comply/Non-Comply/N/A/Pending) untuk 1 critical control, by nama control. */
    public function controlResultFor(string $control): string
    {
        foreach ($this->control_results ?? [] as $row) {
            if (($row['control'] ?? null) === $control) {
                return $row['result'] ?? 'Pending';
            }
        }

        return 'Pending';
    }

    public function findings(): HasMany
    {
        return $this->hasMany(OaseFinding::class, 'event_id');
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(OaseMasterChecklist::class, 'master_checklist_id');
    }

    public function checklistAnswers(): HasMany
    {
        return $this->hasMany(OaseChecklistAnswer::class, 'event_id');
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
