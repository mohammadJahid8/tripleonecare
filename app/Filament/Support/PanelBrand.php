<?php

namespace App\Filament\Support;

use App\Models\Setting;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;

class PanelBrand
{
    /**
     * Apply the Triple One Care brand (logo, favicon, theme, login hooks, background CSS)
     * to a Filament panel. Pass `loginPage: true` for panels that expose a login form.
     */
    public static function apply(Panel $panel, bool $loginPage = false): Panel
    {
        $primaryColor = Setting::get('primary_color', '#2A2769');
        $secondaryColor = Setting::get('secondary_color', '#F9C81D');
        $fontFamily = Setting::get('font_family', 'Inter');
        $logo = Setting::get('site_logo');
        $favicon = Setting::get('site_favicon');

        $logoPath = $logo
            ? asset('storage/'.$logo)
            : asset('images/triple_one_care_130px.png');

        $faviconPath = $favicon
            ? asset('storage/'.$favicon)
            : asset('images/triple_one_care_130px.png');

        $backgroundCss = self::buildBackgroundCss(
            Setting::get('background_color_light'),
            Setting::get('background_color_dark'),
        );

        $panel
            ->brandLogo($logoPath)
            ->brandLogoHeight('2.5rem')
            ->favicon($faviconPath)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font($fontFamily)
            ->colors([
                'primary' => Color::hex($primaryColor),
                'warning' => Color::hex($secondaryColor),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => $backgroundCss,
            );

        if ($loginPage) {
            $panel
                ->renderHook(
                    PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                    fn (): string => view('filament.components.login-header')->render(),
                )
                ->renderHook(
                    PanelsRenderHook::SIMPLE_LAYOUT_END,
                    fn (): string => view('filament.components.login-footer')->render(),
                );
        }

        return $panel;
    }

    private static function buildBackgroundCss(?string $light, ?string $dark): string
    {
        $rules = [];

        if (self::isValidHexColor($light)) {
            $rules[] = '.fi-body, .fi-main, .fi-topbar, .fi-simple-layout { background-color: '.$light.'; }';
        }

        if (self::isValidHexColor($dark)) {
            $rules[] = '.dark .fi-body, .dark .fi-main, .dark .fi-topbar, .dark .fi-simple-layout { background-color: '.$dark.'; }';
        }

        if (empty($rules)) {
            return '';
        }

        return '<style>'.implode('', $rules).'</style>';
    }

    private static function isValidHexColor(?string $value): bool
    {
        return is_string($value) && preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $value) === 1;
    }
}
