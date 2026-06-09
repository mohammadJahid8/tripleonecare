<?php

namespace App\Filament\Concerns;

use App\Filament\Widgets\AedDashboardTab;
use App\Filament\Widgets\DashboardTab;
use App\Filament\Widgets\FakDashboardTab;
use App\Filament\Widgets\MainMultiWidget;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait HasShieldVisibility
{
    /**
     * Tab widgets rendered as children of MainMultiWidget. They piggyback on
     * View:MainMultiWidget so the multi-widget never renders empty.
     */
    private const MULTI_WIDGET_TABS = [
        DashboardTab::class,
        AedDashboardTab::class,
        FakDashboardTab::class,
    ];

    public static function canView(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return false;
        }

        if (in_array(static::class, self::MULTI_WIDGET_TABS, true)) {
            return $user->can('View:MainMultiWidget');
        }

        if (static::class === MainMultiWidget::class) {
            return $user->can('View:MainMultiWidget');
        }

        if ($user->can('View:MainMultiWidget')) {
            return false;
        }

        return $user->can('View:'.class_basename(static::class));
    }

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->can('View:'.class_basename(static::class)) ?? false;
    }
}
