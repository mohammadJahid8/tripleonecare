<?php

namespace App\Filament\Resources\Allowances\Schemas;

use App\Authorization\CanonicalRoles;
use App\Models\AllowanceType;
use App\Support\IntegrationStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class AllowanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('user_id')
                                ->label('Employee')
                                ->relationship(
                                    'user',
                                    'name',
                                    modifyQueryUsing: fn ($query) => $query->where('is_active', true),
                                )
                                ->default(fn () => auth()->id())
                                ->disabled(fn (): bool => ! auth()->user()?->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]))
                                ->dehydrated()
                                ->required()
                                ->searchable()
                                ->preload()
                                ->columnSpan(1),
                            DatePicker::make('period_start')
                                ->label('Period start')
                                ->required()
                                ->columnSpan(1),
                            DatePicker::make('period_end')
                                ->label('Period end')
                                ->required()
                                ->columnSpan(1),
                        ]),
                    ]),

                Section::make('Daily allowance rows')
                    ->description('One row per day. Meal allowance amount auto-fills per Travel & Meal Policy V8.0; accommodation is $50/night when staying with whānau or friends. Maximum daily allowance is $45.')
                    ->schema([
                        Placeholder::make('google_distance_notice')
                            ->hiddenLabel()
                            ->content(new HtmlString(
                                '<div style="background:#fef3c7; border-left:3px solid #f9c81d; padding:8px 12px; border-radius:4px; font-size:12px; color:#92400e;">'
                                .'Google Distance API isn\'t configured — enter Travel KM and Travel time manually. To enable auto-calc, set the key in <strong>Settings → Integrations</strong>.'
                                .'</div>'
                            ))
                            ->visible(fn (): bool => ! IntegrationStatus::isGoogleDistanceConfigured()),
                        Repeater::make('rows')
                            ->relationship()
                            ->hiddenLabel()
                            ->schema([
                                DatePicker::make('row_date')
                                    ->label('Date')
                                    ->required()
                                    ->columnSpan(1),
                                Select::make('allowance_type_id')
                                    ->label('Meal allowance')
                                    ->options(fn () => AllowanceType::query()
                                        ->where('is_active', true)
                                        ->orderBy('id')
                                        ->pluck('name', 'id'))
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, $state): void {
                                        $type = AllowanceType::find($state);
                                        $set('amount', $type && $type->default_amount !== null
                                            ? (string) $type->default_amount
                                            : '0.00');
                                    })
                                    ->columnSpan(1),
                                TextInput::make('amount')
                                    ->label('Meal $')
                                    ->helperText('Policy auto-fill')
                                    ->numeric()
                                    ->step(0.01)
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->required()
                                    ->readOnly()
                                    ->columnSpan(1),
                                TextInput::make('accommodation_amount')
                                    ->label('Accommodation $')
                                    ->helperText('$50 whānau / friends')
                                    ->numeric()
                                    ->step(0.01)
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->default(0)
                                    ->columnSpan(1),
                                TextInput::make('mileage_km')
                                    ->label('Travel KM')
                                    ->numeric()
                                    ->step(0.1)
                                    ->minValue(0)
                                    ->columnSpan(1),
                                TimePicker::make('travel_time')
                                    ->label('Travel time')
                                    ->seconds(false)
                                    ->columnSpan(1),
                                TextInput::make('description')
                                    ->label('Notes')
                                    ->columnSpan(2),
                            ])
                            ->columns(4)
                            ->defaultItems(1)
                            ->addable()
                            ->deletable()
                            ->reorderable()
                            ->itemLabel(fn (array $state): ?string => isset($state['row_date'])
                                ? (string) $state['row_date']
                                : null),
                    ]),

                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')->rows(3)->columnSpanFull(),
                    ]),
            ]);
    }
}
