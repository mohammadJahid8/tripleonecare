<?php

namespace App\Filament\Candidate\Pages;

use App\Models\MessageHr;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class Messages extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.candidate.pages.messages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $title = 'Messages';

    protected static ?string $navigationLabel = 'Messages';

    protected static ?int $navigationSort = 30;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();

        $candidate = auth()->user()?->candidate;
        if ($candidate) {
            $candidate->messages()
                ->where('is_from_candidate', false)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('body')
                    ->label('Message')
                    ->rows(3)
                    ->required()
                    ->maxLength(2000)
                    ->placeholder('Type your message…'),
            ])
            ->statePath('data');
    }

    #[Computed]
    public function conversation(): Collection
    {
        $candidate = auth()->user()?->candidate;

        if (! $candidate) {
            return collect();
        }

        return $candidate->messages()
            ->with('sender')
            ->orderBy('created_at')
            ->get();
    }

    public function getContact(): ?User
    {
        return auth()->user()?->candidate?->assignedUser;
    }

    public function send(): void
    {
        $data = $this->form->getState();
        $candidate = auth()->user()?->candidate;
        abort_unless($candidate, 403);

        MessageHr::create([
            'candidate_id' => $candidate->id,
            'sender_id' => auth()->id(),
            'is_from_candidate' => true,
            'body' => $data['body'],
        ]);

        $this->form->fill();

        unset($this->conversation);

        Notification::make()
            ->title('Message sent')
            ->success()
            ->send();
    }
}
