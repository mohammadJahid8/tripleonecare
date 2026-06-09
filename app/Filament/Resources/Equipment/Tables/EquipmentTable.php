<?php

namespace App\Filament\Resources\Equipment\Tables;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('serial_number')
                    ->label('Serial')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('assignee.name')
                    ->label('Assigned to')
                    ->placeholder('Unassigned')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('value')
                    ->label('Value')
                    ->money('NZD')
                    ->sortable(['value_cents'])
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('cost')
                    ->label('Purchase cost')
                    ->money('NZD')
                    ->sortable(['cost_cents'])
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(EquipmentStatus::class)
                    ->multiple(),
                SelectFilter::make('assignee')
                    ->relationship('assignee', 'name')
                    ->preload()
                    ->searchable(),
                SelectFilter::make('type')
                    ->options(fn () => Equipment::query()
                        ->distinct()
                        ->orderBy('type')
                        ->pluck('type', 'type')
                        ->all()),
            ])
            ->headerActions([
                self::exportCsvAction(),
            ])
            ->recordActions([
                self::assignAction(),
                self::unassignAction(),
                self::retireAction(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('serial_number');
    }

    protected static function assignAction(): Action
    {
        return Action::make('assign')
            ->label('Assign')
            ->icon(Heroicon::OutlinedArrowRightCircle)
            ->color('primary')
            ->visible(fn (Equipment $record): bool => $record->status !== EquipmentStatus::Retired)
            ->schema([
                Select::make('assigned_to')
                    ->label('Assignee')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
            ])
            ->fillForm(fn (Equipment $record): array => ['assigned_to' => $record->assigned_to])
            ->action(function (array $data, Equipment $record): void {
                $record->update([
                    'assigned_to' => $data['assigned_to'],
                    'status' => EquipmentStatus::Assigned,
                ]);

                Notification::make()
                    ->title('Equipment assigned')
                    ->success()
                    ->send();
            });
    }

    protected static function unassignAction(): Action
    {
        return Action::make('unassign')
            ->label('Unassign')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->requiresConfirmation()
            ->visible(fn (Equipment $record): bool => $record->status === EquipmentStatus::Assigned)
            ->action(function (Equipment $record): void {
                $record->update([
                    'assigned_to' => null,
                    'status' => EquipmentStatus::Available,
                ]);

                Notification::make()
                    ->title('Equipment unassigned')
                    ->success()
                    ->send();
            });
    }

    protected static function retireAction(): Action
    {
        return Action::make('retire')
            ->label('Retire')
            ->icon(Heroicon::OutlinedArchiveBoxXMark)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Retire equipment')
            ->modalDescription('Retired equipment cannot be reassigned without first being un-retired.')
            ->visible(fn (Equipment $record): bool => $record->status !== EquipmentStatus::Retired)
            ->action(function (Equipment $record): void {
                $record->update([
                    'assigned_to' => null,
                    'status' => EquipmentStatus::Retired,
                ]);

                Notification::make()
                    ->title('Equipment retired')
                    ->success()
                    ->send();
            });
    }

    protected static function exportCsvAction(): Action
    {
        return Action::make('exportCsv')
            ->label('Export CSV')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(function ($livewire): StreamedResponse {
                $records = $livewire->getFilteredTableQuery()
                    ->with('assignee:id,name')
                    ->get();

                $filename = 'equipment-'.now()->format('Y-m-d').'.csv';

                return response()->streamDownload(function () use ($records): void {
                    $handle = fopen('php://output', 'wb');

                    fputcsv($handle, ['Serial', 'Type', 'Status', 'Assigned to', 'Location', 'Notes', 'Updated at']);

                    foreach ($records as $row) {
                        fputcsv($handle, [
                            $row->serial_number,
                            $row->type,
                            $row->status->getLabel(),
                            $row->assignee?->name,
                            $row->location,
                            $row->notes,
                            $row->updated_at?->toDateTimeString(),
                        ]);
                    }

                    fclose($handle);
                }, $filename, ['Content-Type' => 'text/csv']);
            });
    }
}
