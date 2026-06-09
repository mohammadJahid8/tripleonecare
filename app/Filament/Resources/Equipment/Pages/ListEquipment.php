<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Filament\Resources\Equipment\EquipmentResource;
use App\Services\CsvImport\CsvImportPipeline;
use App\Services\CsvImport\MissingHeaderException;
use App\Services\Equipment\EquipmentImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ListEquipment extends ListRecords
{
    protected static string $resource = EquipmentResource::class;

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
                    ->label('Equipment CSV')
                    ->required()
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv'])
                    ->disk('local')
                    ->directory('imports/equipment')
                    ->visibility('private')
                    ->helperText('Headers: serial_number, type, status, cost, value, location, notes'),
            ])
            ->action(function (array $data): void {
                $relativePath = $data['csv'];
                $absolutePath = Storage::disk('local')->path($relativePath);

                try {
                    $result = (new CsvImportPipeline)->run($absolutePath, new EquipmentImporter);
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
                    ->title('Equipment import finished')
                    ->body("Imported: {$result->successCount}. Errors: {$result->errorCount}.")
                    ->color($result->errorCount > 0 ? 'warning' : 'success')
                    ->send();
            });
    }
}
