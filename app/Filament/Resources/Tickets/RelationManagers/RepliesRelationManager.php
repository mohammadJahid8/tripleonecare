<?php

namespace App\Filament\Resources\Tickets\RelationManagers;

use App\Authorization\CanonicalRoles;
use App\Models\TicketReply;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RepliesRelationManager extends RelationManager
{
    protected static string $relationship = 'replies';

    protected static ?string $title = 'Conversation';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('body')
                    ->required()
                    ->rows(5)
                    ->columnSpanFull(),
                Toggle::make('is_internal')
                    ->label('Internal note (manager-only)')
                    ->visible(function (): bool {
                        $user = auth()->user();

                        return $user instanceof User && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
                    })
                    ->default(false),
                FileUpload::make('attachment_paths')
                    ->label('Attachments')
                    ->multiple()
                    ->visibility('public')
                    ->directory(fn () => 'tickets/'.$this->getOwnerRecord()->getKey())
                    ->maxSize(10240)
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $user = auth()->user();
                if ($user instanceof User && ! $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT])) {
                    $query->where('is_internal', false);
                }

                return $query;
            })
            ->columns([
                IconColumn::make('is_internal')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-o-eye-slash')
                    ->trueColor('warning')
                    ->falseIcon('heroicon-o-chat-bubble-left')
                    ->falseColor('gray'),
                TextColumn::make('user.name')
                    ->label('Author')
                    ->placeholder('—'),
                TextColumn::make('body')
                    ->wrap()
                    ->limit(200),
                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_internal')
                    ->label('Internal notes')
                    ->placeholder('All replies')
                    ->trueLabel('Internal only')
                    ->falseLabel('Public only'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add reply')
                    ->mutateDataUsing(fn (array $data): array => array_merge($data, [
                        'user_id' => auth()->id(),
                    ])),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(function (array $data, TicketReply $record): array {
                        $user = auth()->user();
                        if (! ($user instanceof User && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]))) {
                            $data['is_internal'] = $record->is_internal;
                        }

                        return $data;
                    }),
                DeleteAction::make(),
            ])
            ->defaultSort('created_at');
    }
}
