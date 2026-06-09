<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Models\Ticket;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;

class TicketInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextEntry::make('subject')
                            ->size(TextSize::Large)
                            ->weight('bold'),
                        TextEntry::make('body')
                            ->prose()
                            ->columnSpanFull(),
                    ]),

                Section::make('Details')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('status')->badge(),
                            TextEntry::make('priority')->badge(),
                            TextEntry::make('category.name')
                                ->label('Category')
                                ->badge()
                                ->color(fn (Ticket $record): string => $record->category?->color ?? '#6B7280'),
                            TextEntry::make('requester.name')->label('Requester'),
                            TextEntry::make('assignee.name')->label('Assignee')->placeholder('Unassigned'),
                            TextEntry::make('due_at')
                                ->label('Due')
                                ->dateTime('Y-m-d H:i')
                                ->placeholder('—')
                                ->color(fn (Ticket $record): ?string => $record->isOverdue() ? 'danger' : null),
                            TextEntry::make('resolved_at')
                                ->label('Resolved')
                                ->dateTime('Y-m-d H:i')
                                ->placeholder('—'),
                            TextEntry::make('closed_at')
                                ->label('Closed')
                                ->dateTime('Y-m-d H:i')
                                ->placeholder('—'),
                            TextEntry::make('created_at')
                                ->label('Opened')
                                ->dateTime('Y-m-d H:i'),
                        ]),
                    ]),
            ]);
    }
}
