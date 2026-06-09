<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Filament\Resources\Schedules\ScheduleResource;
use App\Filament\Resources\Schedules\Widgets\SchedulesCalendarWidget;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;

class CalendarSchedules extends Page
{
    protected static string $resource = ScheduleResource::class;

    protected string $view = 'filament.resources.schedules.pages.calendar-schedules';

    public function getTitle(): string
    {
        return 'Schedule calendar';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')
                ->label('Table view')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->url(fn (): string => static::getResource()::getUrl('index')),
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            SchedulesCalendarWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }
}
