<?php

namespace App\Filament\Hr\Resources\CandidateHrs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CandidateHrInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Candidate')
                ->columnSpanFull()
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')->copyable(),
                        TextEntry::make('phone')->placeholder('—'),
                        TextEntry::make('location')->placeholder('—'),
                    ]),
                ]),
            Section::make('Pipeline')
                ->columnSpanFull()
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('type.name')->label('Type')->placeholder('—'),
                        TextEntry::make('position.name')->label('Position')->placeholder('—'),
                        TextEntry::make('source.name')->label('Source')->placeholder('—'),
                        TextEntry::make('stage')->badge(),
                        TextEntry::make('department.name')->label('Department')->placeholder('—'),
                        TextEntry::make('assignee.name')->label('Assigned to')->placeholder('—'),
                    ]),
                ]),
            Section::make('Details')
                ->columnSpanFull()
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('rating')->placeholder('—'),
                        TextEntry::make('salary_expectation')->placeholder('—'),
                        TextEntry::make('experience')->placeholder('—'),
                    ]),
                    TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }
}
