<?php

namespace App\Filament\Pages\Warehouse;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\AedConsumable;
use App\Models\CustomerLocation;
use App\Support\ExpiryColor;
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

class AedConsumablesQueue extends Page implements HasTable
{
    use HasShieldVisibility;
    use InteractsWithTable;

    protected string $view = 'filament.pages.warehouse.aed-consumables-queue';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'AED Consumables Queue';

    protected static ?string $title = 'AED Consumables — Expiring & Replacement Queue';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AedConsumable::query()
                    ->current()
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<=', now()->addDays(60)->toDateString())
                    ->with(['device.customerLocation', 'device.region'])
            )
            ->headerActions([
                ExportAction::make()
                    ->label('Export CSV')
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename('aed-consumables-queue-'.now()->format('Y-m-d')),
                    ]),
            ])
            ->columns([
                TextColumn::make('device.customerLocation.name')
                    ->label('Location')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('device.manufacturer')
                    ->label('AED')
                    ->formatStateUsing(fn (AedConsumable $record) => trim(
                        ($record->device?->manufacturer ?? '').' '.($record->device?->model ?? '')
                    ) ?: '—')
                    ->searchable(['manufacturer', 'model']),
                TextColumn::make('device.serial')
                    ->label('Serial')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('kind')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextColumn::make('expiry_date')
                    ->label('Expires')
                    ->date()
                    ->sortable()
                    ->color(fn (AedConsumable $record) => match (ExpiryColor::forDate($record->expiry_date)) {
                        'danger' => 'danger',
                        'warning' => 'warning',
                        'success' => 'success',
                        default => 'gray',
                    })
                    ->description(fn (AedConsumable $record) => ExpiryColor::forDateLabel($record->expiry_date)),
                TextColumn::make('serial')
                    ->label('Consumable serial')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->options([
                        'pads' => 'Pads',
                        'battery' => 'Battery',
                    ]),
                SelectFilter::make('customer_location_id')
                    ->label('Location')
                    ->options(fn () => CustomerLocation::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $v) => $q->whereHas('device', fn (Builder $d) => $d->where('customer_location_id', $v)),
                    )),
                Filter::make('expiry_window')
                    ->schema([
                        DatePicker::make('from')->label('Expiring from'),
                        DatePicker::make('until')->label('Expiring until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('expiry_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('expiry_date', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('markReplaced')
                    ->label('Mark replaced')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Marks this consumable as replaced. It will drop out of the queue. Add a fresh consumable record from the AED Device view.')
                    ->action(fn (AedConsumable $record) => $record->update(['replaced_at' => now()])),
            ])
            ->defaultSort('expiry_date', 'asc')
            ->emptyStateHeading('No AED consumables due')
            ->emptyStateDescription('Nothing expires in the next 60 days.');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }
}
