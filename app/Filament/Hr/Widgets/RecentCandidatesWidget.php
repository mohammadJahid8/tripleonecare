<?php

namespace App\Filament\Hr\Widgets;

use App\Authorization\CanonicalRoles;
use App\Models\CandidateHr;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Str;

class RecentCandidatesWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole([
            CanonicalRoles::SUPER_ADMIN,
            CanonicalRoles::MANAGEMENT,
            CanonicalRoles::NSO_ADMIN,
            'quality_assurance',
        ]) ?? false;
    }

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent candidates';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                CandidateHr::query()->with(['position', 'source'])->latest()
            )
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('position.name')
                    ->label('Role')
                    ->placeholder('—'),
                TextColumn::make('stage')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ? Str::headline($state) : '—'),
                TextColumn::make('source.name')
                    ->label('Source')
                    ->placeholder('—'),
                TextColumn::make('rating')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Applied')
                    ->since()
                    ->sortable(),
            ]);
    }
}
