<?php

namespace App\Filament\Resources\Courses\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(1),
                        TextInput::make('level')
                            ->label('Level')
                            ->helperText('e.g. "Level 1", "Level 2". Shown when authorising trainers.')
                            ->maxLength(255)
                            ->columnSpan(1),
                        TextInput::make('standard_hours')
                            ->label('Course time (hours)')
                            ->helperText('Standard length of the course. Auto-fills the Course Time on timesheet lines.')
                            ->numeric()
                            ->step(0.25)
                            ->minValue(0)
                            ->required()
                            ->columnSpan(1),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->columnSpan(1),
                    ]),
                ]),
            ]);
    }
}
