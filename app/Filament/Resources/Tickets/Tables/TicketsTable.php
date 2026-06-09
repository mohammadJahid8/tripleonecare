<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketCategory;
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

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('subject')
                    ->searchable()
                    ->wrap()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('priority')
                    ->badge()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->color(fn (Ticket $record): string => $record->category?->color ?? '#6B7280')
                    ->toggleable(),
                TextColumn::make('requester.name')
                    ->label('Requester')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('assignee.name')
                    ->label('Assignee')
                    ->placeholder('Unassigned')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('due_at')
                    ->label('Due')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->color(fn (Ticket $record): ?string => $record->isOverdue() ? 'danger' : null)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(TicketStatus::class)
                    ->multiple(),
                SelectFilter::make('priority')
                    ->options(TicketPriority::class)
                    ->multiple(),
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->options(fn () => TicketCategory::query()->orderBy('sort')->pluck('name', 'id')->all())
                    ->multiple(),
                SelectFilter::make('assignee_id')
                    ->label('Assignee')
                    ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Filter::make('open')
                    ->label('Open only')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', [
                        TicketStatus::Open->value,
                        TicketStatus::InProgress->value,
                        TicketStatus::AwaitingRequester->value,
                    ])),
                Filter::make('overdue')
                    ->label('Overdue')
                    ->query(fn (Builder $query): Builder => $query->overdue()),
                Filter::make('mine')
                    ->label('My tickets')
                    ->query(fn (Builder $query): Builder => $query->where(function (Builder $q): void {
                        $q->where('requester_id', auth()->id())
                            ->orWhere('assignee_id', auth()->id());
                    })),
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
