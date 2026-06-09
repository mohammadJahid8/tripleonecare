<?php

namespace App\Filament\Resources\AedAudits\Schemas;

use App\Models\AedConsumable;
use App\Models\AedDevice;
use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class AedAuditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // ─── CREATE: inline device fields (creates AedDevice on save) ───
                Section::make('AED device')
                    ->description('Fill these in to record the AED being audited. If a device with this serial already exists, the existing record is reused.')
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('device_manufacturer')
                                ->label('Manufacturer')
                                ->required()
                                ->maxLength(120)
                                ->columnSpan(1),
                            TextInput::make('device_model')
                                ->label('Model')
                                ->required()
                                ->maxLength(120)
                                ->columnSpan(1),
                            TextInput::make('device_serial')
                                ->label('Serial')
                                ->required()
                                ->maxLength(120)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    if (! $state) {
                                        return;
                                    }

                                    $existing = AedDevice::query()->where('serial', $state)->first();

                                    if (! $existing) {
                                        return;
                                    }

                                    $set('device_manufacturer', $existing->manufacturer);
                                    $set('device_model', $existing->model);
                                    $set('device_manufactured_year', $existing->manufactured_year);

                                    if ($existing->customer_location_id) {
                                        $location = CustomerLocation::query()->find($existing->customer_location_id);
                                        $set('device_contact_id', $location?->contact_id);
                                        $set('device_customer_location_id', $existing->customer_location_id);
                                    }
                                })
                                ->columnSpan(1),
                            TextInput::make('device_manufactured_year')
                                ->label('Year manufactured')
                                ->numeric()
                                ->minValue(1990)
                                ->maxValue((int) date('Y'))
                                ->columnSpan(1),
                            Placeholder::make('device_lookup_status')
                                ->label('')
                                ->content(function (Get $get): HtmlString {
                                    $serial = $get('device_serial');

                                    if (! $serial) {
                                        return new HtmlString(
                                            '<span class="text-sm text-gray-500">Enter a serial number above to check whether this AED is already on record.</span>'
                                        );
                                    }

                                    $existing = AedDevice::query()->where('serial', $serial)->first();

                                    if ($existing) {
                                        $name = trim(($existing->manufacturer ?? '').' '.($existing->model ?? '')) ?: 'AED';

                                        return new HtmlString(sprintf(
                                            '<span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-900">↻ Reusing existing AED · %s</span>',
                                            e($name),
                                        ));
                                    }

                                    return new HtmlString(
                                        '<span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-900">✓ New AED will be created on save</span>'
                                    );
                                })
                                ->columnSpanFull(),
                            Select::make('device_contact_id')
                                ->label('Customer')
                                ->options(fn () => Contact::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->dehydrated(false)
                                ->afterStateUpdated(fn (Set $set) => $set('device_customer_location_id', null))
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
                            Select::make('device_customer_location_id')
                                ->label('Customer location')
                                ->options(function (Get $get): array {
                                    $contactId = $get('device_contact_id');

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
                                ->columnSpan(1),
                        ]),
                    ]),

                // ─── EDIT: read-only device reference ───
                Section::make('AED device')
                    ->visible(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        Placeholder::make('device_summary')
                            ->label('Device')
                            ->content(function ($record): string {
                                if (! $record || ! $record->device) {
                                    return '—';
                                }

                                $d = $record->device;

                                return trim(($d->manufacturer ?? '').' '.($d->model ?? '').' · '.($d->serial ?? '')) ?: '—';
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
                            TextInput::make('joules_test_result')
                                ->label('Joules test result')
                                ->maxLength(64)
                                ->placeholder('PASS / FAIL / numeric value')
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Photos & notes')
                    ->schema([
                        FileUpload::make('photos')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->disk('public')
                            ->directory('aed-audits')
                            ->visibility('public')
                            ->maxSize(10240)
                            ->maxFiles(10)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                // ─── EDIT only: consumables snapshot ───
                Section::make('Consumables active at this audit (snapshot)')
                    ->description('Snapshot the consumables installed in this device at the moment of audit.')
                    ->visible(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        CheckboxList::make('consumables_at_time_of_audit')
                            ->label('Consumables on the device')
                            ->relationship(
                                name: 'consumablesAtTimeOfAudit',
                                titleAttribute: 'serial',
                            )
                            ->options(function ($record): array {
                                $device = $record?->device;
                                if (! $device) {
                                    return [];
                                }

                                return $device->consumables()
                                    ->current()
                                    ->orderBy('kind')
                                    ->orderBy('expiry_date')
                                    ->get()
                                    ->mapWithKeys(fn (AedConsumable $consumable) => [
                                        $consumable->id => sprintf(
                                            '%s · %s · expires %s',
                                            ucfirst((string) $consumable->kind),
                                            $consumable->serial ?? 'no serial',
                                            optional($consumable->expiry_date)->format('d M Y') ?? '—',
                                        ),
                                    ])
                                    ->all();
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
