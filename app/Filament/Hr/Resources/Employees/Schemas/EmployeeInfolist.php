<?php

namespace App\Filament\Hr\Resources\Employees\Schemas;

use App\Models\Course;
use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class EmployeeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Employee')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('name'),
                            TextEntry::make('user_type')->label('Type')->badge(),
                            TextEntry::make('email')->icon(Heroicon::OutlinedEnvelope)->copyable(),
                            TextEntry::make('phone')->placeholder('—'),
                            TextEntry::make('department.name')->label('Department')->placeholder('—'),
                            TextEntry::make('region.name')->label('Region')->placeholder('—'),
                            TextEntry::make('directManager.name')->label('Manager')->placeholder('—'),
                            TextEntry::make('onboarding_status')->label('Onboarding')->badge(),
                        ]),
                    ]),
                Section::make('Teaching authorisation')
                    ->schema([
                        TextEntry::make('authorisedCourses')
                            ->label('Authorised to teach')
                            ->state(function (User $record): ?array {
                                $courses = $record->authorisedCourses
                                    ->map(fn (Course $course): string => $course->level
                                        ? "{$course->name} ({$course->level})"
                                        : $course->name)
                                    ->all();

                                return $courses === [] ? null : $courses;
                            })
                            ->badge()
                            ->placeholder('—'),
                    ]),
                Section::make('Staff profile')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('staffProfile.start_date')->label('Start date')->date()->placeholder('—'),
                            TextEntry::make('staffProfile.employment_contract_type')->label('Contract type')->badge()->placeholder('—'),
                            TextEntry::make('staffProfile.work_email')->label('Work email')->placeholder('—'),
                            TextEntry::make('staffProfile.personal_email')->label('Personal email')->placeholder('—'),
                            TextEntry::make('staffProfile.mobile_number')->label('Mobile')->placeholder('—'),
                            IconEntry::make('staffProfile.willing_to_travel')->label('Willing to travel')->boolean(),
                            TextEntry::make('staffProfile.emergency_contact_name')->label('Emergency contact')->placeholder('—'),
                            TextEntry::make('staffProfile.emergency_contact_number')->label('Emergency number')->placeholder('—'),
                            TextEntry::make('staffProfile.home_address')->label('Home address')->columnSpanFull()->placeholder('—'),
                            TextEntry::make('staffProfile.unit_standard_4098_achieved_at')->label('Unit Standard 4098')->date()->placeholder('—'),
                            TextEntry::make('staffProfile.police_vetted_at')->label('Police vetted')->date()->placeholder('—'),
                        ]),
                    ]),
            ]);
    }
}
