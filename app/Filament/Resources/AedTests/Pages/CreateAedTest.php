<?php

namespace App\Filament\Resources\AedTests\Pages;

use App\Filament\Resources\AedTests\AedTestResource;
use App\Mail\AedTestReportMail;
use App\Models\AedTest;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Mail;

class CreateAedTest extends CreateRecord
{
    protected static string $resource = AedTestResource::class;

    protected function afterCreate(): void
    {
        /** @var AedTest $record */
        $record = $this->record;

        $warehouse = config('toc.warehouse_email');

        if ($warehouse) {
            try {
                Mail::to($warehouse)->send(new AedTestReportMail($record));
            } catch (\Throwable $e) {
                Notification::make()
                    ->title('Saved, but warehouse email could not be sent')
                    ->body($e->getMessage())
                    ->warning()
                    ->send();
            }
        }
    }
}
