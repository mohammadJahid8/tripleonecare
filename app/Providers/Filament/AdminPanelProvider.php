<?php

namespace App\Providers\Filament;

use App\Filament\Clusters\Settings\Pages\GeneralSettings;
use App\Filament\Pages\HomeDashboard;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\PanelBrand;
use App\Filament\Widgets\AedManufacturerChartWidget;
use App\Filament\Widgets\AedRecentTestsWidget;
use App\Filament\Widgets\AedStatsWidget;
use App\Filament\Widgets\AedUpcomingTestsWidget;
use App\Filament\Widgets\DealsPipelineWidget;
use App\Filament\Widgets\FakKitTypeChartWidget;
use App\Filament\Widgets\FakRecentAuditsWidget;
use App\Filament\Widgets\FakStatsWidget;
use App\Filament\Widgets\FakUpcomingAuditsWidget;
use App\Filament\Widgets\MainMultiWidget;
use App\Filament\Widgets\MyDealsWidget;
use App\Filament\Widgets\MyTasksWidget;
use App\Filament\Widgets\RecentActivitiesWidget;
use App\Models\Setting;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use EightCedars\FilamentInactivityGuard\FilamentInactivityGuardPlugin;
use Filament\Forms\Components\FileUpload;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jeffgreco13\FilamentBreezy\BreezyCore;
use Wezlo\FilamentKanban\FilamentKanbanPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $brandName = Setting::get('site_name', 'Triple One Care');

        PanelBrand::apply($panel, loginPage: true);

        $builder = $panel
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => GeneralSettings::canAccess()
                    ? view('filament.components.settings-button', [
                        'url' => GeneralSettings::getUrl(),
                    ])->render()
                    : '',
            )
            ->userMenuItems([
                'manage-users' => MenuItem::make()
                    ->label('Manage Users')
                    ->url(fn (): string => UserResource::getUrl('index'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->visible(fn (): bool => auth()->user()?->can('ViewAny:User') ?? false),
            ])
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName($brandName)
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->login()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->navigationGroups([
                'Sales',
                'Onsite Services',
                'Training',
                'Employee Services',
                'Warehouse',
                'Support',
            ])
            ->navigationItems([
                // Placeholder link — destination to be set later.
                NavigationItem::make('CPD - Platform')
                    ->group('Employee Services')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->url('#'),
            ])
            ->pages([
                HomeDashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
                MainMultiWidget::class,
                MyTasksWidget::class,
                MyDealsWidget::class,
                RecentActivitiesWidget::class,
                DealsPipelineWidget::class,
                AedStatsWidget::class,
                AedManufacturerChartWidget::class,
                AedUpcomingTestsWidget::class,
                AedRecentTestsWidget::class,
                FakStatsWidget::class,
                FakKitTypeChartWidget::class,
                FakUpcomingAuditsWidget::class,
                FakRecentAuditsWidget::class,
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
            ->plugins([
                FilamentShieldPlugin::make(),
                BreezyCore::make()
                    ->myProfile(shouldRegisterUserMenu: true, hasAvatars: true)
                    ->avatarUploadComponent(fn (): FileUpload => self::configureAvatarUpload(FileUpload::make('avatar_url')))
                    ->enableTwoFactorAuthentication(),
                FilamentInactivityGuardPlugin::make()
                    ->inactiveAfter(7200)
                    ->showNoticeFor(60),
                FilamentKanbanPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        return $builder;
    }

    public static function configureAvatarUpload(FileUpload $fileUpload): FileUpload
    {
        return $fileUpload
            ->label('Avatar')
            ->avatar()
            ->image()
            ->imageEditor()
            ->maxSize(5120)
            ->directory('avatars')
            ->visibility('public');
    }
}
