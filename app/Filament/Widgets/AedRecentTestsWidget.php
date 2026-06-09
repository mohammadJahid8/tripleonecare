<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Models\AedAudit;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AedRecentTestsWidget extends TableWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Recent AED audits';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => AedAudit::query()
                ->with(['device:id,serial', 'auditor:id,name']))
            ->columns([
                TextColumn::make('audit_date')->date()->sortable(),
                TextColumn::make('device.serial')->label('Device serial')->placeholder('—')->searchable(),
                TextColumn::make('joules_test_result')
                    ->label('Joules')
                    ->badge()
                    ->color(function (?string $state): string {
                        if ($state === null || $state === '') {
                            return 'gray';
                        }

                        return strtoupper($state) === 'FAIL' ? 'danger' : 'success';
                    })
                    ->placeholder('—'),
                TextColumn::make('auditor.name')->label('Auditor')->toggleable()->placeholder('—'),
            ])
            ->defaultSort('audit_date', 'desc')
            ->paginated([10, 25])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->url(fn (AedAudit $record): string => AedAuditResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
