<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Authorization\CanonicalRoles;
use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->assignToMeAction(),
            $this->markResolvedAction(),
            $this->reopenAction(),
            $this->changeStatusAction(),
            EditAction::make(),
        ];
    }

    protected function assignToMeAction(): Action
    {
        return Action::make('assignToMe')
            ->label('Assign to me')
            ->icon(Heroicon::OutlinedUserPlus)
            ->color('primary')
            ->visible(function (Ticket $record): bool {
                $user = auth()->user();

                return $record->status->isOpen()
                    && $record->assignee_id !== auth()->id()
                    && $user instanceof User
                    && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
            })
            ->action(function (Ticket $record): void {
                $record->update(['assignee_id' => auth()->id()]);
                Notification::make()->title('Ticket assigned to you')->success()->send();
            });
    }

    protected function markResolvedAction(): Action
    {
        return Action::make('markResolved')
            ->label('Mark resolved')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Ticket $record): bool => $record->status->isOpen())
            ->action(function (Ticket $record): void {
                $record->update(['status' => TicketStatus::Resolved]);
                Notification::make()->title('Ticket resolved')->success()->send();
            });
    }

    protected function reopenAction(): Action
    {
        return Action::make('reopen')
            ->label('Reopen')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->visible(fn (Ticket $record): bool => $record->status->isClosed())
            ->action(function (Ticket $record): void {
                $record->update([
                    'status' => TicketStatus::InProgress,
                    'resolved_at' => null,
                    'closed_at' => null,
                ]);
                Notification::make()->title('Ticket reopened')->success()->send();
            });
    }

    protected function changeStatusAction(): Action
    {
        return Action::make('changeStatus')
            ->label('Change status')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray')
            ->visible(function (): bool {
                $user = auth()->user();

                return $user instanceof User && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
            })
            ->schema([
                Select::make('status')
                    ->options(TicketStatus::class)
                    ->required(),
            ])
            ->fillForm(fn (Ticket $record): array => ['status' => $record->status->value])
            ->action(function (array $data, Ticket $record): void {
                $record->update(['status' => TicketStatus::from($data['status'])]);
                Notification::make()->title('Status updated')->success()->send();
            });
    }
}
