<?php

namespace App\Filament\Resources\VehicleChecksheets\Tables;

use App\Models\Vehicle;
use App\Models\VehicleChecksheet;
use App\Services\FormPdfService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleChecksheetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('checked_at')->date()->sortable(),
                TextColumn::make('vehicle.registration')->label('Vehicle')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Driver')->searchable()->toggleable(),
                TextColumn::make('odometer_km')->label('Odometer')->numeric()->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('vehicle_id')
                    ->label('Vehicle')
                    ->options(fn () => Vehicle::query()->orderBy('registration')->pluck('registration', 'id')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (VehicleChecksheet $record): StreamedResponse {
                        $pdf = app(FormPdfService::class);

                        return response()->streamDownload(
                            fn () => print ($pdf->vehicleChecksheet($record)),
                            $pdf->vehicleChecksheetFilename($record),
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('checked_at', 'desc');
    }
}
