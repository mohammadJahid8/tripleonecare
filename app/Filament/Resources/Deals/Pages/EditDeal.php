<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Deals\DealResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditDeal extends EditRecord
{
    use RedirectsToList;

    protected static string $resource = DealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
