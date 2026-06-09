<?php

namespace App\Filament\Resources\KitTypes\Pages;

use App\Filament\Resources\KitTypes\KitTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKitType extends EditRecord
{
    protected static string $resource = KitTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
