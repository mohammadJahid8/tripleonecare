<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Wezlo\FilamentKanban\Concerns\HasKanbanBoard;
use Wezlo\FilamentKanban\KanbanBoard;

class KanbanTasks extends ListRecords
{
    use HasKanbanBoard;

    protected static string $resource = TaskResource::class;

    public function kanban(KanbanBoard $kanban): KanbanBoard
    {
        return $kanban
            ->enumColumn('status', TaskStatus::class)
            ->cardTitle(fn (Task $record): string => $record->title)
            ->cardDescription(fn (Task $record): ?string => $record->assignee?->name);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')
                ->label('Table view')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->url(fn (): string => static::getResource()::getUrl('index')),
            CreateAction::make(),
        ];
    }
}
