<?php

namespace App\Filament\Hr\Resources\CandidateHrs\Pages;

use App\Filament\Hr\Resources\CandidateHrs\CandidateHrResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCandidateHr extends ViewRecord
{
    protected static string $resource = CandidateHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
