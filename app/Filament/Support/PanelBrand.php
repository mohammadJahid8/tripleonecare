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
                'primary' => self::resolvePrimary($primaryColor),
                'warning' => self::resolveAccent($secondaryColor),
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

    /**
     * Resolve the primary palette. For the brand navy we hand Filament an explicit,
     * tuned 50–950 ramp (anchored so buttons at shade 600 are the real brand navy);
     * Filament's single-hex generator would normalise the lightness and produce a
     * generic mid indigo instead. Any non-brand override still auto-generates.
     *
     * @return array<int, string>
     */
    private static function resolvePrimary(?string $hex): array
    {
        if (self::matchesBrand($hex, '#2a2769')) {
            // True blue-navy rendering of the brand. The raw brand hex #2a2769 sits at
            // ~243° hue (violet) and reads "purple" once lightened for buttons/links —
            // so we keep the same depth but shift the hue toward true navy blue (~218°).
            return [
                50 => '#eff4fb',
                100 => '#dde7f6',
                200 => '#c0d0ec',
                300 => '#94b0dd',
                400 => '#5e85c9',
                500 => '#3a62ad',
                600 => '#2b4d92',
                700 => '#243f78',
                800 => '#213560',
                900 => '#1f2e4f',
                950 => '#141d33',
            ];
        }

        return Color::hex($hex ?? '#2A2769');
    }

    /**
     * Resolve the accent (warning) palette — the brand yellow as a tuned ramp,
     * anchored at shade 400 where Filament expects yellows to peak.
     *
     * @return array<int, string>
     */
    private static function resolveAccent(?string $hex): array
    {
        if (self::matchesBrand($hex, '#f9c81d')) {
            return [
                50 => '#fefae8',
                100 => '#fdf3c3',
                200 => '#fbe98a',
                300 => '#fad94b',
                400 => '#f9c81d',
                500 => '#e9b008',
                600 => '#c98a04',
                700 => '#a06307',
                800 => '#844e0e',
                900 => '#714010',
                950 => '#422105',
            ];
        }

        return Color::hex($hex ?? '#F9C81D');
    }

    private static function matchesBrand(?string $hex, string $brand): bool
    {
        return is_string($hex) && strtolower(trim($hex)) === $brand;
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
