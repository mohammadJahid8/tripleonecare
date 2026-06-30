<?php

namespace App\Providers\Filament;

use App\Filament\Hr\Clusters\HrSettingsCluster;
use App\Filament\Support\PanelBrand;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use LaraZeus\Bolt\BoltPlugin;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

class HrPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        PanelBrand::apply($panel);

        return $panel
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => view('filament.components.settings-button', [
                    'url' => HrSettingsCluster::getUrl(panel: 'hr'),
                ])->render(),
            )
            // NOTE: this panel (id "hr") is the staff-facing recruitment / onboarding
            // / employees portal. It is served at /candidate and shown as "Candidate"
            // in the portal switcher. The id is kept as "hr" to avoid breaking existing
            // routes/access rules; the candidate self-service portal lives at /onboarding.
            ->id('hr')
            ->path('candidate')
            ->brandName('Triple One Care — Candidate')
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Hr/Resources'), for: 'App\\Filament\\Hr\\Resources')
            ->discoverPages(in: app_path('Filament/Hr/Pages'), for: 'App\\Filament\\Hr\\Pages')
            ->discoverWidgets(in: app_path('Filament/Hr/Widgets'), for: 'App\\Filament\\Hr\\Widgets')
            ->discoverClusters(in: app_path('Filament/Hr/Clusters'), for: 'App\\Filament\\Hr\\Clusters')
            ->navigationGroups([
                'Bolt',
                'Recruitment',
                'Onboarding',
                'Company',
            ])
            ->pages([
                Dashboard::class,
            ])
            ->plugins([
                SpatieTranslatablePlugin::make()->defaultLocales(['en']),
                BoltPlugin::make()
                    ->navigationGroupLabel('Bolt'),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
