<?php

namespace App\Filament\Resources\TicketCategories\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\TicketCategories\TicketCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTicketCategory extends EditRecord
{
    use RedirectsToList;

    protected static string $resource = TicketCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
