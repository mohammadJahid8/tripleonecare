<?php

namespace App\Filament\Resources\AedTests\Tables;

use App\Enums\AedTestResult;
use App\Models\AedTest;
use App\Models\Contact;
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

class AedTestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tested_at')->date()->sortable(),
                TextColumn::make('contact.name')->label('Customer')->searchable()->sortable(),
                TextColumn::make('location.name')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('aed_serial')->label('Serial')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('result')->badge(),
                TextColumn::make('tester.name')->label('Tested by')->toggleable(),
                TextColumn::make('next_test_due')->date()->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('contact_id')
                    ->label('Customer')
                    ->options(fn () => Contact::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('result')->options(AedTestResult::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (AedTest $record): StreamedResponse {
                        $pdf = app(FormPdfService::class);

                        return response()->streamDownload(
                            fn () => print ($pdf->aedTest($record)),
                            $pdf->aedTestFilename($record),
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
            ->defaultSort('tested_at', 'desc');
    }
}
