<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Filament\Resources\Deals\DealResource;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Wezlo\FilamentKanban\Concerns\HasKanbanBoard;
use Wezlo\FilamentKanban\KanbanBoard;
use Wezlo\FilamentKanban\KanbanColumn;

class KanbanDeals extends ListRecords
{
    use HasKanbanBoard;

    protected static string $resource = DealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')
                ->label('List view')
                ->icon(Heroicon::OutlinedListBullet)
                ->color('gray')
                ->url(fn (): string => DealResource::getUrl('index')),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [];

        Pipeline::query()
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->each(function (Pipeline $pipeline) use (&$tabs): void {
                $tabs[$pipeline->slug] = Tab::make($pipeline->name);
            });

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return Pipeline::query()->where('is_default', true)->value('slug')
            ?? Pipeline::query()->orderBy('sort')->value('slug');
    }

    public function kanban(KanbanBoard $kanban): KanbanBoard
    {
        return $kanban
            ->relationshipColumn(
                relationship: 'stage',
                titleAttribute: 'name',
                relatedModel: PipelineStage::class,
                orderAttribute: 'sort',
                colorAttribute: 'color',
                foreignKey: 'stage_id',
            )
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->when($this->activePipelineId(), fn (Builder $q, int $id) => $q->where('pipeline_id', $id))
                ->with(['contact:id,name,company', 'owner:id,name']))
            ->cardTitle(fn ($record): string => $record->name)
            ->cardDescription(fn ($record): ?string => $record->contact?->name
                .($record->contact?->company ? ' · '.$record->contact->company : ''))
            ->cardBadges(function ($record): array {
                $badges = [];

                if ($record->value !== null) {
                    $badges[] = ['label' => 'NZ$'.number_format((float) $record->value, 0), 'color' => 'green'];
                }

                if ($record->expected_close_at) {
                    $badges[] = [
                        'label' => $record->expected_close_at->format('M j'),
                        'color' => $record->expected_close_at->isPast() ? 'red' : 'gray',
                    ];
                }

                if ($record->owner?->name) {
                    $badges[] = ['label' => $record->owner->name, 'color' => 'blue'];
                }

                return $badges;
            });
    }

    public function getKanbanColumns(): array
    {
        $board = $this->getKanbanBoard();
        $source = $board->getColumnSource();
        $columns = $source->resolveColumns();

        $excluded = $board->getExcludedColumns();
        if (! empty($excluded)) {
            $columns = array_values(array_filter(
                $columns,
                fn (KanbanColumn $column): bool => ! in_array($column->value, $excluded, true),
            ));
        }

        if ($pipelineId = $this->activePipelineId()) {
            $allowedStageIds = PipelineStage::query()
                ->where('pipeline_id', $pipelineId)
                ->pluck('id')
                ->map(fn ($id): string => (string) $id)
                ->all();

            $columns = array_values(array_filter(
                $columns,
                fn (KanbanColumn $column): bool => in_array($column->value, $allowedStageIds, true),
            ));
        }

        $query = $this->getKanbanQuery($board);

        foreach ($columns as $column) {
            $columnQuery = clone $query;
            $columnQuery->where($source->getColumnAttribute(), $column->value);

            if ($orderColumn = $board->getOrderColumn()) {
                $columnQuery->orderBy($orderColumn);
            }

            if ($limit = $board->getRecordsPerColumn()) {
                $columnQuery->limit($limit);
            }

            $column->records = $columnQuery->get();
            $column->count = $column->records->count();
        }

        return $columns;
    }

    private function activePipelineId(): ?int
    {
        if (! $this->activeTab) {
            return null;
        }

        return Pipeline::query()->where('slug', $this->activeTab)->value('id');
    }
}
