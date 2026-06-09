<?php

namespace App\Filament\Resources\AedTests\Schemas;

use App\Enums\AedTestResult;
use App\Enums\ContactSource;
use App\Models\AedTest;
use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\User;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class AedTestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Customer & site')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('contact_id')
                                ->label('Customer')
                                ->options(fn () => Contact::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('customer_location_id', null))
                                ->createOptionForm([
                                    TextInput::make('name')->label('Customer name')->required()->maxLength(255),
                                    TextInput::make('company')->maxLength(255),
                                    TextInput::make('email')->email()->maxLength(255),
                                    TextInput::make('phone')->maxLength(50),
                                ])
                                ->createOptionUsing(fn (array $data): int => Contact::create([
                                    'name' => $data['name'],
                                    'company' => $data['company'] ?? null,
                                    'email' => $data['email'] ?? null,
                                    'phone' => $data['phone'] ?? null,
                                    'source' => ContactSource::Other,
                                    'owner_id' => auth()->id(),
                                ])->getKey())
                                ->columnSpan(1),
                            Select::make('customer_location_id')
                                ->label('Location')
                                ->options(fn (Get $get) => $get('contact_id')
                                    ? CustomerLocation::query()->where('contact_id', $get('contact_id'))->orderBy('name')->pluck('name', 'id')
                                    : [])
                                ->searchable()
                                ->placeholder('Select customer first')
                                ->createOptionForm([
                                    TextInput::make('name')->label('Location name')->required()->maxLength(160),
                                    TextInput::make('address_line')->label('Address')->maxLength(255),
                                    TextInput::make('contact_person')->label('Site contact')->maxLength(160),
                                    TextInput::make('contact_phone')->tel()->maxLength(50),
                                ])
                                ->createOptionUsing(function (array $data, Get $get): ?int {
                                    if (! $get('contact_id')) {
                                        return null;
                                    }

                                    return CustomerLocation::create([
                                        'contact_id' => $get('contact_id'),
                                        'name' => $data['name'],
                                        'address_line' => $data['address_line'] ?? null,
                                        'contact_person' => $data['contact_person'] ?? null,
                                        'contact_phone' => $data['contact_phone'] ?? null,
                                    ])->getKey();
                                })
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Test details')
                    ->schema([
                        Grid::make(3)->schema([
                            DatePicker::make('tested_at')
                                ->label('Tested on')
                                ->default(now())
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Set $set, $state): void {
                                    if ($state) {
                                        $set('next_test_due', Carbon::parse($state)->addYear()->toDateString());
                                    }
                                })
                                ->columnSpan(1),
                            Select::make('tested_by')
                                ->label('Tested by')
                                ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->default(fn () => auth()->id())
                                ->searchable()
                                ->required()
                                ->columnSpan(1),
                            TextInput::make('aed_serial')
                                ->label('AED serial #')
                                ->maxLength(64)
                                ->columnSpan(1),
                            Select::make('result')
                                ->options(AedTestResult::class)
                                ->required()
                                ->columnSpan(1),
                            DatePicker::make('next_test_due')
                                ->label('Next test due')
                                ->default(fn () => now()->addYear())
                                ->helperText('Defaults to one year. Manual override allowed.')
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Checklist')
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->default(AedTest::defaultItems())
                            ->schema([
                                TextInput::make('label')
                                    ->disabled()
                                    ->dehydrated()
                                    ->columnSpan(7),
                                Checkbox::make('passed')
                                    ->label('Passed')
                                    ->columnSpan(2),
                                TextInput::make('notes')
                                    ->label('Notes')
                                    ->columnSpan(3),
                            ])
                            ->columns(12)
                            ->addable()
                            ->deletable()
                            ->reorderable()
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                            ->columnSpanFull(),
                    ]),

                Section::make('Photos')
                    ->schema([
                        FileUpload::make('photos')
                            ->multiple()
                            ->image()
                            ->reorderable()
                            ->disk('public')
                            ->directory('aed-tests')
                            ->visibility('public')
                            ->maxSize(10240)
                            ->maxFiles(10)
                            ->columnSpanFull(),
                    ]),

                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')->rows(4)->columnSpanFull(),
                    ]),
            ]);
    }
}
