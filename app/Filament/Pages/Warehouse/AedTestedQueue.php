<?php

namespace App\Filament\Pages\Warehouse;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\AedAudit;
use App\Models\CustomerLocation;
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

class AedTestedQueue extends Page implements HasTable
{
    use HasShieldVisibility;
    use InteractsWithTable;

    protected string $view = 'filament.pages.warehouse.aed-tested-queue';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'AED Billing Queue';

    protected static ?string $title = 'AED Tested — Billing Queue';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AedAudit::query()
                    ->pendingBilling()
                    ->with(['device.customerLocation', 'auditor'])
            )
            ->headerActions([
                ExportAction::make()
                    ->label('Export CSV')
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename('aed-tested-billing-'.now()->format('Y-m-d')),
                    ]),
            ])
            ->columns([
                TextColumn::make('device.customerLocation.name')
                    ->label('Location')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('device.serial')
                    ->label('AED serial')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('audit_date')
                    ->label('Date tested')
                    ->date()
                    ->sortable(),
                TextColumn::make('auditor.name')
                    ->label('Tested by')
                    ->placeholder('—'),
                TextColumn::make('overall_test_result')
                    ->label('Result')
                    ->badge()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('customer_location_id')
                    ->label('Location')
                    ->options(fn () => CustomerLocation::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $v) => $q->whereHas('device', fn (Builder $d) => $d->where('customer_location_id', $v)),
                    )),
                Filter::make('tested_window')
                    ->schema([
                        DatePicker::make('from')->label('Tested from'),
                        DatePicker::make('until')->label('Tested until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('audit_date', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('audit_date', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('markBilled')
                    ->label('Mark billed')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Marks this AED test as billed to the client. It will drop out of the queue.')
                    ->action(fn (AedAudit $record) => $record->update(['billed_at' => now()])),
            ])
            ->defaultSort('audit_date', 'asc')
            ->emptyStateHeading('Nothing to bill')
            ->emptyStateDescription('Every completed AED test has been billed.');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }
}
