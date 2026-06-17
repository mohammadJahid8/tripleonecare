<?php

namespace App\Filament\Resources\Timesheets\Pages;

use App\Enums\TimesheetStatus;
use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Support\TimesheetSubmissionMailer;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateTimesheet extends CreateRecord
{
    protected static string $resource = TimesheetResource::class;

    public string $targetStatus = TimesheetStatus::Draft->value;

    protected function getFormActions(): array
    {
        return [
            Action::make('saveDraft')
                ->label('Save as draft')
                ->action(fn () => $this->createWithStatus(TimesheetStatus::Draft->value)),
            Action::make('submitForApproval')
                ->label('Submit for approval')
                ->color('primary')
                ->action(fn () => $this->createWithStatus(TimesheetStatus::Submitted->value)),
            $this->getCancelFormAction(),
        ];
    }

    public function createWithStatus(string $status): void
    {
        $this->targetStatus = $status;
        $this->create();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = TimesheetResource::isSiteAdmin()
            ? ($data['user_id'] ?? auth()->id())
            : auth()->id();
        $data['status'] = $this->targetStatus;
        $data['submitted_at'] = $this->targetStatus === TimesheetStatus::Submitted->value ? now() : null;

        return $data;
    }

    protected function afterCreate(): void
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
