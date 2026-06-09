<?php

namespace App\Filament\Hr\Resources\CandidateHrs\Schemas;

use App\Models\Department;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CandidateHrForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Personal Information')
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('email')->email()->required()->maxLength(255),
                        TextInput::make('phone')->tel()->maxLength(50),
                        TextInput::make('location')->maxLength(255),
                        Select::make('candidate_type_id')
                            ->label('Type')
                            ->relationship('type', 'name', fn (Builder $query) => $query->where('is_active', true)->orderBy('sort_order'))
                            ->searchable()
                            ->preload()
                            ->createOptionForm(self::lookupCreateForm()),
                    ]),

                Section::make('Application Details')
                    ->schema([
                        Select::make('candidate_position_id')
                            ->label('Position')
                            ->relationship('position', 'name', fn (Builder $query) => $query->where('is_active', true)->orderBy('sort_order'))
                            ->searchable()
                            ->preload()
                            ->createOptionForm(self::lookupCreateForm()),
                        Select::make('stage')
                            ->required()
                            ->options([
                                'received_cv' => 'Received CV',
                                'interview' => 'Interview',
                                'confirmation_of_interest' => 'Confirmation of Interest',
                                'letter_of_offer' => 'Letter of Offer',
                                'vetting' => 'Vetting',
                                'unit_standard_4098' => 'Unit Standard 4098',
                                'hired' => 'Hired',
                            ]),
                        Select::make('candidate_source_id')
                            ->label('Source')
                            ->relationship('source', 'name', fn (Builder $query) => $query->where('is_active', true)->orderBy('sort_order'))
                            ->searchable()
                            ->preload()
                            ->createOptionForm(self::lookupCreateForm()),
                        TextInput::make('rating')->numeric()->minValue(0)->maxValue(5)->step(0.1),
                        TextInput::make('salary_expectation')->maxLength(255),
                        TextInput::make('experience')->maxLength(255),
                    ]),

                Section::make('Additional')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('department_id')
                            ->label('Department')
                            ->options(fn () => Department::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable(),
                        Select::make('assigned_to')
                            ->label('Assigned to')
                            ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->searchable(),
                        TagsInput::make('tags'),
                        Textarea::make('notes')->rows(4)->columnSpanFull(),
                    ]),
            ]);
    }

    /** @return array<int, mixed> */
    private static function lookupCreateForm(): array
    {
        return [
            TextInput::make('name')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, $set) => $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->required(),
            Toggle::make('is_active')->default(true),
        ];
    }
}
