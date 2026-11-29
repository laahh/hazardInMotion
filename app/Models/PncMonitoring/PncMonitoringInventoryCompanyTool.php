<?php

declare(strict_types=1);

namespace App\Models\PncMonitoring;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PncMonitoringInventoryCompanyTool extends Model
{
    protected $table = 'pnc_monitoring_inventory_company_tools';

    protected $primaryKey = 'company_tool_id';

    protected $fillable = [
        'company_id',
        'tool_master_id',
        'quantity',
        'inspector_name',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(PncMonitoringInventoryCompany::class, 'company_id', 'company_id');
    }

    public function toolMaster(): BelongsTo
    {
        return $this->belongsTo(PncMonitoringInventoryToolMaster::class, 'tool_master_id', 'tool_master_id');
    }
}
