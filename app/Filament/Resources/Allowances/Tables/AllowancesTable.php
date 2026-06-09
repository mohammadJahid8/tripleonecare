<?php

namespace App\Filament\Resources\Allowances\Tables;

use App\Authorization\CanonicalRoles;
use App\Enums\AllowanceSubmissionStatus;
use App\Models\Allowance;
use App\Models\User;
use App\Notifications\AllowanceSubmitted;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class AllowancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period_start')->date()->sortable(),
                TextColumn::make('period_end')->date()->sortable(),
                TextColumn::make('user.name')->label('Submitted by')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('rows_count')
                    ->counts('rows')
                    ->label('Rows')
                    ->alignCenter(),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('NZD')
                    ->state(fn (Allowance $record): float => $record->total),
                TextColumn::make('approver.name')->label('Approved by')->placeholder('—')->toggleable(),
                TextColumn::make('approved_at')->dateTime('Y-m-d H:i')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(AllowanceSubmissionStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('submit')
                    ->label('Submit')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('primary')
                    ->visible(fn (Allowance $record): bool => $record->status === AllowanceSubmissionStatus::Draft)
                    ->requiresConfirmation()
                    ->action(function (Allowance $record): void {
                        $record->update(['status' => AllowanceSubmissionStatus::Submitted, 'submitted_at' => now()]);
                        NotificationFacade::route('mail', config('toc.accounts_email', 'accounts@tripleonecare.nz'))
                            ->notify(new AllowanceSubmitted($record));
                        Notification::make()->title('Allowance submitted — accounts notified')->success()->send();
                    }),
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Allowance $record): bool => self::isManager() && $record->status === AllowanceSubmissionStatus::Submitted)
                    ->requiresConfirmation()
                    ->action(function (Allowance $record): void {
                        $record->update([
                            'status' => AllowanceSubmissionStatus::Approved,
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                        Notification::make()->title('Allowance approved')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Allowance $record): bool => self::isManager() && $record->status === AllowanceSubmissionStatus::Submitted)
                    ->requiresConfirmation()
                    ->action(function (Allowance $record): void {
                        $record->update(['status' => AllowanceSubmissionStatus::Rejected]);
                        Notification::make()->title('Allowance rejected')->warning()->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('period_start', 'desc');
    }

    private static function isManager(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
    }
}
