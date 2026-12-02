<?php

namespace App\Filament\App\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;

/**
 * Sidebar badge on a resource link: the user's unread notifications about that
 * resource inside the active tenant. The resource declares `$notificationKey`,
 * matching the `resource` tag set by ResourceNotificationService.
 */
trait ShowsNotificationBadge
{
    public static function getNavigationBadge(): ?string
    {
        $user = Auth::user();
        $tenant = Filament::getTenant();

        if (! $user instanceof User || $tenant === null) {
            return null;
        }

        $count = $user->unreadNotifications()
            ->where('data->viewData->resource', static::$notificationKey)
            ->where('data->viewData->tenant', $tenant->getKey())
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
