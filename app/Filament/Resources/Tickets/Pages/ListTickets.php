<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $userId = auth()->id();

        $tabs = [
            'inbox' => Tab::make('Inbox')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('assignee_id', $userId)),
            'my_requests' => Tab::make('My requests')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('requester_id', $userId)),
        ];

        $user = auth()->user();
        if ($user instanceof User && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT])) {
            $tabs['all'] = Tab::make('All');
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'inbox';
    }
}
