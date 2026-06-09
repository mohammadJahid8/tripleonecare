<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Authorization\CanonicalRoles;
use App\Filament\Clusters\Settings\SettingsCluster;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class IntegrationsSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.clusters.settings.pages.integrations-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?string $navigationLabel = 'Integrations';

    protected static ?string $title = 'Integrations';

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = SettingsCluster::class;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'google_distance_api_key' => $this->safeDecrypt(Setting::get('google_distance_api_key')),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Google Distance API')
                    ->description('Used by the Allowances form to auto-calculate distance and travel time between two locations.')
                    ->schema([
                        TextInput::make('google_distance_api_key')
                            ->label('Google Distance API key')
                            ->password()
                            ->revealable()
                            ->autocomplete('off')
                            ->helperText('Enable the Distance Matrix API in Google Cloud Console first.')
                            ->maxLength(120),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        foreach (['google_distance_api_key'] as $key) {
            $value = $this->data[$key] ?? null;

            if ($value !== null && $value !== '') {
                Setting::set($key, Crypt::encryptString((string) $value), group: 'integrations', type: 'secret');
            } else {
                Setting::set($key, null, group: 'integrations', type: 'secret');
            }
        }

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }

    private function safeDecrypt(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString((string) $value);
        } catch (Throwable) {
            return (string) $value;
        }
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(CanonicalRoles::SUPER_ADMIN) ?? false;
    }
}
