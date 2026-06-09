<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class MyTasksWidget extends TableWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'My open tasks';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Task::query()
                    ->open()
                    ->where('assignee_id', auth()->id())
                    ->with('assignedBy:id,name'),
            )
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('priority')
                    ->badge(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('assignedBy.name')
                    ->label('Assigned by')
                    ->toggleable(),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable()
                    ->color(fn (Task $record): ?string => $record->isOverdue() ? 'danger' : null)
                    ->weight(fn (Task $record): ?string => $record->isOverdue() ? 'bold' : null)
                    ->placeholder('—'),
            ])
            ->defaultSort('due_date')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('No open tasks')
            ->emptyStateDescription('You are all caught up.')
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (Task $record): string => TaskResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
