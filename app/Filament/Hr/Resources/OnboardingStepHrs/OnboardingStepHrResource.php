<?php

namespace App\Filament\Hr\Resources\OnboardingStepHrs;

use App\Filament\Hr\Resources\OnboardingStepHrs\Pages\ManageOnboardingStepHrs;
use App\Models\OnboardingStepHr;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class OnboardingStepHrResource extends Resource
{
    protected static ?string $model = OnboardingStepHr::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Onboarding';

    protected static ?string $navigationLabel = 'Checklists';

    protected static ?int $navigationSort = 33;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(160),
            Textarea::make('description')->rows(3)->maxLength(1000),
            Select::make('category')
                ->options([
                    'document' => 'Document',
                    'internal' => 'Internal',
                    'equipment' => 'Equipment',
                    'induction' => 'Induction',
                ])
                ->required(),
            Select::make('applies_to')
                ->options([
                    'all' => 'All',
                    'admin' => 'Admin',
                    'trainer' => 'Trainer',
                ])
                ->default('all')
                ->required(),
            Select::make('responsible_role')
                ->options([
                    'MD' => 'MD', 'GM' => 'GM', 'NTM' => 'NTM',
                    'TL-OPS' => 'TL-OPS', 'QA' => 'QA', 'ACC' => 'ACC', 'IT' => 'IT',
                ])
                ->placeholder('—'),
            TextInput::make('sort_order')->integer()->default(0),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->wrap(),
                TextColumn::make('category')->badge(),
                TextColumn::make('applies_to')->badge(),
                TextColumn::make('responsible_role')->placeholder('—')->toggleable(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageOnboardingStepHrs::route('/'),
        ];
    }
}
