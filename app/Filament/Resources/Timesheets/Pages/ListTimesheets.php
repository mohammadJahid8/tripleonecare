<?php

namespace App\Filament\Resources\Timesheets\Pages;

use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Mail\TimesheetCsvReport;
use App\Support\TimesheetCsv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListTimesheets extends ListRecords
{
    protected static string $resource = TimesheetResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [
            CreateAction::make(),
        ];

        if (TimesheetResource::isSiteAdmin()) {
            $actions[] = Action::make('exportCsv')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (): StreamedResponse => $this->downloadCsv());

            $actions[] = Action::make('emailCsv')
                ->label('Email CSV')
                ->icon(Heroicon::OutlinedEnvelope)
                ->schema([
                    TextInput::make('recipient')
                        ->label('Send to')
                        ->email()
                        ->required()
                        ->default(fn (): string => config('toc.accounts_email', 'accounts@tripleonecare.nz')),
                ])
                ->action(fn (array $data) => $this->emailCsv($data['recipient']));
        }

        return $actions;
    }

    private function downloadCsv(): StreamedResponse
    {
        $csv = TimesheetCsv::generate(TimesheetCsv::load($this->getFilteredTableQuery()));
        $filename = 'timesheets-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function emailCsv(string $recipient): void
    {
        $csv = TimesheetCsv::generate(TimesheetCsv::load($this->getFilteredTableQuery()));
        $filename = 'timesheets-'.now()->format('Y-m-d').'.csv';

        Mail::to($recipient)->send(new TimesheetCsvReport($csv, $filename));

        Notification::make()->title('Timesheet CSV emailed to '.$recipient)->success()->send();
    }
}
