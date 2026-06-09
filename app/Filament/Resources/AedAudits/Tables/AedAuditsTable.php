<?php

namespace App\Filament\Resources\AedAudits\Tables;

use App\Models\AedDevice;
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

class AedAuditsTable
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
                            ->withFilename('aed-audits-'.now()->format('Y-m-d')),
                    ]),
            ])
            ->columns([
                TextColumn::make('device.serial')->label('Device serial')->searchable()->sortable(),
                TextColumn::make('audit_date')->date()->sortable(),
                TextColumn::make('joules_test_result')
                    ->label('Joules')
                    ->badge()
                    ->color(function (?string $state): string {
                        if ($state === null || $state === '') {
                            return 'gray';
                        }
                        $upper = strtoupper($state);
                        if ($upper === 'FAIL') {
                            return 'danger';
                        }

                        return 'success';
                    })
                    ->placeholder('—'),
                TextColumn::make('auditor.name')->label('Auditor')->toggleable(),
                TextColumn::make('next_audit_date')->date()->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('aed_device_id')
                    ->label('Device')
                    ->options(fn () => AedDevice::query()->orderBy('serial')->pluck('serial', 'id'))
                    ->searchable(),
                SelectFilter::make('joules_test_result')
                    ->options(fn () => collect(['PASS', 'FAIL'])->mapWithKeys(fn ($v) => [$v => $v])->all()),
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
                Filter::make('due_in_30_days')
                    ->label('Due in next 30 days')
                    ->query(fn (Builder $query) => $query
                        ->whereDate('next_audit_date', '<=', now()->addDays(30)->toDateString())
                        ->whereDate('next_audit_date', '>=', now()->toDateString())),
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
            ->defaultSort('audit_date', 'desc');
    }
}
