<?php

namespace App\Filament\Candidate\Pages;

use App\Models\CandidateDocumentHr;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class MyDocuments extends Page
{
    protected string $view = 'filament.candidate.pages.my-documents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowUp;

    protected static ?string $title = 'My Documents';

    protected static ?string $navigationLabel = 'Documents';

    protected static ?int $navigationSort = 10;

    public function getDocuments(): Collection
    {
        $candidate = auth()->user()?->candidate;

        if (! $candidate) {
            return collect();
        }

        return $candidate->documents()->latest()->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('Upload document')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->schema([
                    TextInput::make('name')
                        ->label('Document name')
                        ->required()
                        ->maxLength(255),
                    Select::make('category')
                        ->options(CandidateDocumentHr::CATEGORIES)
                        ->default('compliance')
                        ->required(),
                    TextInput::make('type')
                        ->label('Type / Description')
                        ->placeholder('e.g. Passport, IR330, Police Check')
                        ->maxLength(255),
                    FileUpload::make('file_path')
                        ->label('File')
                        ->disk('public')
                        ->directory('candidate-documents')
                        ->visibility('public')
                        ->acceptedFileTypes(['application/pdf', 'image/*'])
                        ->maxSize(10240)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $candidate = auth()->user()?->candidate;
                    abort_unless($candidate, 403);

                    CandidateDocumentHr::create([
                        'candidate_id' => $candidate->id,
                        'name' => $data['name'],
                        'category' => $data['category'],
                        'type' => $data['type'] ?? null,
                        'file_path' => $data['file_path'],
                        'status' => 'pending',
                    ]);

                    Notification::make()
                        ->title('Document uploaded')
                        ->success()
                        ->send();
                }),
        ];
    }
}
