<?php

namespace App\Filament\Resources\Timesheets\Tables;

use App\Enums\CostedTo;
use App\Enums\TimesheetStatus;
use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Models\Region;
use App\Models\Timesheet;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TimesheetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Staff')->searchable()->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('entries_count')->counts('entries')->label('Lines')->badge()->color('gray'),
                TextColumn::make('submitted_at')->dateTime('Y-m-d H:i')->placeholder('—')->sortable(),
                TextColumn::make('reviewer.name')->label('Reviewed by')->placeholder('—')->toggleable(),
                TextColumn::make('reviewed_at')->dateTime('Y-m-d H:i')->placeholder('—')->toggleable(),
                TextColumn::make('updated_at')->label('Updated')->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(TimesheetStatus::class),
                SelectFilter::make('user_id')
                    ->label('Staff')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('region')
                    ->label('Home costing')
                    ->options(fn () => Region::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $value) => $q->whereHas('entries', fn (Builder $e) => $e->where('region_id', $value)),
                    )),
                SelectFilter::make('costed_to')
                    ->label('Costed to')
                    ->options(CostedTo::class)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $value) => $q->whereHas('entries', fn (Builder $e) => $e->where('costed_to', $value)),
                    )),
                Filter::make('work_date_range')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereHas('entries', fn (Builder $e) => $e->whereDate('work_date', '>=', $date)))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereHas('entries', fn (Builder $e) => $e->whereDate('work_date', '<=', $date)));
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Timesheet $record): bool => $record->status === TimesheetStatus::Submitted && TimesheetResource::canReview($record))
                    ->requiresConfirmation()
                    ->action(function (Timesheet $record): void {
                        $record->update([
                            'status' => TimesheetStatus::Approved,
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                        ]);
                        Notification::make()->title('Timesheet approved')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Timesheet $record): bool => $record->status === TimesheetStatus::Submitted && TimesheetResource::canReview($record))
                    ->schema([
                        Textarea::make('review_comment')->label('Reason')->required()->rows(3),
                    ])
                    ->action(function (array $data, Timesheet $record): void {
                        $record->update([
                            'status' => TimesheetStatus::Rejected,
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                            'review_comment' => $data['review_comment'],
                        ]);
                        Notification::make()->title('Timesheet rejected')->warning()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
