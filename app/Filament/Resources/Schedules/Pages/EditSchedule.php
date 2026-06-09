<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Authorization\CanonicalPermissions;
use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Schedules\ScheduleResource;
use App\Models\Schedule;
use App\Notifications\SchedulePublished;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class EditSchedule extends EditRecord
{
    use RedirectsToList;

    protected static string $resource = ScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('Publish')
                ->color('success')
                ->icon(Heroicon::PaperAirplane)
                ->requiresConfirmation()
                ->modalHeading('Publish schedule?')
                ->modalDescription('Affected users will be notified by email and in-app notification.')
                ->visible(fn (Schedule $record): bool => ! $record->isPublished())
                ->authorize(fn (): bool => (bool) auth()->user()?->can(CanonicalPermissions::PUBLISH_SCHEDULE))
                ->action(function (Schedule $record): void {
                    $record->forceFill(['published_at' => now()])->save();

                    NotificationFacade::send(
                        $record->affectedUsers(),
                        new SchedulePublished($record),
                    );

                    Notification::make()
                        ->title('Schedule published')
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
        ];
    }
}
