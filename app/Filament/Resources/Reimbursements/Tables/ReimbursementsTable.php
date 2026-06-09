<?php

namespace App\Filament\Resources\Reimbursements\Tables;

use App\Authorization\CanonicalRoles;
use App\Enums\ReimbursementStatus;
use App\Models\Reimbursement;
use App\Models\User;
use App\Notifications\ReimbursementApproved;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class ReimbursementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('expense_date')->date()->sortable(),
                TextColumn::make('user.name')->label('Submitted by')->searchable(),
                TextColumn::make('department_snapshot')->label('Department')->placeholder('—')->toggleable(),
                TextColumn::make('amount')->money('NZD')->sortable(),
                TextColumn::make('reason')->limit(40)->toggleable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('approver.name')->label('Approved by')->placeholder('—')->toggleable(),
                TextColumn::make('manager_approved_at')->dateTime('Y-m-d H:i')->placeholder('—')->toggleable(),
                TextColumn::make('accounts_notified_at')->dateTime('Y-m-d H:i')->placeholder('—')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ReimbursementStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Reimbursement $record): bool => self::isManager() && $record->status === ReimbursementStatus::Submitted)
                    ->requiresConfirmation()
                    ->action(function (Reimbursement $record): void {
                        $record->update([
                            'status' => ReimbursementStatus::ManagerApproved,
                            'manager_approved_by' => auth()->id(),
                            'manager_approved_at' => now(),
                        ]);
                        Notification::make()->title('Reimbursement approved — ready to send to Accounts')->success()->send();
                    }),
                Action::make('notifyAccounts')
                    ->label('Send to Accounts')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('primary')
                    ->visible(fn (Reimbursement $record): bool => self::isManager() && $record->status === ReimbursementStatus::ManagerApproved)
                    ->requiresConfirmation()
                    ->action(function (Reimbursement $record): void {
                        $record->update([
                            'status' => ReimbursementStatus::AccountsNotified,
                            'accounts_notified_at' => now(),
                        ]);
                        NotificationFacade::route('mail', config('toc.accounts_email', 'accounts@tripleonecare.nz'))
                            ->notify(new ReimbursementApproved($record));
                        Notification::make()->title('Accounts notified by email')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Reimbursement $record): bool => self::isManager() && $record->status !== ReimbursementStatus::Rejected)
                    ->schema([
                        Textarea::make('rejection_reason')->required()->rows(3),
                    ])
                    ->action(function (array $data, Reimbursement $record): void {
                        $record->update([
                            'status' => ReimbursementStatus::Rejected,
                            'rejection_reason' => $data['rejection_reason'],
                        ]);
                        Notification::make()->title('Reimbursement rejected')->warning()->send();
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
            ->defaultSort('expense_date', 'desc');
    }

    private static function isManager(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
    }
}
