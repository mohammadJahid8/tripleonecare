<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Models\AedAudit;
use App\Support\ExpiryColor;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AedUpcomingTestsWidget extends TableWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Upcoming AED audits — next 90 days';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => AedAudit::query()
                ->with(['device.customerLocation:id,name', 'device:id,serial,customer_location_id'])
                ->whereNotNull('next_audit_date')
                ->whereDate('next_audit_date', '>=', today())
                ->whereDate('next_audit_date', '<=', now()->addDays(90)))
            ->columns([
                TextColumn::make('device.serial')->label('Device serial')->searchable()->placeholder('—'),
                TextColumn::make('device.customerLocation.name')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('next_audit_date')
                    ->label('Due')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => ExpiryColor::forDate($state ? Carbon::parse($state) : null))
                    ->formatStateUsing(fn ($state): string => ExpiryColor::forDateLabel($state ? Carbon::parse($state) : null)),
            ])
            ->defaultSort('next_audit_date')
            ->paginated([10, 25])
            ->emptyStateHeading('No AED audits due in the next 90 days')
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (AedAudit $record): string => AedAuditResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
