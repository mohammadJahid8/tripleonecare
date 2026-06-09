<?php

namespace App\Filament\Hr\Resources\CandidateSourceHrs\Pages;

use App\Filament\Hr\Resources\CandidateSourceHrs\CandidateSourceHrResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCandidateSourceHrs extends ManageRecords
{
    protected static string $resource = CandidateSourceHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
