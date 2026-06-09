<?php

namespace App\Filament\Resources\Reimbursements\Schemas;

use App\Authorization\CanonicalRoles;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReimbursementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()->schema([
                    Grid::make(2)->schema([
                        Select::make('user_id')
                            ->label('Submitted by')
                            ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->default(fn () => auth()->id())
                            ->disabled(fn (): bool => ! auth()->user()?->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]))
                            ->dehydrated()
                            ->required()
                            ->searchable()
                            ->columnSpan(1),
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
                            ->columnSpan(1),
                        Textarea::make('reason')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                ]),
            ]);
    }
}
