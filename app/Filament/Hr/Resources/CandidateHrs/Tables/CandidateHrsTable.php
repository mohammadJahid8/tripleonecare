<?php

namespace App\Filament\Hr\Resources\CandidateHrs\Tables;

use App\Filament\Hr\Actions\GenerateCandidateLoginAction;
use App\Models\CandidateHr;
use App\Models\MessageHr;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CandidateHrsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('position.name')->label('Position')->searchable()->placeholder('—'),
                TextColumn::make('stage')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'received_cv' => 'gray',
                        'interview' => 'info',
                        'confirmation_of_interest' => 'warning',
                        'letter_of_offer' => 'success',
                        'vetting' => 'primary',
                        'unit_standard_4098' => 'primary',
                        'hired' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('rating')->icon(Heroicon::OutlinedStar)->sortable()->placeholder('—'),
                TextColumn::make('source.name')->label('Source')->placeholder('—'),
                TextColumn::make('location')->placeholder('—'),
                TextColumn::make('created_at')->label('Applied date')->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('stage')->options([
                    'received_cv' => 'Received CV',
                    'interview' => 'Interview',
                    'confirmation_of_interest' => 'Confirmation of Interest',
                    'letter_of_offer' => 'Letter of Offer',
                    'vetting' => 'Vetting',
                    'unit_standard_4098' => 'Unit Standard 4098',
                    'hired' => 'Hired',
                ]),
                SelectFilter::make('candidate_type_id')
                    ->label('Type')
                    ->relationship('type', 'name'),
                SelectFilter::make('candidate_source_id')
                    ->label('Source')
                    ->relationship('source', 'name'),
            ])
            ->recordActions([
                Action::make('sendMessage')
                    ->label('Send message')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('primary')
                    ->modalHeading(fn (CandidateHr $record): string => "Send message to {$record->name}")
                    ->schema([
                        Textarea::make('body')
                            ->label('Message')
                            ->rows(4)
                            ->required()
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ])
                    ->action(function (CandidateHr $record, array $data): void {
                        MessageHr::create([
                            'candidate_id' => $record->id,
                            'sender_id' => auth()->id(),
                            'is_from_candidate' => false,
                            'body' => $data['body'],
                        ]);

                        Notification::make()
                            ->title('Message sent')
                            ->success()
                            ->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
                GenerateCandidateLoginAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
