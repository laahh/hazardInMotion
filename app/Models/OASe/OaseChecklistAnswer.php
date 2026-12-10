<?php

declare(strict_types=1);

namespace App\Models\OASe;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OaseChecklistAnswer extends Model
{
    protected $table = 'oase_checklist_answers';

    protected $fillable = [
        'event_id',
        'master_checklist_item_id',
        'level',
        'hasil_1',
        'hasil_2',
        'risk',
        'keterangan_gap',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(OaseEvent::class, 'event_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OaseMasterChecklistItem::class, 'master_checklist_item_id');
    }
}
