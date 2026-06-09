<?php

namespace App\Services\Aed;

use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Models\User;
use App\Services\CsvImport\Importer;
use RuntimeException;

class AedAuditImporter implements Importer
{
    /**
     * @return array<string, string>
     */
    public function columnMap(): array
    {
        return [
            'device_serial' => 'device_serial',
            'audit_date' => 'audit_date',
            'next_audit_date' => 'next_audit_date',
            'auditor_email' => 'auditor_email',
            'joules_test_result' => 'joules_test_result',
            'notes' => 'notes',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'device_serial' => ['required', 'string', 'max:100'],
            'audit_date' => ['required', 'date'],
            'next_audit_date' => ['nullable', 'date'],
            'auditor_email' => ['nullable', 'email', 'max:255'],
            'joules_test_result' => ['nullable', 'string', 'max:50'],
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
        $device = AedDevice::query()->where('serial', $data['device_serial'])->first();

        if ($device === null) {
            throw new RuntimeException("AED device with serial '{$data['device_serial']}' not found.");
        }

        $auditorId = null;

        if (! empty($data['auditor_email'])) {
            $auditor = User::query()->where('email', $data['auditor_email'])->first();

            if ($auditor === null) {
                throw new RuntimeException("Auditor with email '{$data['auditor_email']}' not found.");
            }

            $auditorId = $auditor->id;
        }

        AedAudit::create([
            'aed_device_id' => $device->id,
            'auditor_user_id' => $auditorId,
            'audit_date' => $data['audit_date'],
            'next_audit_date' => $data['next_audit_date'] ?? null,
            'joules_test_result' => $data['joules_test_result'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
