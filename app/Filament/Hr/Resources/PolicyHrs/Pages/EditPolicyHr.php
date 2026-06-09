<?php

namespace App\Filament\Hr\Resources\PolicyHrs\Pages;

use App\Filament\Hr\Resources\PolicyHrs\PolicyHrResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPolicyHr extends EditRecord
{
    protected static string $resource = PolicyHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
