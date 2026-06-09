<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\TicketCategory;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Issue')
                    ->schema([
                        TextInput::make('subject')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->required()
                            ->rows(6)
                            ->columnSpanFull(),
                    ]),

                Section::make('Routing')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('category_id')
                                ->label('Category')
                                ->options(fn () => TicketCategory::query()->orderBy('sort')->pluck('name', 'id')->all())
                                ->required()
                                ->columnSpan(1),
                            Select::make('priority')
                                ->options(TicketPriority::class)
                                ->default(TicketPriority::Normal)
                                ->required()
                                ->columnSpan(1),
                            Select::make('assignee_id')
                                ->label('Assignee')
                                ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->preload()
                                ->placeholder('Auto from category default')
                                ->columnSpan(1),
                            DateTimePicker::make('due_at')
                                ->label('Due')
                                ->native(false)
                                ->placeholder('Auto from category SLA')
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Status')
                    ->visible(fn ($operation): bool => $operation === 'edit')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('status')
                                ->options(TicketStatus::class)
                                ->required()
                                ->columnSpan(1),
                            Select::make('requester_id')
                                ->label('Requester')
                                ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->disabled()
                                ->dehydrated()
                                ->columnSpan(1),
                        ]),
                    ]),
            ]);
    }
}
