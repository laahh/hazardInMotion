<?php

declare(strict_types=1);

namespace App\Models\OASe;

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
        'sort_order',
    ];

    protected $casts = [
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
}
