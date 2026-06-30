<?php

namespace App\Filament\Hr\Resources\Employees\Tables;

use App\Enums\UserType;
use App\Models\Course;
use App\Models\Department;
use App\Models\Region;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('phone')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('region.name')
                    ->label('Region')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('directManager.name')
                    ->label('Manager')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('user_type')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('authorisedCourses')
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
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('staffProfile.start_date')
                    ->label('Start date')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('department_id')
                    ->label('Department')
                    ->options(fn (): array => Department::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('region_id')
                    ->label('Region')
                    ->options(fn (): array => Region::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('user_type')
                    ->label('Type')
                    ->options(UserType::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('name');
    }
}
