<?php

namespace App\Filament\Hr\Resources\CandidateTypeHrs\Pages;

use App\Filament\Hr\Resources\CandidateTypeHrs\CandidateTypeHrResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCandidateTypeHrs extends ManageRecords
{
    protected static string $resource = CandidateTypeHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
