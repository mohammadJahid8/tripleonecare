<?php

namespace App\Filament\Resources\Timesheets\Schemas;

use App\Authorization\CanonicalRoles;
use App\Enums\CostedTo;
use App\Enums\PayGroup;
use App\Models\Course;
use App\Models\Region;
use App\Models\TimesheetEntry;
use App\Models\User;
use App\Support\StaffName;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                                ->afterStateUpdated(function (Set $set, Get $get): void {
                                    // Auto-fill every line's Home costing from the selected
                                    // staff member's region (their home costing).
                                    $regionId = self::userRegionId($get('user_id'));

                                    foreach (array_keys($get('entries') ?? []) as $key) {
                                        $set("entries.{$key}.region_id", $regionId);
                                    }
                                })
                                ->columnSpan(1),
                            Placeholder::make('first_name')
                                ->label('First name')
                                ->content(fn (Get $get): string => self::namePart($get('user_id'), 'first')),
                            Placeholder::make('surname')
                                ->label('Surname')
                                ->content(fn (Get $get): string => self::namePart($get('user_id'), 'surname')),
                        ]),
                    ]),

                Section::make('Payroll')
                    ->description('Set by accounts / management / admin for the payroll export. Not shown when creating a timesheet.')
                    ->visible(fn (string $operation): bool => $operation === 'edit' && self::canSetPayroll())
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('pay_group')
                                ->label('Pay group')
                                ->options(PayGroup::class)
                                ->columnSpan(1),
                            TextInput::make('employee_code')
                                ->label('Employee code')
                                ->maxLength(50)
                                ->columnSpan(1),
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
                                    Select::make('region_id')
                                        ->label('Home costing')
                                        ->options(fn () => Region::query()->orderBy('name')->pluck('name', 'id'))
                                        ->default(fn (Get $get) => self::userRegionId($get('../../user_id')))
                                        ->searchable()
                                        ->columnSpanFull(),
                                    Select::make('costed_to')
                                        ->label('Costed to')
                                        ->options(fn (): array => collect(CostedTo::cases())
                                            ->mapWithKeys(fn (CostedTo $category): array => [$category->value => $category->getLabel()])
                                            ->all())
                                        ->required()
                                        ->live()
                                        ->columnSpanFull(),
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
                                        ->label('Break hours')
                                        ->options([
                                            15 => '0.25',
                                            30 => '0.5',
                                        ])
                                        ->visible(fn (Get $get): bool => self::isBreakEligible($get('costed_to')))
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
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                if (is_array($value) && ($message = self::overlapError($value)) !== null) {
                                    $fail($message);
                                }
                            })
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
            && $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT]);
    }

    /**
     * Pay group + employee code are payroll fields set by admin / management /
     * accounts and hidden from employees.
     */
    private static function canSetPayroll(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->hasAnyRole([
                CanonicalRoles::SUPER_ADMIN,
                CanonicalRoles::MANAGEMENT,
                CanonicalRoles::NSO_ACCOUNTS,
            ]);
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

    private static function isBreakEligible(mixed $costedTo): bool
    {
        $enum = $costedTo instanceof CostedTo ? $costedTo : CostedTo::tryFrom((string) $costedTo);

        return in_array($enum, [CostedTo::Training, CostedTo::Events], true);
    }

    /**
     * Block two line items that share a date and overlap in time — a person can't be
     * in two functions at once (e.g. training 08:30–09:00 and travel 08:30–09:00).
     *
     * @param  array<int|string, mixed>  $entries
     */
    private static function overlapError(array $entries): ?string
    {
        $byDate = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $date = $entry['work_date'] ?? null;
            $start = self::toMinutes($entry['start_time'] ?? null);
            $end = self::toMinutes($entry['end_time'] ?? null);

            if ($date === null || $start === null || $end === null) {
                continue;
            }

            $dateKey = is_string($date) ? substr($date, 0, 10) : (string) $date;

            foreach ($byDate[$dateKey] ?? [] as $existing) {
                if ($start < $existing['end'] && $existing['start'] < $end) {
                    return "Two line items on {$dateKey} overlap in time — a person can't be in two functions at once. Adjust the times.";
                }
            }

            $byDate[$dateKey][] = ['start' => $start, 'end' => $end];
        }

        return null;
    }

    private static function toMinutes(mixed $time): ?int
    {
        if (! is_string($time) || $time === '') {
            return null;
        }

        $parts = explode(':', $time);

        if (count($parts) < 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            return null;
        }

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }

    private static function workedHours(Get $get): string
    {
        $break = $get('break_minutes');

        $hours = TimesheetEntry::computeWorkedHours(
            $get('start_time'),
            $get('end_time'),
            is_numeric($break) ? (int) $break : null,
        );

        return $hours === null ? '—' : self::formatHours($hours);
    }

    /**
     * The selected staff member's region id (their home costing), resolved
     * regardless of the viewer's own region scope.
     */
    private static function userRegionId(mixed $userId): ?int
    {
        if (! $userId) {
            return null;
        }

        $regionId = User::withoutGlobalScope('belongsToRegion')
            ->whereKey($userId)
            ->value('region_id');

        return $regionId !== null ? (int) $regionId : null;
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
