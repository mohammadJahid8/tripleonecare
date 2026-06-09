<?php

namespace App\Filament\Hr\Resources\CandidateHrs\Pages;

use App\Filament\Hr\Resources\CandidateHrs\CandidateHrResource;
use App\Models\CandidateHr;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Excel;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListCandidateHrs extends ListRecords
{
    protected static string $resource = CandidateHrResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('switchView')
                ->label('Pipeline view')
                ->icon(Heroicon::OutlinedViewColumns)
                ->color('gray')
                ->url(CandidateHrResource::getUrl('pipeline')),
            ExportAction::make()
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->exports([
                    ExcelExport::make()
                        ->fromTable()
                        ->withFilename(fn () => 'candidates-'.now()->format('Y-m-d_His'))
                        ->withWriterType(Excel::XLSX)
                        ->withColumns([
                            Column::make('name')->heading('Full name'),
                            Column::make('email')->heading('Email'),
                            Column::make('phone')->heading('Phone'),
                            Column::make('location')->heading('Location'),
                            Column::make('position.name')->heading('Position'),
                            Column::make('type.name')->heading('Type'),
                            Column::make('source.name')->heading('Source'),
                            Column::make('department.name')->heading('Department'),
                            Column::make('stage')
                                ->heading('Stage')
                                ->formatStateUsing(fn ($state) => match ($state) {
                                    'received_cv' => 'Received CV',
                                    'interview' => 'Interview',
                                    'confirmation_of_interest' => 'Confirmation of Interest',
                                    'letter_of_offer' => 'Letter of Offer',
                                    'vetting' => 'Vetting',
                                    'unit_standard_4098' => 'Unit Standard 4098',
                                    'hired' => 'Hired',
                                    default => (string) $state,
                                }),
                            Column::make('rating')->heading('Rating'),
                            Column::make('salary_expectation')->heading('Salary expectation'),
                            Column::make('experience')->heading('Experience'),
                            Column::make('assignee.name')->heading('Assigned to'),
                            Column::make('notes')->heading('Notes'),
                            Column::make('created_at')
                                ->heading('Applied date')
                                ->formatStateUsing(fn ($state) => $state?->format('Y-m-d')),
                        ]),
                ]),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(CandidateHr::count()),
            'received_cv' => Tab::make('Applied')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'received_cv'))
                ->badge(CandidateHr::where('stage', 'received_cv')->count()),
            'interview' => Tab::make('Screening')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'interview'))
                ->badge(CandidateHr::where('stage', 'interview')->count()),
            'confirmation_of_interest' => Tab::make('Interview')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'confirmation_of_interest'))
                ->badge(CandidateHr::where('stage', 'confirmation_of_interest')->count()),
            'letter_of_offer' => Tab::make('Offer')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'letter_of_offer'))
                ->badge(CandidateHr::where('stage', 'letter_of_offer')->count()),
            'hired' => Tab::make('Hired')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', 'hired'))
                ->badge(CandidateHr::where('stage', 'hired')->count()),
        ];
    }

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            TablesRenderHook::TOOLBAR_START,
            fn (): View => view('filament.components.table-tabs', [
                'tabs' => $this->getTabs(),
                'activeTab' => $this->activeTab,
            ]),
            scopes: static::class,
        );
    }

    public function getTabsContentComponent(): Component
    {
        return Group::make([])->hidden();
    }
}
