<?php

namespace App\Filament\Resources\Schedules\Tables;

use App\Authorization\CanonicalPermissions;
use App\Authorization\CanonicalRoles;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\SchedulePublished;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

class SchedulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('instructor.name')
                    ->label('Instructor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('region.name')
                    ->label('Region')
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Start')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('End')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('location')
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('cross_region_override')
                    ->label('Cross-region')
                    ->boolean()
                    ->toggleable(),
                IconColumn::make('published_at')
                    ->label('Published')
                    ->boolean()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('instructor_id')
                    ->label('Instructor')
                    ->options(fn () => User::query()
                        ->whereHas('roles', fn (Builder $q) => $q->where('name', CanonicalRoles::TRAINER))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable(),
                SelectFilter::make('region_id')
                    ->label('Region')
                    ->relationship('region', 'name')
                    ->multiple()
                    ->preload(),
                Filter::make('mine')
                    ->label('My schedules')
                    ->query(fn (Builder $query): Builder => $query->where('instructor_id', auth()->id())),
                Filter::make('cross_region')
                    ->label('Cross-region only')
                    ->query(fn (Builder $query): Builder => $query->where('cross_region_override', true)),
                Filter::make('date_range')
                    ->schema([
                        DatePicker::make('from')->native(false),
                        DatePicker::make('to')->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('starts_at', '>=', $date))
                            ->when($data['to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('starts_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label('Publish')
                    ->color('success')
                    ->icon(Heroicon::PaperAirplane)
                    ->requiresConfirmation()
                    ->modalHeading('Publish schedule?')
                    ->modalDescription('Affected users will be notified by email and in-app notification.')
                    ->visible(fn (Schedule $record): bool => ! $record->isPublished())
                    ->authorize(fn (): bool => (bool) auth()->user()?->can(CanonicalPermissions::PUBLISH_SCHEDULE))
                    ->action(function (Schedule $record): void {
                        $record->forceFill(['published_at' => now()])->save();

                        Notification::send(
                            $record->affectedUsers(),
                            new SchedulePublished($record),
                        );

                        FilamentNotification::make()
                            ->title('Schedule published')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('starts_at', 'desc');
    }
}
