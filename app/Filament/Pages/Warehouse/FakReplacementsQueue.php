<?php

namespace App\Filament\Pages\Warehouse;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\CustomerLocation;
use App\Models\KitAuditItem;
use App\Models\KitType;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use UnitEnum;

class FakReplacementsQueue extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.warehouse.fak-replacements-queue';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Warehouse Queue';

    protected static ?string $title = 'FAK Warehouse Replacement Queue';

    use HasShieldVisibility;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                KitAuditItem::query()
                    ->pendingWarehouseReplacement()
                    ->with(['audit.kitInstance.customerLocation', 'audit.kitInstance.kitType'])
            )
            ->headerActions([
                ExportAction::make()
                    ->label('Export CSV')
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename('fak-warehouse-queue-'.now()->format('Y-m-d')),
                    ]),
            ])
            ->columns([
                TextColumn::make('audit.kitInstance.customerLocation.name')
                    ->label('Location')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('audit.kitInstance.kitType.name')
                    ->label('Kit type')
                    ->placeholder('—'),
                TextColumn::make('audit.audit_date')
                    ->label('Audit date')
                    ->date()
                    ->sortable(),
                TextColumn::make('item_name')
                    ->searchable(),
                TextColumn::make('required_qty')
                    ->label('Required')
                    ->alignCenter(),
                TextColumn::make('qty_found')
                    ->label('Order')
                    ->alignCenter(),
                TextColumn::make('warehouse_qty')
                    ->label('To order')
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('customer_location_id')
                    ->label('Location')
                    ->options(fn () => CustomerLocation::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $v) => $q->whereHas('audit.kitInstance', fn (Builder $i) => $i->where('customer_location_id', $v)),
                    )),
                SelectFilter::make('kit_type_id')
                    ->label('Kit type')
                    ->options(fn () => KitType::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $v) => $q->whereHas('audit.kitInstance', fn (Builder $i) => $i->where('kit_type_id', $v)),
                    )),
                Filter::make('audit_date_range')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereHas('audit', fn (Builder $a) => $a->whereDate('audit_date', '>=', $date)))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereHas('audit', fn (Builder $a) => $a->whereDate('audit_date', '<=', $date)));
                    }),
            ])
            ->recordActions([
                Action::make('markFulfilled')
                    ->label('Mark fulfilled')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Marks this item as fulfilled by the warehouse. This removes it from the queue.')
                    ->action(fn (KitAuditItem $record) => $record->update(['fulfilled_at' => now()])),
            ])
            ->defaultSort('created_at', 'asc')
            ->emptyStateHeading('No pending warehouse replacements')
            ->emptyStateDescription('All warehouse-replacement items have been fulfilled.');
    }

    /**
     * Page-level form (none — table only).
     */
    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }
}
