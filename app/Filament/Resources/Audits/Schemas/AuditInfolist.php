<?php

namespace App\Filament\Resources\Audits\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AuditInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Event')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('When')
                            ->dateTime(),
                        TextEntry::make('user.name')
                            ->label('User')
                            ->placeholder('System'),
                        TextEntry::make('event')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'created' => 'success',
                                'updated' => 'info',
                                'deleted' => 'danger',
                                'restored' => 'warning',
                                default => 'gray',
                            }),
                        TextEntry::make('auditable_type')
                            ->label('Model')
                            ->formatStateUsing(fn (?string $state): ?string => $state ? class_basename($state) : null),
                        TextEntry::make('auditable_id')
                            ->label('Record ID'),
                        TextEntry::make('tags')
                            ->placeholder('—'),
                    ]),

                Section::make('Changes')
                    ->columns(2)
                    ->schema([
                        KeyValueEntry::make('old_values')
                            ->label('Before')
                            ->keyLabel('Field')
                            ->valueLabel('Old value')
                            ->placeholder('No previous values'),
                        KeyValueEntry::make('new_values')
                            ->label('After')
                            ->keyLabel('Field')
                            ->valueLabel('New value')
                            ->placeholder('No new values'),
                    ]),

                Section::make('Request')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('url')
                            ->columnSpanFull()
                            ->placeholder('—')
                            ->copyable(),
                        TextEntry::make('ip_address')
                            ->label('IP')
                            ->placeholder('—'),
                        TextEntry::make('user_agent')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
