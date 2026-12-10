<?php

declare(strict_types=1);

namespace App\Models\OASe;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OaseMasterChecklist extends Model
{
    protected $table = 'oase_master_checklists';

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OaseMasterChecklistItem::class, 'master_checklist_id')->orderBy('sort_order');
    }
}
