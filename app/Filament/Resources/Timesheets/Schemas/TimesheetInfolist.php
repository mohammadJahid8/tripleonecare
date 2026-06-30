<?php

namespace App\Filament\Resources\Timesheets\Schemas;

use App\Authorization\CanonicalRoles;
use App\Models\User;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TimesheetInfolist
{
    private static function canSeePayroll(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->hasAnyRole([
                CanonicalRoles::SUPER_ADMIN,
                CanonicalRoles::MANAGEMENT,
                CanonicalRoles::NSO_ACCOUNTS,
            ]);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Timesheet')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('user.name')->label('Staff member'),
                            TextEntry::make('pay_group')->label('Pay group')->badge()->placeholder('—')
                                ->visible(fn (): bool => self::canSeePayroll()),
                            TextEntry::make('employee_code')->label('Employee code')->placeholder('—')
                                ->visible(fn (): bool => self::canSeePayroll()),
                            TextEntry::make('status')->badge(),
                            TextEntry::make('submitted_at')->dateTime('Y-m-d H:i')->placeholder('—'),
                            TextEntry::make('reviewer.name')->label('Reviewed by')->placeholder('—'),
                            TextEntry::make('reviewed_at')->dateTime('Y-m-d H:i')->placeholder('—'),
                            TextEntry::make('review_comment')->label('Review comment')->placeholder('—')->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Line items')
                    ->schema([
                        RepeatableEntry::make('entries')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(4)->schema([
                                    TextEntry::make('work_date')->label('Date')->date(),
                                    TextEntry::make('costed_to')->label('Costed to')->badge(),
                                    TextEntry::make('course.name')->label('Course completed')->placeholder('—'),
                                    TextEntry::make('region.name')->label('Home costing')->placeholder('—'),
                                    TextEntry::make('start_time')->label('Start')->placeholder('—'),
                                    TextEntry::make('end_time')->label('End')->placeholder('—'),
                                    TextEntry::make('break_minutes')->label('Break hours')->placeholder('—')
                                        ->formatStateUsing(fn (?int $state): ?string => $state !== null ? rtrim(rtrim(number_format($state / 60, 2), '0'), '.') : null),
                                    TextEntry::make('worked_hours')->label('Worked hours')->placeholder('—'),
                                    TextEntry::make('course_hours')->label('Course time')->placeholder('—'),
                                    TextEntry::make('comments')->placeholder('—')->columnSpanFull(),
                                ]),
                            ]),
                    ]),
            ]);
    }
}
