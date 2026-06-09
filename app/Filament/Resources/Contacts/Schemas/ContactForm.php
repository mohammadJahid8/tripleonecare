<?php

namespace App\Filament\Resources\Contacts\Schemas;

use App\Authorization\CanonicalRoles;
use App\Enums\ContactSource;
use App\Enums\ContactType;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ContactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Contact')
                    ->schema([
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
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Ownership')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('source')
                                ->options(ContactSource::class)
                                ->default(ContactSource::Other)
                                ->required()
                                ->columnSpan(1),
                            Select::make('owner_id')
                                ->label('Owner')
                                ->options(fn () => User::query()
                                    ->whereHas('roles', fn (Builder $q) => $q->where('name', CanonicalRoles::OFFICE_ADMIN))
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->preload()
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
