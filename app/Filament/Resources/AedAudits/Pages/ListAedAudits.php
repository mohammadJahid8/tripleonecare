<?php

namespace App\Filament\Resources\AedAudits\Pages;

use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Services\Aed\AedAuditImporter;
use App\Services\CsvImport\CsvImportPipeline;
use App\Services\CsvImport\MissingHeaderException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ListAedAudits extends ListRecords
{
    protected static string $resource = AedAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            self::importCsvAction(),
        ];
    }

    protected static function importCsvAction(): Action
    {
        return Action::make('importCsv')
            ->label('Import CSV')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->schema([
                FileUpload::make('csv')
                    ->label('AED audits CSV')
                    ->required()
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv'])
                    ->disk('local')
                    ->directory('imports/aed-audits')
                    ->visibility('private')
                    ->helperText('Headers: device_serial, audit_date, next_audit_date, auditor_email, joules_test_result, notes'),
            ])
            ->action(function (array $data): void {
                $relativePath = $data['csv'];
                $absolutePath = Storage::disk('local')->path($relativePath);

                try {
                    $result = (new CsvImportPipeline)->run($absolutePath, new AedAuditImporter);
                } catch (MissingHeaderException $e) {
                    Notification::make()
                        ->title('Import failed')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();

                    return;
                } finally {
                    Storage::disk('local')->delete($relativePath);
                }

                Notification::make()
                    ->title('AED audit import finished')
                    ->body("Imported: {$result->successCount}. Errors: {$result->errorCount}.")
                    ->color($result->errorCount > 0 ? 'warning' : 'success')
                    ->send();
            });
    }
}
