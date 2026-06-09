<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Authorization\CanonicalRoles;
use App\Filament\Clusters\Settings\SettingsCluster;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class GeneralSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.clusters.settings.pages.general-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'General';

    protected static ?string $title = 'General Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = SettingsCluster::class;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'site_name' => Setting::get('site_name', 'Triple One Care'),
            'site_description' => Setting::get('site_description', 'Employee Portal'),
            'site_logo' => Setting::get('site_logo'),
            'site_favicon' => Setting::get('site_favicon'),
            'training_platform_label' => Setting::get('training_platform_label', 'External Training Platform'),
            'training_platform_url' => Setting::get('training_platform_url'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('site_name')
                    ->label('Site Name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('site_description')
                    ->label('Site Description')
                    ->maxLength(500),
                FileUpload::make('site_logo')
                    ->label('Logo')
                    ->image()
                    ->visibility('public')
                    ->directory('settings')
                    ->maxSize(5120)
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml']),
                FileUpload::make('site_favicon')
                    ->label('Favicon')
                    ->image()
                    ->visibility('public')
                    ->directory('settings')
                    ->maxSize(512)
                    ->acceptedFileTypes(['image/png', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/svg+xml']),
                TextInput::make('training_platform_label')
                    ->label('Training platform button label')
                    ->helperText('Text shown on the launch button in Training Dashboard.')
                    ->maxLength(120),
                TextInput::make('training_platform_url')
                    ->label('Training platform URL')
                    ->helperText('External digital training platform link (opens in a new tab).')
                    ->url()
                    ->maxLength(500),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Settings')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::set('site_name', $data['site_name'], 'general', 'text');
        Setting::set('site_description', $data['site_description'], 'general', 'text');
        Setting::set('site_logo', $data['site_logo'], 'general', 'image');
        Setting::set('site_favicon', $data['site_favicon'], 'general', 'image');
        Setting::set('training_platform_label', $data['training_platform_label'] ?? 'External Training Platform', 'general', 'text');
        Setting::set('training_platform_url', $data['training_platform_url'] ?? null, 'general', 'url');

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(CanonicalRoles::SUPER_ADMIN) ?? false;
    }
}
