<?php

namespace App\Filament\Resources\FirstAidAudits\Tables;

use App\Models\Contact;
use App\Models\FirstAidAudit;
use App\Models\KitType;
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

class FirstAidAuditsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('audited_at')->date()->sortable(),
                TextColumn::make('contact.name')->label('Customer')->searchable()->sortable(),
                TextColumn::make('location.name')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('kitType.name')->label('Kit type')->searchable()->toggleable(),
                TextColumn::make('auditor.name')->label('Auditor')->toggleable(),
                TextColumn::make('audit_frequency_months')->label('Freq (mo)')->placeholder('—')->toggleable(),
                TextColumn::make('next_audit_due')->date()->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('contact_id')
                    ->label('Customer')
                    ->options(fn () => Contact::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('kit_type_id')
                    ->label('Kit type')
                    ->options(fn () => KitType::query()->orderBy('name')->pluck('name', 'id')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (FirstAidAudit $record): StreamedResponse {
                        $pdf = app(FormPdfService::class);

                        return response()->streamDownload(
                            fn () => print ($pdf->firstAidAudit($record)),
                            $pdf->firstAidAuditFilename($record),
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
            ->defaultSort('audited_at', 'desc');
    }
}
