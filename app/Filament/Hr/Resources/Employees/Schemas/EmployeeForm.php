<?php

namespace App\Filament\Hr\Resources\Employees\Schemas;

use App\Enums\OnboardingStatus;
use App\Enums\UserType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Employee management form for the candidate portal (super_admin / management / QA).
 * Covers the core employee fields. Deliberately excludes roles, passwords, and
 * teaching authorisation (super-admin-only on the admin Users form); the deeper
 * staff-profile fields are also managed there.
 */
class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Profile')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('email')->label('Email address')->email()->required()->unique(ignoreRecord: true)->maxLength(255),
                        TextInput::make('phone')->tel()->maxLength(50),
                        Toggle::make('is_active')->label('Active')->inline(false),
                    ]),
                Section::make('Assignment')
                    ->columns(2)
                    ->schema([
                        Select::make('user_type')->label('User type')->options(UserType::class)->required(),
                        Select::make('onboarding_status')->label('Onboarding status')->options(OnboardingStatus::class)->required(),
                        Select::make('department_id')->label('Department')->relationship('department', 'name')->searchable()->preload(),
                        Select::make('region_id')->label('Region')->relationship('region', 'name')->searchable()->preload(),
                        Select::make('direct_manager_id')
                            ->label('Direct manager')
                            ->relationship('directManager', 'name', modifyQueryUsing: fn ($query) => $query->where('is_active', true))
                            ->searchable()
                            ->preload(),
                    ]),
            ]);
    }
}
