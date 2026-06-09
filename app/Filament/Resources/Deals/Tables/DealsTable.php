<?php

namespace App\Filament\Resources\Deals\Tables;

use App\Authorization\CanonicalRoles;
use App\Enums\DealStatus;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DealsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('contact.name')
                    ->label('Contact')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact.company')
                    ->label('Company')
                    ->toggleable(),
                TextColumn::make('pipeline.name')
                    ->label('Pipeline')
                    ->toggleable(),
                TextColumn::make('stage.name')
                    ->label('Stage')
                    ->badge()
                    ->color(fn (Deal $record): string => $record->stage?->color ?? '#6B7280'),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('value')
                    ->money('NZD')
                    ->sortable(),
                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->placeholder('Unassigned')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('expected_close_at')
                    ->label('Close')
                    ->date()
                    ->placeholder('—')
                    ->color(fn (Deal $record): ?string => $record->expected_close_at?->isPast() && $record->status === DealStatus::Open ? 'danger' : null)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('pipeline_id')
                    ->label('Pipeline')
                    ->options(fn () => Pipeline::query()->orderBy('sort')->pluck('name', 'id')->all()),
                SelectFilter::make('stage_id')
                    ->label('Stage')
                    ->options(fn () => PipelineStage::query()->orderBy('sort')->pluck('name', 'id')->all())
                    ->multiple(),
                SelectFilter::make('status')
                    ->options(DealStatus::class)
                    ->multiple(),
                SelectFilter::make('owner_id')
                    ->label('Owner')
                    ->options(fn () => User::query()
                        ->whereHas('roles', fn (Builder $q) => $q->where('name', CanonicalRoles::OFFICE_ADMIN))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable(),
                Filter::make('mine')
                    ->label('My deals')
                    ->query(fn (Builder $query): Builder => $query->where('owner_id', auth()->id())),
                Filter::make('open')
                    ->label('Open only')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('status', DealStatus::Open->value)),
                Filter::make('overdue')
                    ->label('Overdue')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('expected_close_at')
                        ->where('expected_close_at', '<', now()->toDateString())
                        ->where('status', DealStatus::Open->value)),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ])->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
