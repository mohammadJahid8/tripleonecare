<?php

namespace App\Filament\Resources\Timesheets\Pages;

use App\Enums\TimesheetStatus;
use App\Filament\Resources\Timesheets\TimesheetResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewTimesheet extends ViewRecord
{
    protected static string $resource = TimesheetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('approve')
                ->label('Approve')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (): bool => $this->record->status === TimesheetStatus::Submitted && TimesheetResource::canReview($this->record))
                ->requiresConfirmation()
                ->action(function (): void {
                    $this->record->update([
                        'status' => TimesheetStatus::Approved,
                        'reviewed_by' => auth()->id(),
                        'reviewed_at' => now(),
                    ]);
                    Notification::make()->title('Timesheet approved')->success()->send();
                }),
            Action::make('reject')
                ->label('Reject')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (): bool => $this->record->status === TimesheetStatus::Submitted && TimesheetResource::canReview($this->record))
                ->schema([
                    Textarea::make('review_comment')->label('Reason')->required()->rows(3),
                ])
                ->action(function (array $data): void {
                    $this->record->update([
                        'status' => TimesheetStatus::Rejected,
                        'reviewed_by' => auth()->id(),
                        'reviewed_at' => now(),
                        'review_comment' => $data['review_comment'],
                    ]);
                    Notification::make()->title('Timesheet rejected')->warning()->send();
                }),
        ];
    }
}
