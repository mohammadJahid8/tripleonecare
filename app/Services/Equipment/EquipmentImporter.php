<?php

namespace App\Services\Equipment;

use App\Models\Equipment;
use App\Services\CsvImport\Importer;

class EquipmentImporter implements Importer
{
    /**
     * @return array<string, string>
     */
    public function columnMap(): array
    {
        return [
            'serial_number' => 'serial_number',
            'type' => 'type',
            'status' => 'status',
            'cost' => 'cost',
            'value' => 'value',
            'location' => 'location',
            'notes' => 'notes',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'serial_number' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', 'max:100'],
            'status' => ['nullable', 'in:available,assigned,retired'],
            'cost' => ['nullable', 'numeric'],
            'value' => ['nullable', 'numeric'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function handleRow(array $data): void
    {
        $attributes = [
            'type' => $data['type'],
            'status' => $data['status'] ?? 'available',
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];

        if (array_key_exists('cost', $data) && $data['cost'] !== null && $data['cost'] !== '') {
            $attributes['cost_cents'] = (int) round((float) $data['cost'] * 100);
        }

        if (array_key_exists('value', $data) && $data['value'] !== null && $data['value'] !== '') {
            $attributes['value_cents'] = (int) round((float) $data['value'] * 100);
        }

        Equipment::firstOrCreate(
            ['serial_number' => $data['serial_number']],
            $attributes,
        );
    }
}
