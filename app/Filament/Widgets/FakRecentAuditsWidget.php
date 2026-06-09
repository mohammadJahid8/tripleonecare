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

class FakRecentAuditsWidget extends TableWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Recent kit audits';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => KitAudit::query()
                ->with(['kitInstance.kitType:id,name', 'kitInstance.customerLocation:id,name', 'auditor:id,name']))
            ->columns([
                TextColumn::make('audit_date')->date()->sortable(),
                TextColumn::make('kitInstance.kitType.name')->label('Kit type')->placeholder('—')->searchable(),
                TextColumn::make('kitInstance.customerLocation.name')->label('Location')->placeholder('—')->toggleable(),
                TextColumn::make('auditor.name')->label('Auditor')->toggleable()->placeholder('—'),
            ])
            ->defaultSort('audit_date', 'desc')
            ->paginated([10, 25])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (KitAudit $record): string => KitAuditResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
