<?php

namespace App\Filament\Resources\AedDevices\Tables;

use App\Models\AedDevice;
use App\Models\CustomerLocation;
use App\Models\Region;
use App\Support\ExpiryColor;
use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class AedDevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->headerActions([
                ExportAction::make()
                    ->label('Export CSV')
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename('aed-devices-'.now()->format('Y-m-d')),
                    ]),
            ])
            ->columns([
                TextColumn::make('serial')->searchable()->sortable(),
                TextColumn::make('manufacturer')->searchable()->toggleable(),
                TextColumn::make('model')->searchable()->toggleable(),
                TextColumn::make('customerLocation.name')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('region.name')->label('Region')->placeholder('—')->toggleable(),
                TextColumn::make('last_audit')
                    ->label('Last audit')
                    ->date()
                    ->placeholder('—')
                    ->state(fn (AedDevice $record) => $record->aedAudits()->latest('audit_date')->value('audit_date')),
                TextColumn::make('next_audit')
                    ->label('Next audit')
                    ->placeholder('—')
                    ->state(fn (AedDevice $record) => $record->aedAudits()->latest('audit_date')->value('next_audit_date'))
                    ->badge()
                    ->color(fn ($state): string => ExpiryColor::forDate($state ? Carbon::parse($state) : null))
                    ->formatStateUsing(fn ($state): string => ExpiryColor::forDateLabel($state ? Carbon::parse($state) : null)),
            ])
            ->filters([
                SelectFilter::make('manufacturer')
                    ->options(fn () => AedDevice::query()
                        ->whereNotNull('manufacturer')
                        ->distinct()
                        ->orderBy('manufacturer')
                        ->pluck('manufacturer', 'manufacturer')
                        ->all()),
                SelectFilter::make('region_id')
                    ->label('Region')
                    ->options(fn () => Region::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('customer_location_id')
                    ->label('Location')
                    ->options(fn () => CustomerLocation::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('serial');
    }
}
