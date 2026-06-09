<?php

namespace App\Filament\Hr\Resources\CandidatePositionHrs\Pages;

use App\Filament\Hr\Resources\CandidatePositionHrs\CandidatePositionHrResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCandidatePositionHrs extends ManageRecords
{
    protected static string $resource = CandidatePositionHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
