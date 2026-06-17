<?php

namespace App\Filament\Resources\Timesheets\Pages;

use App\Enums\TimesheetStatus;
use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Support\TimesheetSubmissionMailer;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTimesheet extends EditRecord
{
    protected static string $resource = TimesheetResource::class;

    public string $targetStatus = TimesheetStatus::Draft->value;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('saveDraft')
                ->label('Save draft')
                ->action(fn () => $this->saveWithStatus(TimesheetStatus::Draft->value)),
            Action::make('submitForApproval')
                ->label('Submit for approval')
                ->color('primary')
                ->action(fn () => $this->saveWithStatus(TimesheetStatus::Submitted->value)),
            $this->getCancelFormAction(),
        ];
    }

    public function saveWithStatus(string $status): void
    {
        $this->targetStatus = $status;
        $this->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['status'] = $this->targetStatus;

        if ($this->targetStatus === TimesheetStatus::Submitted->value) {
            $data['submitted_at'] = now();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->record->status === TimesheetStatus::Submitted) {
            TimesheetSubmissionMailer::notifyManager($this->record);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
