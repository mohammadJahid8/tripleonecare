<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Authorization\CanonicalRoles;
use App\Enums\EmploymentContractType;
use App\Enums\OnboardingStatus;
use App\Enums\UserType;
use App\Models\CandidateHr;
use App\Models\Course;
use App\Models\Qualification;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Profile')
                    ->columns(3)
                    ->schema([
                        AdminPanelProvider::configureAvatarUpload(FileUpload::make('avatar_url'))
                            ->columnSpan(1),
                        Grid::make(2)
                            ->columnSpan(2)
                            ->schema([
                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('email')
                                    ->label('Email address')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('phone')
                                    ->tel()
                                    ->maxLength(50),
                                Toggle::make('is_active')
                                    ->label('Active')
                                    ->default(true)
                                    ->inline(false),
                            ]),
                    ]),

                Section::make('Assignment')
                    ->columns(2)
                    ->schema([
                        Select::make('user_type')
                            ->label('User type')
                            ->helperText('Identity, controls which portal the user can log into. Roles below control authority within a portal.')
                            ->options(UserType::class)
                            ->default(UserType::Employee->value)
                            ->required()
                            ->live()
                            ->columnSpanFull(),
                        Select::make('candidate_id')
                            ->label('Linked candidate')
                            ->helperText('Required for candidate users so they can see their onboarding at /candidate.')
                            ->options(fn () => CandidateHr::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->visible(fn (Get $get): bool => $get('user_type') === UserType::Candidate->value)
                            ->required(fn (Get $get): bool => $get('user_type') === UserType::Candidate->value)
                            ->columnSpanFull(),
                        Select::make('department_id')
                            ->label('Department')
                            ->relationship('department', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('region_id')
                            ->label('Region')
                            ->relationship('region', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('direct_manager_id')
                            ->label('Direct manager')
                            ->helperText('Used for reimbursement approvals, leave requests, and escalations.')
                            ->relationship(
                                'directManager',
                                'name',
                                modifyQueryUsing: fn ($query) => $query->where('is_active', true),
                            )
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                        Select::make('roles')
                            ->label('Roles')
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => CanonicalRoles::label($record->name))
                            ->preload()
                            ->columnSpanFull(),
                        Select::make('onboarding_status')
                            ->label('Onboarding status')
                            ->options(OnboardingStatus::class)
                            ->default(OnboardingStatus::Pending->value)
                            ->required(),
                    ]),

                Section::make('Credentials')
                    ->columns(2)
                    ->schema([
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->dehydrateStateUsing(fn (string $state) => Hash::make($state))
                            ->required(fn (string $operation) => $operation === 'create')
                            ->confirmed()
                            ->minLength(8),
                        TextInput::make('password_confirmation')
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->required(fn (string $operation) => $operation === 'create')
                            ->minLength(8),
                    ]),

                Section::make('Staff profile')
                    ->description('Canonical profile that follows the person from candidate to user.')
                    ->schema([
                        Repeater::make('staffProfile')
                            ->relationship()
                            ->maxItems(1)
                            ->defaultItems(0)
                            ->addActionLabel('Create staff profile')
                            ->schema([
                                Section::make('Contact')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('full_name')->required()->maxLength(255),
                                        TextInput::make('mobile_number')->tel()->maxLength(50),
                                        TextInput::make('personal_email')->email()->maxLength(255),
                                        TextInput::make('work_email')->email()->maxLength(255),
                                        TextInput::make('emergency_contact_name')->maxLength(255),
                                        TextInput::make('emergency_contact_number')->tel()->maxLength(50),
                                        Textarea::make('home_address')->columnSpanFull()->rows(2),
                                    ]),
                                Section::make('Employment')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('region_id')
                                            ->label('Region')
                                            ->relationship('region', 'name')
                                            ->searchable()
                                            ->preload(),
                                        DatePicker::make('start_date'),
                                        Select::make('employment_contract_type')
                                            ->label('Contract type')
                                            ->options(EmploymentContractType::class),
                                        Toggle::make('willing_to_travel')->inline(false),
                                        TextInput::make('airpoints_number')->maxLength(50),
                                        TextInput::make('qantas_number')->maxLength(50),
                                    ]),
                                Section::make('Compliance')
                                    ->columns(2)
                                    ->schema([
                                        DateTimePicker::make('unit_standard_4098_achieved_at')
                                            ->label('Unit standard 4098 achieved at'),
                                        DateTimePicker::make('police_vetted_at')
                                            ->label('Police vetted at'),
                                    ]),
                                Section::make('Qualifications')
                                    ->schema([
                                        Repeater::make('qualifications')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->schema([
                                                Select::make('qualification_id')
                                                    ->label('Qualification')
                                                    ->options(fn () => Qualification::query()
                                                        ->where('is_active', true)
                                                        ->orderBy('name')
                                                        ->pluck('name', 'id'))
                                                    ->required()
                                                    ->columnSpan(1),
                                                DatePicker::make('awarded_at')->columnSpan(1),
                                                DatePicker::make('expires_at')->columnSpan(1),
                                                FileUpload::make('evidence_file')
                                                    ->disk('public')
                                                    ->directory('qualifications')
                                                    ->visibility('public')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(3)
                                            ->columnSpanFull()
                                            ->addActionLabel('Add qualification'),
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Teaching authorisation')
                    ->description('Course levels this employee is authorised to teach.')
                    ->schema([
                        Select::make('authorisedCourses')
                            ->label('Authorised to teach')
                            ->relationship('authorisedCourses', 'name', modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('name'))
                            ->getOptionLabelFromRecordUsing(fn (Course $record): string => $record->level ? "{$record->name} ({$record->level})" : $record->name)
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->helperText('Pick the courses (and levels) this employee may deliver.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
