<?php

namespace App\Filament\Resources\Timesheets\Schemas;

use App\Authorization\CanonicalRoles;
use App\Enums\CostedTo;
use App\Models\Course;
use App\Models\Region;
use App\Models\TimesheetEntry;
use App\Models\User;
use App\Support\StaffName;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TimesheetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Staff member')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('user_id')
                                ->label('Submitted by')
                                ->options(fn () => User::query()
                                    ->withoutGlobalScope('belongsToRegion')
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->pluck('name', 'id'))
                                ->default(fn () => auth()->id())
                                ->disabled(fn (): bool => ! self::isSiteAdmin())
                                ->dehydrated()
                                ->required()
                                ->searchable()
                                ->live()
                                ->columnSpan(1),
                            Placeholder::make('first_name')
                                ->label('First name')
                                ->content(fn (Get $get): string => self::namePart($get('user_id'), 'first')),
                            Placeholder::make('surname')
                                ->label('Surname')
                                ->content(fn (Get $get): string => self::namePart($get('user_id'), 'surname')),
                        ]),
                    ]),

                Section::make('Line items')
                    ->description('Add a line for each work segment. Save as a draft to finish later, or submit for your manager to approve.')
                    ->schema([
                        Repeater::make('entries')
                            ->relationship()
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(2)->schema([
                                    DatePicker::make('work_date')
                                        ->label('Date')
                                        ->default(now())
                                        ->required()
                                        ->columnSpan(1),
                                    Select::make('costed_to')
                                        ->label('Costed to')
                                        ->options(CostedTo::class)
                                        ->required()
                                        ->live()
                                        ->columnSpan(1),
                                    Select::make('course_id')
                                        ->label('Course completed')
                                        ->options(fn () => Course::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                        ->searchable()
                                        ->preload()
                                        ->live()
                                        ->visible(fn (Get $get): bool => self::isTraining($get('costed_to')))
                                        ->columnSpan(1),
                                    Placeholder::make('course_time')
                                        ->label('Course time')
                                        ->content(fn (Get $get): string => self::courseHours($get('course_id')))
                                        ->visible(fn (Get $get): bool => self::isTraining($get('costed_to')))
                                        ->columnSpan(1),
                                    Toggle::make('setup_before')
                                        ->label('Add setup time before course (+30 min)')
                                        ->live()
                                        ->visible(fn (Get $get): bool => self::isTraining($get('costed_to')))
                                        ->columnSpan(1),
                                    Toggle::make('set_down_after')
                                        ->label('Add set-down time after course (+30 min)')
                                        ->live()
                                        ->visible(fn (Get $get): bool => self::isTraining($get('costed_to')))
                                        ->columnSpan(1),
                                    Select::make('region_id')
                                        ->label('Home costing')
                                        ->options(fn () => Region::query()->orderBy('name')->pluck('name', 'id'))
                                        ->searchable()
                                        ->columnSpan(1),
                                    TimePicker::make('start_time')
                                        ->label('Start time')
                                        ->seconds(false)
                                        ->format('H:i')
                                        ->displayFormat('H:i')
                                        ->visible(fn (Get $get): bool => self::tracksTime($get('costed_to')))
                                        ->columnSpan(1),
                                    TimePicker::make('end_time')
                                        ->label('End time')
                                        ->seconds(false)
                                        ->format('H:i')
                                        ->displayFormat('H:i')
                                        ->visible(fn (Get $get): bool => self::tracksTime($get('costed_to')))
                                        ->columnSpan(1),
                                    Select::make('break_minutes')
                                        ->label('Break time')
                                        ->options([
                                            15 => '15 mins',
                                            30 => '30 mins',
                                            45 => '45 mins',
                                            60 => '60 mins',
                                        ])
                                        ->visible(fn (Get $get): bool => self::tracksTime($get('costed_to')))
                                        ->columnSpan(1),
                                    Placeholder::make('worked_hours')
                                        ->label('Worked hours')
                                        ->content(fn (Get $get): string => self::workedHours($get))
                                        ->visible(fn (Get $get): bool => self::tracksTime($get('costed_to')))
                                        ->columnSpan(1),
                                    Textarea::make('comments')
                                        ->rows(2)
                                        ->columnSpanFull(),
                                ]),
                            ])
                            ->itemLabel(fn (array $state): ?string => self::itemLabel($state))
                            ->collapsible()
                            ->defaultItems(1)
                            ->addActionLabel('Add line item')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function isSiteAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
    }

    private static function namePart(mixed $userId, string $key): string
    {
        // Bypass the region scope so the submitter's name resolves for any viewer.
        $user = $userId
            ? User::withoutGlobalScope('belongsToRegion')->with('staffProfile')->find($userId)
            : auth()->user();

        $part = StaffName::parts($user instanceof User ? $user : null)[$key] ?? '';

        return $part !== '' ? $part : '—';
    }

    private static function courseHours(mixed $courseId): string
    {
        if (! $courseId) {
            return '—';
        }

        $hours = Course::query()->whereKey($courseId)->value('standard_hours');

        return $hours !== null ? self::formatHours((float) $hours) : '—';
    }

    private static function tracksTime(mixed $costedTo): bool
    {
        $enum = $costedTo instanceof CostedTo ? $costedTo : CostedTo::tryFrom((string) $costedTo);

        return $enum?->tracksTime() ?? true;
    }

    private static function isTraining(mixed $costedTo): bool
    {
        $enum = $costedTo instanceof CostedTo ? $costedTo : CostedTo::tryFrom((string) $costedTo);

        return $enum === CostedTo::Training;
    }

    private static function workedHours(Get $get): string
    {
        $break = $get('break_minutes');

        // Setup-before / set-down-after each add a fixed block of minutes (Training only).
        $extra = self::isTraining($get('costed_to'))
            ? (($get('setup_before') ? TimesheetEntry::SETUP_MINUTES : 0)
                + ($get('set_down_after') ? TimesheetEntry::SETUP_MINUTES : 0))
            : 0;

        $hours = TimesheetEntry::computeWorkedHours(
            $get('start_time'),
            $get('end_time'),
            is_numeric($break) ? (int) $break : null,
            $extra,
        );

        return $hours === null ? '—' : self::formatHours($hours);
    }

    private static function formatHours(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 2), '0'), '.').' hrs';
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function itemLabel(array $state): string
    {
        $date = $state['work_date'] ?? null;
        $costed = $state['costed_to'] ?? null;
        $enum = $costed instanceof CostedTo
            ? $costed
            : (($costed === null || $costed === '') ? null : CostedTo::tryFrom((string) $costed));

        $dateLabel = match (true) {
            $date instanceof \DateTimeInterface => $date->format('Y-m-d'),
            is_string($date) && $date !== '' => substr($date, 0, 10),
            default => null,
        };

        $parts = array_filter([$dateLabel, $enum?->getLabel()]);

        return $parts === [] ? 'Line item' : implode(' · ', $parts);
    }
}
