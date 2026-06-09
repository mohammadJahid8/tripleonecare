<?php

namespace App\Filament\Widgets;

use App\Enums\CostedTo;
use App\Enums\TimesheetStatus;
use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Models\Region;
use App\Models\Timesheet;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class SubmittedTimesheetsWidget extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Submitted timesheets awaiting review';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => TimesheetResource::getEloquentQuery()
                ->where('status', TimesheetStatus::Submitted)
                ->with(['user', 'reviewer'])
                ->withSum('entries', 'worked_hours'))
            ->columns([
                TextColumn::make('user.name')->label('Staff')->searchable()->sortable(),
                TextColumn::make('entries_count')->counts('entries')->label('Lines')->badge()->color('gray'),
                TextColumn::make('entries_sum_worked_hours')
                    ->label('Total hours')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2).' h'),
                TextColumn::make('submitted_at')->dateTime('Y-m-d H:i')->sortable()->placeholder('—'),
            ])
            ->filters([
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
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereHas('entries', fn (Builder $e) => $e->whereDate('work_date', '>=', $date)))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereHas('entries', fn (Builder $e) => $e->whereDate('work_date', '<=', $date)))),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->paginated([10, 25, 50])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Timesheet $record): string => TimesheetResource::getUrl('view', ['record' => $record])),
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Timesheet $record): bool => TimesheetResource::canReview($record))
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
                    ->visible(fn (Timesheet $record): bool => TimesheetResource::canReview($record))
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
            ]);
    }
}
