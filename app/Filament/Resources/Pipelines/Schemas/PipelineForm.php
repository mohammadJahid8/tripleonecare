<?php

namespace App\Filament\Resources\Pipelines\Schemas;

use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PipelineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Pipeline')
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
                            Toggle::make('is_default')
                                ->label('Default pipeline')
                                ->helperText('Selected automatically on the deals page when none is chosen.')
                                ->columnSpan(1),
                            TextInput::make('sort')
                                ->numeric()
                                ->default(0)
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Stages')
                    ->description('Drag to reorder. Each pipeline must have at least one Won stage and one Lost stage.')
                    ->schema([
                        Repeater::make('stages')
                            ->relationship()
                            ->reorderable()
                            ->orderColumn('sort')
                            ->minItems(2)
                            ->defaultItems(0)
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->schema([
                                Grid::make(4)->schema([
                                    TextInput::make('name')
                                        ->required()
                                        ->maxLength(120)
                                        ->columnSpan(2),
                                    ColorPicker::make('color')
                                        ->default('#6B7280')
                                        ->columnSpan(1),
                                    Toggle::make('is_won')
                                        ->inline(false)
                                        ->columnSpan(1)
                                        ->live(),
                                    Toggle::make('is_lost')
                                        ->inline(false)
                                        ->columnSpan(1)
                                        ->live(),
                                ]),
                            ])
                            ->rules([self::stageInvariantRule()])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function stageInvariantRule(): Closure
    {
        return function () {
            return function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_array($value)) {
                    return;
                }

                $hasWon = false;
                $hasLost = false;

                foreach ($value as $stage) {
                    if (! empty($stage['is_won'])) {
                        $hasWon = true;
                    }
                    if (! empty($stage['is_lost'])) {
                        $hasLost = true;
                    }
                }

                if (! $hasWon) {
                    $fail('Pipeline must have at least one Won stage.');
                }

                if (! $hasLost) {
                    $fail('Pipeline must have at least one Lost stage.');
                }
            };
        };
    }
}
