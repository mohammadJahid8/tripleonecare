<?php

namespace App\Filament\Hr\Resources\CandidateHrs\Pages;

use App\Filament\Hr\Resources\CandidateHrs\CandidateHrResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCandidateHr extends EditRecord
{
    protected static string $resource = CandidateHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
