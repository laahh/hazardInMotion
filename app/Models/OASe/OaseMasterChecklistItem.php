<?php

declare(strict_types=1);

namespace App\Models\OASe;

use App\Enums\OaseFindingRisk;
use App\Enums\OasePeepoCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OaseMasterChecklistItem extends Model
{
    protected $table = 'oase_master_checklist_items';

    protected $fillable = [
        'master_checklist_id',
        'peepo',
        'pertanyaan',
        'level',
        'bobot_hasil_1',
        'bobot_hasil_2',
        'risk_default',
        'keterangan_default',
        'sort_order',
    ];

    protected $casts = [
        'bobot_hasil_1' => 'decimal:2',
        'bobot_hasil_2' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(OaseMasterChecklist::class, 'master_checklist_id');
    }

    public function peepoEnum(): OasePeepoCategory
    {
        return OasePeepoCategory::from($this->peepo);
    }

    public function levelEnum(): OaseFindingRisk
    {
        return OaseFindingRisk::from($this->level);
    }
}
