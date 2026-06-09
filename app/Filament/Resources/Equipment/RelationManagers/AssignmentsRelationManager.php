<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use App\Models\EquipmentAssignment;
use App\Services\PdfReportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    protected static ?string $title = 'Checkout history';

    /** @var array<string, string> */
    private const CONDITIONS = [
        'new' => 'New',
        'good' => 'Good',
        'fair' => 'Fair',
        'poor' => 'Poor',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Checkout')
                ->columns(2)
                ->schema([
                    Select::make('user_id')
                        ->label('Holder')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    DateTimePicker::make('checked_out_at')
                        ->required()
                        ->default(now()),
                    Select::make('condition_on_checkout')
                        ->options(self::CONDITIONS)
                        ->default('good')
                        ->native(false),
                    FileUpload::make('photos_checkout')
                        ->image()
                        ->multiple()
                        ->visibility('public')
                        ->columnSpanFull(),
                    Textarea::make('notes')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
            Section::make('Return')
                ->columns(2)
                ->schema([
                    DateTimePicker::make('returned_at'),
                    Select::make('condition_on_return')
                        ->options(self::CONDITIONS)
                        ->native(false),
                    FileUpload::make('photos_return')
                        ->image()
                        ->multiple()
                        ->visibility('public')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Holder')
                    ->searchable(),
                TextColumn::make('checked_out_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('returned_at')
                    ->dateTime()
                    ->placeholder('Held')
                    ->badge()
                    ->color(fn ($state) => $state === null ? 'warning' : 'gray'),
                TextColumn::make('condition_on_checkout')
                    ->label('Out')
                    ->toggleable(),
                TextColumn::make('condition_on_return')
                    ->label('In')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Check out')
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->visible(fn (): bool => ! $this->getOwnerRecord()->isAssigned()),
            ])
            ->recordActions([
                self::markReturnedAction(),
                self::printCheckoutSheetAction(),
            ])
            ->defaultSort('checked_out_at', 'desc');
    }

    protected static function markReturnedAction(): Action
    {
        return Action::make('markReturned')
            ->label('Mark returned')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->visible(fn (EquipmentAssignment $record): bool => $record->returned_at === null)
            ->schema([
                Select::make('condition_on_return')
                    ->options(self::CONDITIONS)
                    ->default('good')
                    ->native(false)
                    ->required(),
                FileUpload::make('photos_return')
                    ->image()
                    ->multiple()
                    ->visibility('public'),
                Textarea::make('notes')
                    ->rows(3),
            ])
            ->action(function (array $data, EquipmentAssignment $record): void {
                $record->update([
                    'returned_at' => now(),
                    'condition_on_return' => $data['condition_on_return'],
                    'photos_return' => $data['photos_return'] ?? null,
                    'notes' => $data['notes'] ?? $record->notes,
                ]);

                Notification::make()
                    ->title('Equipment returned')
                    ->success()
                    ->send();
            });
    }

    protected static function printCheckoutSheetAction(): Action
    {
        return Action::make('printCheckoutSheet')
            ->label('Print checkout sheet')
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->color('gray')
            ->action(function (EquipmentAssignment $record): StreamedResponse {
                $record->loadMissing(['equipment', 'user']);

                $pdf = app(PdfReportService::class)->render(
                    view: 'pdf.equipment.checkout-sheet',
                    data: ['assignment' => $record],
                );

                $filename = "equipment-checkout-{$record->id}.pdf";

                return response()->streamDownload(
                    fn () => print ($pdf),
                    $filename,
                    ['Content-Type' => 'application/pdf'],
                );
            });
    }
}
