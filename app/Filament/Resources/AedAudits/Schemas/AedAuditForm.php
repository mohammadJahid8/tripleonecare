<?php

namespace App\Filament\Resources\AedAudits\Schemas;

use App\Authorization\CanonicalRoles;
use App\Enums\DeviceStorage;
use App\Enums\PassFail;
use App\Enums\PresentNotVisible;
use App\Enums\YesNo;
use App\Models\AedDevice;
use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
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
                self::auditDetailsSection(),
                self::customerSection(),
                self::deviceSection(),
                self::deviceSummarySection(),
                self::physicalConditionsSection(),
                self::testCompletionSection(),
                self::photosSection(),
            ]);
    }

    private static function auditDetailsSection(): Section
    {
        return Section::make('Audit details')
            ->schema([
                Grid::make(2)->schema([
                    Select::make('auditor_user_id')
                        ->label('Technician')
                        ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                        ->default(fn () => auth()->id())
                        ->visible(fn (): bool => self::isSiteAdmin())
                        ->searchable()
                        ->required()
                        ->columnSpan(1),
                    Placeholder::make('technician_display')
                        ->label('Technician')
                        ->content(fn (): string => auth()->user()?->name ?? '—')
                        ->visible(fn (): bool => ! self::isSiteAdmin())
                        ->columnSpan(1),
                    DatePicker::make('audit_date')
                        ->label('Date test completed')
                        ->default(now())
                        ->required()
                        ->columnSpan(1),
                    TextInput::make('qid_cost_centre_po')
                        ->label('QID / Cost Centre / PO Number')
                        ->maxLength(191)
                        ->columnSpanFull(),
                ]),
            ]);
    }

    private static function customerSection(): Section
    {
        return Section::make('Customer')
            ->description('Link the AED to a customer and site. Create one inline if it does not exist yet.')
            ->schema([
                Grid::make(2)->schema([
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
                                TextInput::make('name')->label('Customer Name')->required()->maxLength(150)->columnSpan(1),
                                TextInput::make('company')->label('Company')->maxLength(150)->columnSpan(1),
                                TextInput::make('email')->label('Customer Email')->email()->maxLength(255)->columnSpan(1),
                                TextInput::make('phone')->label('Customer Contact Number')->tel()->maxLength(50)->columnSpan(1),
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
                        ->createOptionForm([
                            Grid::make(2)->schema([
                                TextInput::make('name')->label('Site name')->required()->maxLength(150)->columnSpan(1),
                                TextInput::make('contact_person')->label('Contact Name')->maxLength(150)->columnSpan(1),
                                TextInput::make('address_line')->label('Address')->maxLength(255)->columnSpanFull(),
                                TextInput::make('city')->label('City')->maxLength(120)->columnSpan(1),
                                TextInput::make('postcode')->label('Postal / Zip Code')->maxLength(20)->columnSpan(1),
                                TextInput::make('contact_phone')->label('Business Contact Number')->tel()->maxLength(50)->columnSpan(1),
                                TextInput::make('contact_email')->label('Business Email')->email()->maxLength(255)->columnSpan(1),
                            ]),
                        ])
                        ->createOptionUsing(function (array $data, Get $get): int {
                            $contactId = $get('device_contact_id');

                            return CustomerLocation::create([
                                'contact_id' => $contactId,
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
                    Placeholder::make('customer_contact_details')
                        ->label('Customer contact')
                        ->content(function (Get $get): string {
                            $contact = ($id = $get('device_contact_id'))
                                ? Contact::query()->find($id)
                                : null;

                            if (! $contact) {
                                return '—';
                            }

                            $parts = array_filter([$contact->email, $contact->phone]);

                            return $parts === [] ? '—' : implode(' · ', $parts);
                        })
                        ->columnSpanFull(),
                ]),
            ])
            ->visible(fn (string $operation): bool => $operation === 'create');
    }

    private static function deviceSection(): Section
    {
        return Section::make('Device details')
            ->description('Record the AED being tested. If a device with this serial already exists, the existing record is reused.')
            ->visible(fn (string $operation): bool => $operation === 'create')
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('device_serial')
                        ->label('Serial Number')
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
                    TextInput::make('device_manufacturer')
                        ->label('Make')
                        ->required()
                        ->maxLength(120)
                        ->columnSpan(1),
                    TextInput::make('device_model')
                        ->label('Model')
                        ->required()
                        ->maxLength(120)
                        ->columnSpan(1),
                    DatePicker::make('manufacture_date')
                        ->label('Manufacture date')
                        ->columnSpan(1),
                    TextInput::make('mounting')
                        ->label('Mounting')
                        ->maxLength(191)
                        ->columnSpan(1),
                    TextInput::make('location_housed')
                        ->label('Location / Housed')
                        ->maxLength(191)
                        ->columnSpan(1),
                    TextInput::make('testing_location')
                        ->label('Testing Location')
                        ->maxLength(191)
                        ->columnSpan(1),
                ]),
            ]);
    }

    private static function deviceSummarySection(): Section
    {
        return Section::make('Device')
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
                Grid::make(2)->schema([
                    DatePicker::make('manufacture_date')->label('Manufacture date')->columnSpan(1),
                    TextInput::make('mounting')->label('Mounting')->maxLength(191)->columnSpan(1),
                    TextInput::make('location_housed')->label('Location / Housed')->maxLength(191)->columnSpan(1),
                    TextInput::make('testing_location')->label('Testing Location')->maxLength(191)->columnSpan(1),
                ]),
            ]);
    }

    private static function physicalConditionsSection(): Section
    {
        return Section::make('Physical conditions')
            ->schema([
                Grid::make(2)->schema([
                    Select::make('device_condition')
                        ->label('Device Condition')
                        ->options(PassFail::class)
                        ->columnSpan(1),
                    Select::make('device_storage')
                        ->label('Device Storage')
                        ->options(DeviceStorage::class)
                        ->columnSpan(1),

                    TextInput::make('battery_lot_serial')
                        ->label('Battery Lot / Serial')
                        ->maxLength(191)
                        ->columnSpan(1),
                    DatePicker::make('battery_expiry_date')
                        ->label('Battery Expiry Date')
                        ->columnSpan(1),
                    Radio::make('battery_expired_or_expiring')
                        ->label('Is the Battery Expired or Expiring Soon')
                        ->options(YesNo::class)
                        ->inline()
                        ->columnSpanFull(),

                    TextInput::make('pads_lot_no')
                        ->label('Pads Lot No')
                        ->maxLength(191)
                        ->columnSpan(1),
                    DatePicker::make('pads_expiry_date')
                        ->label('Pads Expiry Date')
                        ->columnSpan(1),
                    Radio::make('pads_expired_or_expiring')
                        ->label('Are the pads Expired or Expiring Soon')
                        ->options(YesNo::class)
                        ->inline()
                        ->columnSpanFull(),

                    Select::make('additional_pads')
                        ->label('Are there additional Pads')
                        ->options(YesNo::class)
                        ->live()
                        ->columnSpanFull(),
                    TextInput::make('additional_pads_lot_no')
                        ->label('Additional Pads Lot No')
                        ->maxLength(191)
                        ->visible(fn (Get $get): bool => self::isYes($get('additional_pads')))
                        ->columnSpan(1),
                    DatePicker::make('additional_pads_expiry_date')
                        ->label('Additional Pads Expiry Date')
                        ->visible(fn (Get $get): bool => self::isYes($get('additional_pads')))
                        ->columnSpan(1),
                    Radio::make('additional_pads_expired_or_expiring')
                        ->label('Are the Additional pads Expired or Expiring Soon')
                        ->options(YesNo::class)
                        ->inline()
                        ->visible(fn (Get $get): bool => self::isYes($get('additional_pads')))
                        ->columnSpanFull(),

                    Select::make('monthly_checks')
                        ->label('Monthly Checks')
                        ->options(YesNo::class)
                        ->columnSpan(1),
                    Select::make('signage')
                        ->label('Signage')
                        ->options(PresentNotVisible::class)
                        ->columnSpan(1),
                ]),
            ]);
    }

    private static function testCompletionSection(): Section
    {
        return Section::make('Test completion')
            ->schema([
                Grid::make(2)->schema([
                    Select::make('overall_test_result')
                        ->label('Overall Test Result')
                        ->options(PassFail::class)
                        ->columnSpan(1),
                    Select::make('status_indicator')
                        ->label('Status Indicator')
                        ->options(PassFail::class)
                        ->columnSpan(1),
                    Select::make('audible_alerts')
                        ->label('Audible Alerts')
                        ->options(PassFail::class)
                        ->columnSpan(1),
                    Select::make('aed_kit_complete')
                        ->label('AED Kit Complete')
                        ->options(YesNo::class)
                        ->columnSpan(1),
                    Select::make('consumables_replaced')
                        ->label('Consumables Replaced')
                        ->options(YesNo::class)
                        ->columnSpan(1),
                    Select::make('next_test_due_label')
                        ->label('Next Test Due Label')
                        ->options(PresentNotVisible::class)
                        ->columnSpan(1),
                    TextInput::make('recorded_joules')
                        ->label('Recorded Joules')
                        ->maxLength(64)
                        ->columnSpan(1),
                    DatePicker::make('next_audit_date')
                        ->label('Next Audit Date')
                        ->helperText('Leave blank to default to one year after the test date.')
                        ->columnSpan(1),
                    Textarea::make('notes')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
            ]);
    }

    private static function photosSection(): Section
    {
        $photos = [
            'joules_photo' => 'Evidence of Joules Test',
            'battery_photo' => 'Picture of Battery',
            'pads_photo' => 'Picture of Pads',
            'aed_front_photo' => 'Picture of AED - Front',
            'aed_back_photo' => 'Picture of AED - Back',
        ];

        return Section::make('Photos & sign-off')
            ->schema([
                Radio::make('live_camera')
                    ->label('Do you need a Live Camera for Pictures')
                    ->options(YesNo::class)
                    ->inline()
                    ->live()
                    ->columnSpanFull(),

                // One field per photo, hidden until Yes/No is chosen. "Yes" exposes
                // a live camera (Open camera → Capture); "No" hides the camera button
                // and leaves Browse/upload. Both modes also accept a file.
                Grid::make(2)
                    ->visible(fn (Get $get): bool => filled($get('live_camera')))
                    ->schema(array_values(array_map(
                        fn (string $base, string $name): ViewField => self::photoCaptureField($name, $base),
                        $photos,
                        array_keys($photos),
                    ))),

                Select::make('completed_by_user_id')
                    ->label('Audit Completed by')
                    ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => auth()->id())
                    ->visible(fn (): bool => self::isSiteAdmin())
                    ->searchable()
                    ->columnSpanFull(),
                Placeholder::make('completed_by_display')
                    ->label('Audit Completed by')
                    ->content(fn (): string => auth()->user()?->name ?? '—')
                    ->visible(fn (): bool => ! self::isSiteAdmin())
                    ->columnSpanFull(),
            ]);
    }

    private static function photoCaptureField(string $name, string $label): ViewField
    {
        return ViewField::make($name)
            ->label($label)
            ->view('filament.forms.components.photo-capture')
            ->columnSpan(1);
    }

    /**
     * Form state for a YesNo select may be the raw value or the cast enum,
     * depending on operation — accept both.
     */
    private static function isYes(mixed $value): bool
    {
        return $value === YesNo::Yes || $value === YesNo::Yes->value;
    }

    /**
     * Only super admins / management may attribute an audit to another user;
     * everyone else is locked to themselves (Technician + Audit Completed by).
     */
    private static function isSiteAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT]);
    }
}
