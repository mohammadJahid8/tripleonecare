<?php

namespace App\Filament\Hr\Resources\PolicyHrs\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PolicyHrForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Policy')
                ->columnSpanFull()
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('title')->required()->maxLength(200)->columnSpan(2),
                        TextInput::make('version')->maxLength(32)->columnSpan(1),
                    ]),
                    Textarea::make('summary')->rows(3)->maxLength(2000),
                    FileUpload::make('file_path')
                        ->label('Policy file')
                        ->disk('public')
                        ->directory('hr/policies')
                        ->visibility('private')
                        ->acceptedFileTypes(['application/pdf']),
                    Grid::make(2)->schema([
                        Toggle::make('requires_acknowledgement')->default(true),
                        Toggle::make('is_active')->default(true),
                    ]),
                ]),
        ]);
    }
}
