<?php

namespace App\Filament\Widgets;

use App\Enums\DealStatus;
use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\Deals\DealResource;
use App\Models\Deal;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class MyDealsWidget extends TableWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'My open deals';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Deal::query()
                    ->where('status', DealStatus::Open->value)
                    ->where('owner_id', auth()->id())
                    ->with(['contact:id,name,company', 'pipeline:id,name', 'stage:id,name,color']),
            )
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('contact.name')
                    ->label('Contact'),
                TextColumn::make('stage.name')
                    ->label('Stage')
                    ->badge()
                    ->color(fn (Deal $record): string => $record->stage?->color ?? '#6B7280'),
                TextColumn::make('value')
                    ->money('NZD')
                    ->sortable(),
                TextColumn::make('expected_close_at')
                    ->label('Close')
                    ->date()
                    ->placeholder('—')
                    ->color(fn (Deal $record): ?string => $record->expected_close_at?->isPast() ? 'danger' : null)
                    ->sortable(),
            ])
            ->defaultSort('expected_close_at')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('No open deals')
            ->emptyStateDescription('You have no deals assigned right now.')
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (Deal $record): string => DealResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
