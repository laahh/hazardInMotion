<?php

declare(strict_types=1);

namespace App\Http\Requests\PncMonitoring;

use Illuminate\Foundation\Http\FormRequest;

final class PncMonitoringInventoryCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['nullable', 'string', 'max:30'],

            'tools' => ['nullable', 'array'],
            'tools.*.tool_master_id' => ['nullable', 'integer', 'exists:pnc_monitoring_inventory_tool_master,tool_master_id'],
            'tools.*.quantity' => ['nullable', 'integer', 'min:1'],
            'tools.*.inspector_pengguna_id' => ['nullable', 'integer', 'exists:pnc_monitoring_inspeksi_pengguna,id'],
        ];
    }

    /**
     * @return array{name: string, type: ?string}
     */
    public function corePayload(): array
    {
        $data = $this->validated();

        return [
            'name' => trim((string) $data['name']),
            'type' => $this->blankToNull($data['type'] ?? null),
        ];
    }

    /**
     * @return list<array{tool_master_id:int,quantity:int,inspector_pengguna_id:?int}>
     */
    public function toolsPayload(): array
    {
        $rows = [];
        foreach ((array) $this->input('tools', []) as $row) {
            $toolMasterId = (int) ($row['tool_master_id'] ?? 0);
            if ($toolMasterId <= 0) {
                continue;
            }
            $inspectorId = (int) ($row['inspector_pengguna_id'] ?? 0);
            $rows[] = [
                'tool_master_id' => $toolMasterId,
                'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                'inspector_pengguna_id' => $inspectorId > 0 ? $inspectorId : null,
            ];
        }

        return $rows;
    }

    private function blankToNull(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
