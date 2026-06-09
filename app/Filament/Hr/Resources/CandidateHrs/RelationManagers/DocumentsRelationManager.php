<?php

namespace App\Filament\Hr\Resources\CandidateHrs\RelationManagers;

use App\Models\CandidateDocumentHr;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documents';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            Select::make('category')
                ->options(CandidateDocumentHr::CATEGORIES)
                ->default('compliance')
                ->required(),
            TextInput::make('type')->maxLength(255),
            FileUpload::make('file_path')
                ->disk('public')
                ->directory('candidate-documents')
                ->visibility('public')
                ->acceptedFileTypes(['application/pdf', 'image/*'])
                ->required(),
            Select::make('status')
                ->options([
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ])
                ->default('pending'),
            DatePicker::make('expires_at')->label('Expires on'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('category')
                    ->formatStateUsing(fn (?string $state): string => CandidateDocumentHr::CATEGORIES[$state] ?? '—')
                    ->badge(),
                TextColumn::make('type')->toggleable()->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->date()
                    ->color(fn ($state): ?string => $state && $state->isPast() ? 'danger' : null)
                    ->placeholder('—'),
                TextColumn::make('created_at')->label('Uploaded')->since(),
            ])
            ->filters([
                SelectFilter::make('category')->options(CandidateDocumentHr::CATEGORIES),
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ]),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
