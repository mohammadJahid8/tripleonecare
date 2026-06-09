<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Tickets\TicketResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTicket extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = TicketResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['requester_id'] = auth()->id();

        return $data;
    }
}
