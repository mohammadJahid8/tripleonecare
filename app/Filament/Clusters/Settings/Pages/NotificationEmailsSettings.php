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

class NotificationEmailsSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.clusters.settings.pages.notification-emails-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Notification Emails';

    protected static ?string $title = 'Notification Emails';

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = SettingsCluster::class;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'email_warehouse' => Setting::get('email_warehouse', config('triplecare.notifications.warehouse')),
            'email_accounts' => Setting::get('email_accounts', config('triplecare.notifications.accounts')),
            'email_admin' => Setting::get('email_admin', config('triplecare.notifications.admin')),
            'email_manager' => Setting::get('email_manager', config('toc.manager_email', 'manager@tripleonecare.nz')),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Operational mailboxes')
                    ->description('Where the portal sends auto-generated reports and notifications.')
                    ->schema([
                        TextInput::make('email_warehouse')
                            ->label('Warehouse')
                            ->helperText('Receives FAK warehouse-replacement batch emails and stock-action reports.')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email_accounts')
                            ->label('Accounts')
                            ->helperText('Receives reimbursement summaries and vehicle checksheet copies.')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email_admin')
                            ->label('Admin')
                            ->helperText('Catch-all for system notifications.')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email_manager')
                            ->label('Reimbursement manager')
                            ->helperText('Receives Reimbursement submission notifications for approval.')
                            ->email()
                            ->required()
                            ->maxLength(255),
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
        foreach (['email_warehouse', 'email_accounts', 'email_admin', 'email_manager'] as $key) {
            $value = $this->data[$key] ?? null;
            Setting::set($key, $value, group: 'notifications', type: 'email');
        }

        Notification::make()
            ->title('Notification emails saved')
            ->success()
            ->send();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(CanonicalRoles::SUPER_ADMIN) ?? false;
    }
}
