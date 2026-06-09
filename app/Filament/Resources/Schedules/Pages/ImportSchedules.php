<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Filament\Resources\Schedules\ScheduleResource;
use App\Services\Schedules\ScheduleCsvImporter;
use App\Services\Schedules\ScheduleImportRow;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class ImportSchedules extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = ScheduleResource::class;

    protected string $view = 'filament.resources.schedules.pages.import-schedules';

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    /**
     * @var list<ScheduleImportRow>
     */
    public array $previewRows = [];

    public bool $showingPreview = false;

    public function getTitle(): string
    {
        return 'Import schedules';
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                FileUpload::make('csv')
                    ->label('CSV file')
                    ->required()
                    ->disk('local')
                    ->directory('imports/schedules')
                    ->visibility('private')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv'])
                    ->maxSize(2048)
                    ->helperText('Required columns: instructor_email, region_name, title, starts_at, ends_at. Optional: location, notes.'),
            ]);
    }

    public function parse(): void
    {
        $payload = $this->form->getState();
        $relative = $payload['csv'] ?? null;

        if (! $relative) {
            return;
        }

        $absolute = Storage::disk('local')->path($relative);
        $importer = new ScheduleCsvImporter;
        $this->previewRows = $importer->parse($absolute);
        $this->showingPreview = true;
    }

    public function commit(): void
    {
        if (! $this->showingPreview) {
            return;
        }

        $importer = new ScheduleCsvImporter;
        $result = $importer->commit($this->previewRows);

        Notification::make()
            ->title("Imported {$result['created']} schedules")
            ->body($result['skipped'] > 0 ? "{$result['skipped']} row(s) skipped due to errors." : null)
            ->success()
            ->send();

        $this->reset(['previewRows', 'showingPreview', 'data']);
        $this->form->fill();

        $this->redirect(ScheduleResource::getUrl('index'));
    }

    public function cancelPreview(): void
    {
        $this->reset(['previewRows', 'showingPreview', 'data']);
        $this->form->fill();
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Back to schedules')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn (): string => ScheduleResource::getUrl('index')),
            Action::make('downloadTemplate')
                ->label('Download template')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => response()->download(public_path('templates/schedules-template.csv'))),
        ];
    }

    public function getValidRowCount(): int
    {
        return collect($this->previewRows)->filter(fn (ScheduleImportRow $r) => $r->isValid())->count();
    }

    public function getInvalidRowCount(): int
    {
        return collect($this->previewRows)->filter(fn (ScheduleImportRow $r) => ! $r->isValid())->count();
    }
}
