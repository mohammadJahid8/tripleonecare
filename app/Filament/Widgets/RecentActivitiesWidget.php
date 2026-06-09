<?php

namespace App\Filament\Widgets;

use App\Authorization\CanonicalRoles;
use App\Enums\CrmActivityType;
use App\Filament\Concerns\HasShieldVisibility;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\Deal;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentActivitiesWidget extends TableWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Recent CRM activity';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->scopedQuery())
            ->columns([
                TextColumn::make('type')
                    ->badge()
                    ->icon(fn (CrmActivityType $state): Heroicon => $state->getIcon()),
                TextColumn::make('title')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('subject_label')
                    ->label('Linked to')
                    ->state(fn (CrmActivity $record): string => match (true) {
                        $record->subject_type === Contact::class => 'Contact: '.($record->subject?->name ?? '—'),
                        $record->subject_type === Deal::class => 'Deal: '.($record->subject?->name ?? '—'),
                        default => '—',
                    }),
                TextColumn::make('user.name')
                    ->label('By')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('occurred_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('No activity logged');
    }

    private function scopedQuery(): Builder
    {
        $query = CrmActivity::query()->with(['user:id,name', 'subject']);
        $user = auth()->user();

        if ($user instanceof User
            && $user->hasRole(CanonicalRoles::OFFICE_ADMIN)
            && ! $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT])
        ) {
            $contactIds = Contact::query()->where('owner_id', $user->id)->pluck('id');
            $dealIds = Deal::query()->where('owner_id', $user->id)->pluck('id');

            $query->where(function (Builder $q) use ($user, $contactIds, $dealIds): void {
                $q->where('user_id', $user->id)
                    ->orWhere(function (Builder $q2) use ($contactIds): void {
                        $q2->where('subject_type', Contact::class)
                            ->whereIn('subject_id', $contactIds);
                    })
                    ->orWhere(function (Builder $q2) use ($dealIds): void {
                        $q2->where('subject_type', Deal::class)
                            ->whereIn('subject_id', $dealIds);
                    });
            });
        }

        return $query;
    }
}
