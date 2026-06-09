<?php

namespace App\Filament\Resources\Deals\Schemas;

use App\Authorization\CanonicalPermissions;
use App\Enums\ContactType;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class DealForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Deal')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Select::make('contact_id')
                                ->label('Contact')
                                ->relationship('contact', 'name')
                                ->searchable(['name', 'company', 'email'])
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    Grid::make(2)->schema([
                                        Select::make('type')
                                            ->options(ContactType::class)
                                            ->default(ContactType::Individual->value)
                                            ->required()
                                            ->columnSpan(1),
                                        TextInput::make('name')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpan(1),
                                        TextInput::make('company')
                                            ->maxLength(255)
                                            ->columnSpan(1),
                                        TextInput::make('email')
                                            ->email()
                                            ->maxLength(255)
                                            ->columnSpan(1),
                                        TextInput::make('phone')
                                            ->tel()
                                            ->maxLength(50)
                                            ->columnSpanFull(),
                                    ]),
                                ])
                                ->columnSpan(1),
                            Select::make('owner_id')
                                ->label('Owner')
                                ->options(fn () => User::query()
                                    ->permission(CanonicalPermissions::MANAGE_CRM)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->preload()
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Pipeline')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('pipeline_id')
                                ->label('Pipeline')
                                ->options(fn () => Pipeline::query()->orderBy('sort')->pluck('name', 'id')->all())
                                ->default(fn () => Pipeline::default()?->id)
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn ($set) => $set('stage_id', null))
                                ->columnSpan(1),
                            Select::make('stage_id')
                                ->label('Stage')
                                ->options(fn (Get $get) => $get('pipeline_id')
                                    ? PipelineStage::query()->where('pipeline_id', $get('pipeline_id'))->orderBy('sort')->pluck('name', 'id')->all()
                                    : [])
                                ->required()
                                ->columnSpan(1),
                            TextInput::make('value')
                                ->label('Estimated value (NZD)')
                                ->numeric()
                                ->prefix('$')
                                ->minValue(0)
                                ->columnSpan(1),
                            DatePicker::make('expected_close_at')
                                ->native(false)
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')->rows(4)->columnSpanFull(),
                    ])
                    ->collapsible(),
            ]);
    }
}
