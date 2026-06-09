<?php

namespace App\Filament\Resources\KitInstances\Tables;

use App\Models\CustomerLocation;
use App\Models\KitInstance;
use App\Models\KitType;
use App\Models\Region;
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

class KitInstancesTable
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
                            ->withFilename('kit-instances-'.now()->format('Y-m-d')),
                    ]),
            ])
            ->columns([
                TextColumn::make('name')->label('Kit name')->searchable()->placeholder('—'),
                TextColumn::make('kitType.name')->label('Kit type')->searchable()->sortable(),
                TextColumn::make('customerLocation.name')->label('Location')->searchable()->placeholder('—'),
                TextColumn::make('region.name')->label('Region')->placeholder('—')->toggleable(),
                TextColumn::make('serial')->searchable()->placeholder('—'),
                TextColumn::make('last_audit')
                    ->label('Last audit')
                    ->date()
                    ->placeholder('—')
                    ->state(fn (KitInstance $record) => $record->kitAudits()->latest('audit_date')->value('audit_date')),
                TextColumn::make('next_audit')
                    ->label('Next audit')
                    ->date()
                    ->placeholder('—')
                    ->state(fn (KitInstance $record) => $record->kitAudits()->latest('audit_date')->value('next_audit_date')),
            ])
            ->filters([
                SelectFilter::make('kit_type_id')
                    ->label('Kit type')
                    ->options(fn () => KitType::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable(),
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
            ->defaultSort('created_at', 'desc');
    }
}
