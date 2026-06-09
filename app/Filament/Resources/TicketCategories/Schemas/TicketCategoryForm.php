<?php

namespace App\Filament\Resources\TicketCategories\Schemas;

use App\Models\User;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TicketCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Category')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (string $state, $set, $get): void {
                                    if (blank($get('slug'))) {
                                        $set('slug', Str::slug($state));
                                    }
                                })
                                ->columnSpan(1),
                            TextInput::make('slug')
                                ->required()
                                ->maxLength(255)
                                ->alphaDash()
                                ->unique(ignoreRecord: true)
                                ->columnSpan(1),
                            ColorPicker::make('color')
                                ->default('#6B7280')
                                ->columnSpan(1),
                            TextInput::make('sort')
                                ->numeric()
                                ->default(0)
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Defaults')
                    ->description('Auto-applied when a new ticket leaves these fields blank.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('default_assignee_id')
                                ->label('Default assignee')
                                ->options(fn () => User::query()
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->preload()
                                ->columnSpan(1),
                            TextInput::make('default_due_hours')
                                ->label('SLA (hours)')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(720)
                                ->helperText('Hours from creation. Leave blank for no SLA.')
                                ->columnSpan(1),
                        ]),
                    ]),
            ]);
    }
}
