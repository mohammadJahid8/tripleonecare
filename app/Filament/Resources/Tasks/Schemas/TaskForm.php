<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Task')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull(),
                        Select::make('priority')
                            ->options(TaskPriority::class)
                            ->default(TaskPriority::Medium)
                            ->required()
                            ->native(false),
                        Select::make('status')
                            ->options(TaskStatus::class)
                            ->default(TaskStatus::Open)
                            ->required()
                            ->native(false),
                        DatePicker::make('due_date')
                            ->native(false),
                    ]),

                Section::make('Assignment')
                    ->columns(2)
                    ->schema([
                        Select::make('assignee_id')
                            ->label('Assignee')
                            ->relationship('assignee', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('assigned_by_id')
                            ->label('Assigned by')
                            ->relationship('assignedBy', 'name')
                            ->searchable()
                            ->preload()
                            ->default(fn () => auth()->id())
                            ->required(),
                    ]),

                Section::make('Attachments')
                    ->collapsed(fn (?Task $record): bool => $record === null || $record->attachments()->count() === 0)
                    ->schema([
                        Repeater::make('attachments')
                            ->relationship()
                            ->hiddenLabel()
                            ->addActionLabel('Add file')
                            ->defaultItems(0)
                            ->columns(2)
                            ->schema([
                                FileUpload::make('path')
                                    ->label('File')
                                    ->required()
                                    ->disk('public')
                                    ->directory('task-attachments')
                                    ->visibility('public')
                                    ->maxSize(10240)
                                    ->columnSpanFull(),
                                TextInput::make('original_name')
                                    ->label('Display name')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
