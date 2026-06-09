<?php

namespace App\Filament\Resources\Schedules\Schemas;

use App\Authorization\CanonicalRoles;
use App\Models\Schedule;
use App\Models\User;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Schedule')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('instructor_id')
                            ->label('Instructor')
                            ->options(fn () => User::query()
                                ->whereHas('roles', fn (Builder $q) => $q->where('name', CanonicalRoles::TRAINER))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),
                        Select::make('region_id')
                            ->label('Region')
                            ->relationship('region', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),
                        DateTimePicker::make('starts_at')
                            ->seconds(false)
                            ->required()
                            ->native(false),
                        DateTimePicker::make('ends_at')
                            ->seconds(false)
                            ->required()
                            ->after('starts_at')
                            ->native(false)
                            ->rules([
                                fn (Get $get, ?Schedule $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                    self::validateNoConflict($get, $record, $fail);
                                },
                            ]),
                        TextInput::make('location')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('cross_region_override')
                            ->label('Override cross-region warning')
                            ->helperText('Tick when this instructor is assigned outside their normal region. The override is recorded in the audit log.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function validateNoConflict(Get $get, ?Schedule $record, Closure $fail): void
    {
        $instructorId = $get('instructor_id');
        $startsAt = $get('starts_at');
        $endsAt = $get('ends_at');

        if (! $instructorId || ! $startsAt || ! $endsAt) {
            return;
        }

        $conflict = Schedule::query()
            ->conflicting((int) $instructorId, (string) $startsAt, (string) $endsAt, $record?->id)
            ->first();

        if ($conflict) {
            $fail('This instructor already has "'.$conflict->title.'" from '.$conflict->starts_at->format('Y-m-d H:i').' to '.$conflict->ends_at->format('H:i').'.');
        }
    }
}
