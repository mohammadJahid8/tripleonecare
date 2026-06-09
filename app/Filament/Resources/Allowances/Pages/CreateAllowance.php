<?php

namespace App\Filament\Resources\Allowances\Pages;

use App\Enums\AllowanceSubmissionStatus;
use App\Filament\Resources\Allowances\AllowanceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAllowance extends CreateRecord
{
    protected static string $resource = AllowanceResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = AllowanceSubmissionStatus::Draft->value;

        return $data;
    }
}
