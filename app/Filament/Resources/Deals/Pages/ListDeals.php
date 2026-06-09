<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Filament\Resources\Deals\DealResource;
use App\Models\Pipeline;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListDeals extends ListRecords
{
    protected static string $resource = DealResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kanban')
                ->label('Kanban view')
                ->icon(Heroicon::OutlinedViewColumns)
                ->color('gray')
                ->url(fn (): string => DealResource::getUrl('kanban')),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All pipelines')];

        Pipeline::query()
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->each(function (Pipeline $pipeline) use (&$tabs): void {
                $tabs[$pipeline->slug] = Tab::make($pipeline->name)
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('pipeline_id', $pipeline->id));
            });

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        $default = Pipeline::query()->where('is_default', true)->value('slug');

        return $default ?? 'all';
    }
}
