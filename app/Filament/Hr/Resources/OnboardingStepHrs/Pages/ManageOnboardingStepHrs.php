<?php

namespace App\Filament\Hr\Resources\OnboardingStepHrs\Pages;

use App\Filament\Hr\Resources\OnboardingStepHrs\OnboardingStepHrResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOnboardingStepHrs extends ManageRecords
{
    protected static string $resource = OnboardingStepHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
