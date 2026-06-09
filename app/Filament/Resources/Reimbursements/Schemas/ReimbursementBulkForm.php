<?php

namespace App\Filament\Resources\Reimbursements\Schemas;

use App\Authorization\CanonicalRoles;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReimbursementBulkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Submitter')
                    ->schema([
                        Select::make('user_id')
                            ->label('Submitted by')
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
                            ->preload(),
                    ]),

                Section::make('Expenses')
                    ->description('Add as many expenses as you need — each line becomes its own reimbursement record.')
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel('Add another expense')
                            ->schema([
                                DatePicker::make('expense_date')
                                    ->label('Date of expense')
                                    ->default(now())
                                    ->required()
                                    ->columnSpan(1),
                                TextInput::make('amount')
                                    ->numeric()
                                    ->step(0.01)
                                    ->prefix('$')
                                    ->minValue(0)
                                    ->required()
                                    ->columnSpan(1),
                                FileUpload::make('receipt_path')
                                    ->label('Receipt')
                                    ->disk('public')
                                    ->directory('reimbursements')
                                    ->visibility('public')
                                    ->maxSize(10240)
                                    ->columnSpan(2),
                                Textarea::make('reason')
                                    ->required()
                                    ->rows(3)
                                    ->columnSpan(2),
                            ])
                            ->itemLabel(function (array $state): ?string {
                                $date = $state['expense_date'] ?? null;
                                $amount = $state['amount'] ?? null;

                                if (! $date && ! $amount) {
                                    return null;
                                }

                                return trim(($date ?: '—').' · $'.($amount ?: '0.00'));
                            }),
                    ]),
            ]);
    }
}
