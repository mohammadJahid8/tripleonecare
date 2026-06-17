<?php

namespace App\Filament\Resources\KitAudits\Tables;

use App\Filament\Support\AuditPdfDownload;
use App\Models\KitAudit;
use App\Models\KitType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class KitAuditsTable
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
                            ->withFilename('kit-audits-'.now()->format('Y-m-d')),
                    ]),
            ])
            ->columns([
                TextColumn::make('kitInstance.kitType.name')
                    ->label('Kit type')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kitInstance.customerLocation.name')
                    ->label('Location')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('audit_date')->date()->sortable(),
                TextColumn::make('warehouse_items_count')
                    ->label('Warehouse items')
                    ->badge()
                    ->color(fn (?int $state): string => ($state ?? 0) > 0 ? 'warning' : 'gray')
                    ->state(fn (KitAudit $record): int => $record->items()->where('action', 'requires_warehouse_replacement')->count()),
                TextColumn::make('auditor.name')->label('Auditor')->placeholder('—')->toggleable(),
                TextColumn::make('next_audit_date')->date()->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('kit_type_id')
                    ->label('Kit type')
                    ->options(fn () => KitType::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $value) => $q->whereHas('kitInstance', fn (Builder $k) => $k->where('kit_type_id', $value)),
                    )),
                Filter::make('audit_date_range')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('audit_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('audit_date', '<=', $date));
                    }),
                Filter::make('has_warehouse_items')
                    ->label('Has warehouse-replacement items')
                    ->query(fn (Builder $query) => $query
                        ->whereHas('items', fn (Builder $q) => $q->where('action', 'requires_warehouse_replacement'))),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                AuditPdfDownload::make(
                    'pdf.fak.audit',
                    fn (KitAudit $record): array => [
                        'audit' => $record->loadMissing('items', 'auditor', 'kitInstance.kitType', 'kitInstance.customerLocation.contact', 'kitInstance.region'),
                        'instance' => $record->kitInstance,
                    ],
                    fn (KitAudit $record): string => "fak-audit-{$record->id}.pdf",
                ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('audit_date', 'desc');
    }
}
