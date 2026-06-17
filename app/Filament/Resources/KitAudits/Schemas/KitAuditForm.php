<?php

namespace App\Filament\Resources\KitAudits\Schemas;

use App\Authorization\CanonicalRoles;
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
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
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
                                        $name = $item['item'] ?? $item['name'] ?? $item['item_name'] ?? null;
                                        if (! is_string($name) || $name === '') {
                                            continue;
                                        }
                                        $rows[] = [
                                            'item_name' => $name,
                                            'required_qty' => (int) ($item['qty_required'] ?? $item['required_qty'] ?? $item['qty'] ?? 0),
                                            'qty_found' => null,
                                            'warehouse_qty' => 0,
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
                                        TextInput::make('name')->label('Company Name')->required()->maxLength(150)->columnSpan(1),
                                        TextInput::make('company')->label('Trading name')->maxLength(150)->columnSpan(1),
                                        TextInput::make('email')->label('Company Contact Email')->email()->maxLength(255)->columnSpan(1),
                                        TextInput::make('phone')->label('Company Contact Number')->tel()->maxLength(50)->columnSpan(1),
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
                                ->createOptionForm([
                                    Grid::make(2)->schema([
                                        TextInput::make('name')->label('Site name')->required()->maxLength(150)->columnSpan(1),
                                        TextInput::make('contact_person')->label('Company Contact Name')->maxLength(150)->columnSpan(1),
                                        TextInput::make('address_line')->label('Company Address')->maxLength(255)->columnSpanFull(),
                                        TextInput::make('city')->label('City')->maxLength(120)->columnSpan(1),
                                        TextInput::make('postcode')->label('Postal / Zip Code')->maxLength(20)->columnSpan(1),
                                        TextInput::make('contact_phone')->label('Company Contact Number')->tel()->maxLength(50)->columnSpan(1),
                                        TextInput::make('contact_email')->label('Company Contact Email')->email()->maxLength(255)->columnSpan(1),
                                    ]),
                                ])
                                ->createOptionUsing(function (array $data, Get $get): int {
                                    return CustomerLocation::create([
                                        'contact_id' => $get('kit_contact_id'),
                                        'name' => $data['name'],
                                        'contact_person' => $data['contact_person'] ?? null,
                                        'address_line' => $data['address_line'] ?? null,
                                        'city' => $data['city'] ?? null,
                                        'postcode' => $data['postcode'] ?? null,
                                        'contact_phone' => $data['contact_phone'] ?? null,
                                        'contact_email' => $data['contact_email'] ?? null,
                                    ])->id;
                                })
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
                                ->label("Auditor's full name")
                                ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->default(fn () => auth()->id())
                                ->visible(fn (): bool => self::isSiteAdmin())
                                ->searchable()
                                ->required()
                                ->columnSpan(1),
                            Placeholder::make('auditor_display')
                                ->label("Auditor's full name")
                                ->content(fn (): string => auth()->user()?->name ?? '—')
                                ->visible(fn (): bool => ! self::isSiteAdmin())
                                ->columnSpan(1),
                            DatePicker::make('audit_date')
                                ->label('Audit date')
                                ->default(now())
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::syncNextAuditDate($get, $set))
                                ->columnSpan(1),
                            Select::make('audit_frequency_months')
                                ->label('Audit frequency')
                                ->options([3 => '3 months', 4 => '4 months', 6 => '6 months', 12 => '12 months'])
                                ->live()
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::syncNextAuditDate($get, $set))
                                ->columnSpan(1),
                            DatePicker::make('next_audit_date')
                                ->label('Next audit date')
                                ->disabled()
                                ->dehydrated()
                                ->helperText('Auto-set from the audit date and frequency.')
                                ->columnSpan(1),
                            TimePicker::make('time_start')
                                ->label('Time start')
                                ->seconds(false)
                                ->columnSpan(1),
                            TimePicker::make('time_finish')
                                ->label('Time finish')
                                ->seconds(false)
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Items')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->schema([
                                TextInput::make('item_name')
                                    ->label('Item')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('required_qty')
                                    ->label('Required')
                                    ->helperText('Set by admin')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required()
                                    ->disabled(fn (): bool => ! self::isSiteAdmin())
                                    ->dehydrated()
                                    ->columnSpan(2),
                                TextInput::make('qty_found')
                                    ->label('Order')
                                    ->helperText('Qty to order')
                                    ->numeric()
                                    ->minValue(0)
                                    ->columnSpan(2),
                                TextInput::make('warehouse_qty')
                                    ->label('Warehouse')
                                    ->helperText('To be sent by warehouse')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->columnSpan(2),
                                FileUpload::make('photo')
                                    ->image()
                                    ->disk('public')
                                    ->directory('kit-audit-items')
                                    ->visibility('public')
                                    ->maxSize(10240)
                                    ->columnSpanFull(),
                            ])
                            ->columns(6)
                            ->itemLabel(fn (array $state): ?string => self::itemLabel($state))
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

    /**
     * Only super admins / management may attribute an audit to another user or
     * change the required (catalog) quantities; everyone else is read-only there.
     */
    private static function isSiteAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT]);
    }

    private static function syncNextAuditDate(Get $get, Set $set): void
    {
        $date = $get('audit_date');
        $months = (int) $get('audit_frequency_months');

        if ($date && $months > 0) {
            $set('next_audit_date', Carbon::parse($date)->addMonths($months)->toDateString());
        }
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function itemLabel(array $state): ?string
    {
        $name = $state['item_name'] ?? null;

        if (! is_string($name) || $name === '') {
            return null;
        }

        $warehouse = (int) ($state['warehouse_qty'] ?? 0);

        return $warehouse > 0 ? "{$name}  ⚠ warehouse: {$warehouse}" : $name;
    }
}
