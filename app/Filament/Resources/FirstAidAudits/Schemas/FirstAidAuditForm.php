<?php

namespace App\Filament\Resources\FirstAidAudits\Schemas;

use App\Enums\ContactSource;
use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\KitType;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class FirstAidAuditForm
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

                Section::make('Audit details')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('kit_type_id')
                                ->label('Kit type')
                                ->options(fn () => KitType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (Set $set, $state): void {
                                    $kit = KitType::find($state);
                                    if (! $kit) {
                                        return;
                                    }
                                    $rows = array_map(static fn (array $i): array => match ($kit->mode) {
                                        'numeric' => [
                                            'item' => $i['item'],
                                            'sug' => (string) ($i['qty'] ?? ''),
                                            'in' => null,
                                            'ord' => null,
                                            'notes' => null,
                                        ],
                                        default => [
                                            'item' => $i['item'],
                                            'qty' => (string) ($i['qty'] ?? ''),
                                            're' => false,
                                            'tb' => false,
                                            'notes' => null,
                                        ],
                                    }, $kit->items ?? []);
                                    $set('items', $rows);
                                })
                                ->columnSpan(1),
                            Select::make('auditor_id')
                                ->label('Auditor')
                                ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->default(fn () => auth()->id())
                                ->searchable()
                                ->required()
                                ->columnSpan(1),
                            Select::make('audit_frequency_months')
                                ->label('Audit frequency (months)')
                                ->options([3 => '3', 4 => '4', 6 => '6', 12 => '12'])
                                ->columnSpan(1),
                            DatePicker::make('audited_at')
                                ->label('Audit date')
                                ->default(now())
                                ->required()
                                ->columnSpan(1),
                            TimePicker::make('time_started')
                                ->seconds(false)
                                ->columnSpan(1),
                            TimePicker::make('time_finished')
                                ->seconds(false)
                                ->columnSpan(1),
                            DatePicker::make('next_audit_due')
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Items checklist')
                    ->description('Each row is a kit item with required quantity. Tick "Replaced" if you topped it up; tick "Order" if it needs re-ordering.')
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->schema([
                                TextInput::make('item')
                                    ->label('Item')
                                    ->disabled()
                                    ->dehydrated()
                                    ->columnSpan(['default' => 12, 'md' => 4]),
                                TextInput::make('qty')
                                    ->label('Required')
                                    ->disabled()
                                    ->dehydrated()
                                    ->visible(fn (Get $get) => $get('../../kit_type_id') ? KitType::find($get('../../kit_type_id'))?->mode !== 'numeric' : true)
                                    ->columnSpan(['default' => 4, 'md' => 2]),
                                TextInput::make('sug')
                                    ->label('Suggested')
                                    ->disabled()
                                    ->dehydrated()
                                    ->visible(fn (Get $get) => $get('../../kit_type_id') ? KitType::find($get('../../kit_type_id'))?->mode === 'numeric' : false)
                                    ->columnSpan(['default' => 4, 'md' => 2]),
                                Toggle::make('re')
                                    ->label('Replaced')
                                    ->inline(false)
                                    ->extraAttributes(['class' => 'min-w-[6rem]'])
                                    ->visible(fn (Get $get) => $get('../../kit_type_id') ? KitType::find($get('../../kit_type_id'))?->mode !== 'numeric' : true)
                                    ->columnSpan(['default' => 4, 'md' => 3]),
                                Toggle::make('tb')
                                    ->label('Order')
                                    ->inline(false)
                                    ->extraAttributes(['class' => 'min-w-[6rem]'])
                                    ->visible(fn (Get $get) => $get('../../kit_type_id') ? KitType::find($get('../../kit_type_id'))?->mode !== 'numeric' : true)
                                    ->columnSpan(['default' => 4, 'md' => 3]),
                                TextInput::make('in')
                                    ->label('In kit')
                                    ->numeric()
                                    ->visible(fn (Get $get) => $get('../../kit_type_id') ? KitType::find($get('../../kit_type_id'))?->mode === 'numeric' : false)
                                    ->columnSpan(['default' => 6, 'md' => 2]),
                                TextInput::make('ord')
                                    ->label('Ordered')
                                    ->numeric()
                                    ->visible(fn (Get $get) => $get('../../kit_type_id') ? KitType::find($get('../../kit_type_id'))?->mode === 'numeric' : false)
                                    ->columnSpan(['default' => 6, 'md' => 2]),
                                TextInput::make('notes')
                                    ->label('Notes')
                                    ->columnSpan(['default' => 12, 'md' => 'full']),
                            ])
                            ->columns(12)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->collapsible()
                            ->itemLabel(function (array $state): ?string {
                                $item = $state['item'] ?? null;
                                $qty = $state['qty'] ?? $state['sug'] ?? null;

                                return $item ? ($qty ? "{$item}  ·  Required: {$qty}" : $item) : null;
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('Photos')
                    ->schema([
                        FileUpload::make('photos')
                            ->multiple()
                            ->image()
                            ->reorderable()
                            ->disk('public')
                            ->directory('first-aid-audits')
                            ->visibility('public')
                            ->maxSize(10240)
                            ->maxFiles(10)
                            ->columnSpanFull(),
                    ]),

                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->collapsed(false),
            ]);
    }
}
