<?php

namespace App\Providers\Filament;

use App\Filament\Candidate\Pages\CandidateDashboard;
use App\Filament\Candidate\Pages\Messages;
use App\Filament\Candidate\Pages\MyDocuments;
use App\Filament\Candidate\Pages\MyPolicies;
use App\Filament\Support\PanelBrand;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class CandidatePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        PanelBrand::apply($panel, loginPage: true);

        // NOTE: this panel (id "candidate") is the candidate-facing SELF-SERVICE
        // onboarding portal. It is served at /onboarding; the /candidate path now
        // hosts the staff-facing portal (HrPanelProvider, id "hr"). The id is kept
        // as "candidate" to avoid breaking existing routes/access rules.
        return $panel
            ->id('candidate')
            ->path('onboarding')
            ->brandName('Triple One Care — Onboarding')
            ->discoverResources(in: app_path('Filament/Candidate/Resources'), for: 'App\\Filament\\Candidate\\Resources')
            ->discoverPages(in: app_path('Filament/Candidate/Pages'), for: 'App\\Filament\\Candidate\\Pages')
            ->discoverWidgets(in: app_path('Filament/Candidate/Widgets'), for: 'App\\Filament\\Candidate\\Widgets')
            ->login()
            ->pages([
                CandidateDashboard::class,
                MyDocuments::class,
                MyPolicies::class,
                Messages::class,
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
