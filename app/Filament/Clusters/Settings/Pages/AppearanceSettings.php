<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Authorization\CanonicalRoles;
use App\Filament\Clusters\Settings\SettingsCluster;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AppearanceSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.clusters.settings.pages.appearance-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?string $navigationLabel = 'Appearance';

    protected static ?string $title = 'Appearance Settings';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = SettingsCluster::class;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'primary_color' => Setting::get('primary_color', '#2A2769'),
            'secondary_color' => Setting::get('secondary_color', '#F9C81D'),
            'background_color_light' => Setting::get('background_color_light'),
            'background_color_dark' => Setting::get('background_color_dark'),
            'font_family' => Setting::get('font_family', 'Inter'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ColorPicker::make('primary_color')
                    ->label('Primary Color')
                    ->helperText('Sidebar, buttons, links. Brand default is navy #2A2769.'),
                ColorPicker::make('secondary_color')
                    ->label('Secondary Color')
                    ->helperText('Used for the success/warning palette accents. Brand default is yellow #F9C81D.'),
                ColorPicker::make('background_color_light')
                    ->label('Background Color (Light Mode)')
                    ->helperText('Applied to the main content area and topbar in light mode. Leave blank for default.'),
                ColorPicker::make('background_color_dark')
                    ->label('Background Color (Dark Mode)')
                    ->helperText('Applied to the main content area and topbar in dark mode. Leave blank for default.'),
                Select::make('font_family')
                    ->label('Font Family')
                    ->options([
                        'Inter' => 'Inter',
                        'Poppins' => 'Poppins',
                        'Roboto' => 'Roboto',
                        'Open Sans' => 'Open Sans',
                        'Nunito' => 'Nunito',
                    ]),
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

        Setting::set('primary_color', $data['primary_color'], 'appearance', 'color');
        Setting::set('secondary_color', $data['secondary_color'], 'appearance', 'color');
        Setting::set('background_color_light', $data['background_color_light'], 'appearance', 'color');
        Setting::set('background_color_dark', $data['background_color_dark'], 'appearance', 'color');
        Setting::set('font_family', $data['font_family'], 'appearance', 'text');

        Notification::make()
            ->title('Appearance settings saved')
            ->success()
            ->send();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(CanonicalRoles::SUPER_ADMIN) ?? false;
    }
}
