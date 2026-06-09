<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\KitAudits\KitAuditResource;
use App\Models\KitAudit;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class FakUpcomingAuditsWidget extends TableWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Upcoming kit audits — next 90 days';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => KitAudit::query()
                ->with(['kitInstance.kitType:id,name', 'kitInstance.customerLocation:id,name'])
                ->whereNotNull('next_audit_date')
                ->whereDate('next_audit_date', '>=', today())
                ->whereDate('next_audit_date', '<=', now()->addDays(90)))
            ->columns([
                TextColumn::make('kitInstance.kitType.name')->label('Kit type')->placeholder('—')->searchable(),
                TextColumn::make('kitInstance.customerLocation.name')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('next_audit_date')
                    ->label('Due')
                    ->date()
                    ->sortable(),
                TextColumn::make('days_left')
                    ->label('Days left')
                    ->state(fn (KitAudit $record): ?int => $record->next_audit_date
                        ? (int) now()->startOfDay()->diffInDays($record->next_audit_date, false)
                        : null)
                    ->badge()
                    ->color(fn (?int $state): string => match (true) {
                        $state === null => 'gray',
                        $state < 0 => 'danger',
                        $state <= 14 => 'warning',
                        default => 'success',
                    }),
            ])
            ->defaultSort('next_audit_date')
            ->paginated([10, 25])
            ->emptyStateHeading('No kit audits due in the next 90 days')
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (KitAudit $record): string => KitAuditResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
