<?php

namespace App\Filament\Resources\KitAudits\Schemas;

use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\KitInstance;
use App\Models\KitType;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class KitAuditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // ─── CREATE: inline kit fields (creates KitInstance on save) ───
                Section::make('Kit being audited')
                    ->description('Fill these in to record the kit being audited. If a kit of this type already exists at this location, the existing record is reused.')
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('kit_type_id')
                                ->label('Kit type')
                                ->options(fn () => KitType::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (Set $set, $state): void {
                                    if (! $state) {
                                        $set('items', []);

                                        return;
                                    }

                                    $kitType = KitType::query()->find($state);
                                    $items = $kitType?->items ?? [];
                                    $rows = [];
                                    foreach ($items as $item) {
                                        if (! is_array($item)) {
                                            continue;
                                        }
                                        $name = $item['name'] ?? $item['item_name'] ?? null;
                                        if (! is_string($name) || $name === '') {
                                            continue;
                                        }
                                        $rows[] = [
                                            'item_name' => $name,
                                            'required_qty' => (int) ($item['qty_required'] ?? $item['required_qty'] ?? $item['qty'] ?? 0),
                                            'qty_found' => null,
                                            'action' => 'ok',
                                            'photo' => null,
                                        ];
                                    }
                                    $set('items', $rows);
                                })
                                ->columnSpan(1),
                            TextInput::make('kit_name')
                                ->label('Kit name')
                                ->helperText('e.g. "Reception", "Van 12"')
                                ->maxLength(120)
                                ->columnSpan(1),
                            TextInput::make('kit_serial')
                                ->label('Kit serial (optional)')
                                ->maxLength(120)
                                ->live(onBlur: true)
                                ->columnSpan(1),
                            Select::make('kit_contact_id')
                                ->label('Customer')
                                ->options(fn () => Contact::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->dehydrated(false)
                                ->afterStateUpdated(fn (Set $set) => $set('kit_customer_location_id', null))
                                ->createOptionForm([
                                    Grid::make(2)->schema([
                                        TextInput::make('name')->required()->maxLength(150)->columnSpan(1),
                                        TextInput::make('company')->maxLength(150)->columnSpan(1),
                                        TextInput::make('email')->email()->maxLength(255)->columnSpan(1),
                                        TextInput::make('phone')->tel()->maxLength(50)->columnSpan(1),
                                    ]),
                                ])
                                ->createOptionUsing(function (array $data): int {
                                    $contact = Contact::create([
                                        'name' => $data['name'],
                                        'company' => $data['company'] ?? null,
                                        'email' => $data['email'] ?? null,
                                        'phone' => $data['phone'] ?? null,
                                    ]);

                                    return $contact->id;
                                })
                                ->columnSpan(1),
                            Select::make('kit_customer_location_id')
                                ->label('Customer location')
                                ->options(function (Get $get): array {
                                    $contactId = $get('kit_contact_id');

                                    if (! $contactId) {
                                        return [];
                                    }

                                    return CustomerLocation::query()
                                        ->where('contact_id', $contactId)
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all();
                                })
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->columnSpan(1),
                            Placeholder::make('kit_lookup_status')
                                ->label('')
                                ->content(function (Get $get): HtmlString {
                                    $kitTypeId = $get('kit_type_id');
                                    $locationId = $get('kit_customer_location_id');

                                    if (! $kitTypeId || ! $locationId) {
                                        return new HtmlString(
                                            '<span class="text-sm text-gray-500">Pick a kit type and a customer location to check whether this kit is already on record.</span>'
                                        );
                                    }

                                    $query = KitInstance::query()
                                        ->where('kit_type_id', $kitTypeId)
                                        ->where('customer_location_id', $locationId);

                                    if (! empty($get('kit_serial'))) {
                                        $query->where('serial', $get('kit_serial'));
                                    }

                                    $existing = $query->with(['kitType', 'customerLocation'])->first();

                                    if ($existing) {
                                        $label = trim(($existing->kitType?->name ?? 'Kit').' · '.($existing->customerLocation?->name ?? '')).($existing->serial ? ' · '.$existing->serial : '');

                                        return new HtmlString(sprintf(
                                            '<span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-900">↻ Reusing existing kit · %s</span>',
                                            e($label),
                                        ));
                                    }

                                    return new HtmlString(
                                        '<span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-900">✓ New kit will be created on save</span>'
                                    );
                                })
                                ->columnSpanFull(),
                        ]),
                    ]),

                // ─── EDIT: read-only kit reference ───
                Section::make('Kit')
                    ->visible(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        Placeholder::make('kit_summary')
                            ->label('Kit instance')
                            ->content(function ($record): string {
                                if (! $record || ! $record->kitInstance) {
                                    return '—';
                                }

                                $i = $record->kitInstance;
                                $type = $i->kitType?->name ?? 'Unknown kit';
                                $loc = $i->customerLocation?->name ?? 'No location';

                                return $type.' · '.$loc.($i->serial ? ' · '.$i->serial : '');
                            }),
                    ]),

                Section::make('Audit details')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('auditor_user_id')
                                ->label('Auditor')
                                ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->default(fn () => auth()->id())
                                ->searchable()
                                ->required()
                                ->columnSpan(1),
                            DatePicker::make('audit_date')
                                ->default(now())
                                ->required()
                                ->columnSpan(1),
                            DatePicker::make('next_audit_date')
                                ->helperText('Leave blank to default to one year after audit date.')
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Items')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->schema([
                                TextInput::make('item_name')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(2),
                                TextInput::make('required_qty')
                                    ->label('Required')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required()
                                    ->columnSpan(1),
                                TextInput::make('qty_found')
                                    ->label('Found')
                                    ->numeric()
                                    ->minValue(0)
                                    ->columnSpan(1),
                                Select::make('action')
                                    ->options([
                                        'ok' => 'OK',
                                        'replaced_on_site' => 'Replaced on site',
                                        'requires_warehouse_replacement' => 'Warehouse to Stock',
                                    ])
                                    ->default('ok')
                                    ->required()
                                    ->columnSpan(2),
                                FileUpload::make('photo')
                                    ->image()
                                    ->disk('public')
                                    ->directory('kit-audit-items')
                                    ->visibility('public')
                                    ->maxSize(10240)
                                    ->columnSpan(2),
                            ])
                            ->columns(7)
                            ->itemLabel(fn (array $state): ?string => $state['item_name'] ?? null)
                            ->collapsible()
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),

                Section::make('Photos & notes')
                    ->schema([
                        FileUpload::make('photos')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('kit-audits')
                            ->visibility('public')
                            ->maxSize(10240)
                            ->maxFiles(10)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
