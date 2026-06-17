<?php

namespace App\Filament\Resources\AedAudits\Tables;

use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Support\AedAuditReport;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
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
                TextColumn::make('device.customerLocation.name')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('audit_date')->label('Tested')->date()->sortable(),
                TextColumn::make('overall_test_result')->label('Result')->badge()->placeholder('—'),
                TextColumn::make('auditor.name')->label('Technician')->toggleable(),
                TextColumn::make('billed_at')
                    ->label('Billing')
                    ->badge()
                    ->state(fn ($record): string => $record->billed_at === null ? 'To bill' : 'Billed')
                    ->color(fn ($record): string => $record->billed_at === null ? 'warning' : 'success'),
                TextColumn::make('next_audit_date')->label('Next due')->date()->placeholder('—')->sortable(),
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
                Filter::make('pending_billing')
                    ->label('Pending billing')
                    ->query(fn (Builder $query) => $query->whereNull('billed_at')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('downloadPdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (AedAudit $record) => AedAuditReport::download($record)),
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
