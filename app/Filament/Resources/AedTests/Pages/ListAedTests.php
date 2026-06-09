<?php

namespace App\Filament\Resources\AedTests\Pages;

use App\Filament\Resources\AedTests\AedTestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAedTests extends ListRecords
{
    protected static string $resource = AedTestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
