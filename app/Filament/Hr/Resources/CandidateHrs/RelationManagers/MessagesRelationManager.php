<?php

namespace App\Filament\Hr\Resources\CandidateHrs\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Messages';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')->rows(3)->required()->maxLength(2000)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('body')
            ->columns([
                IconColumn::make('is_from_candidate')
                    ->label('From')
                    ->boolean()
                    ->trueIcon('heroicon-o-user')
                    ->falseIcon('heroicon-o-shield-check'),
                TextColumn::make('sender.name')->label('Sender')->placeholder('System'),
                TextColumn::make('body')->wrap()->limit(120),
                TextColumn::make('read_at')->label('Read')->dateTime()->placeholder('Unread'),
                TextColumn::make('created_at')->label('Sent')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Send message')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['sender_id'] = auth()->id();
                        $data['is_from_candidate'] = false;

                        return $data;
                    }),
            ])
            ->recordActions([DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
