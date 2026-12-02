<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\Dashboard;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetPermissionTeam;
use App\Models\Tenant;
use App\Models\User;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Saivra\MeUi\MeUiPlugin;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->path('app')
            ->login()
            ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): View => view('filament.meui-fixes'))
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): View => view('filament.login-branding'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): View => view('filament.language-switcher'))
            ->renderHook(PanelsRenderHook::SIMPLE_PAGE_START, fn (): View => view('filament.language-switcher-guest'))
            ->tenant(Tenant::class, slugAttribute: 'slug')
            ->tenantMiddleware([
                SetPermissionTeam::class,
            ], isPersistent: true)
            ->navigationGroups([
                NavigationGroup::make('Marketing'),
                NavigationGroup::make('Project Management'),
                NavigationGroup::make('Client Management'),
                NavigationGroup::make('Subcont Management'),
                NavigationGroup::make('Administration'),
            ])
            ->navigationItems([
                self::notificationsNavigationItem(),
                ...self::placeholderNavigationItems(),
            ])
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets')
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
            ->middleware([SetLocale::class], isPersistent: true)
            ->plugin(MeUiPlugin::make())
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * Sidebar entry that opens the database notifications modal and shows the unread count.
     */
    private static function notificationsNavigationItem(): NavigationItem
    {
        return NavigationItem::make('Notifications')
            ->icon(Heroicon::OutlinedBell)
            ->url('#')
            ->sort(-1)
            ->extraAttributes([
                'x-on:click.prevent' => "\$dispatch('open-modal', { id: 'database-notifications' })",
                // The sidebar is a Livewire component: refresh it so the badge follows the bell.
                'wire:poll.30s' => '',
                'x-on:database-notifications-sent.window.camel' => '$wire.$refresh()',
                'x-on:marked-notification-as-read.window.camel' => '$wire.$refresh()',
                'x-on:marked-notification-as-unread.window.camel' => '$wire.$refresh()',
                'x-on:notification-closed.window.camel' => '$wire.$refresh()',
                'x-on:notifications-closed.window.camel' => '$wire.$refresh()',
            ])
            ->badge(function (): ?int {
                $user = Auth::user();

                return $user instanceof User ? ($user->unreadNotifications()->count() ?: null) : null;
            }, color: 'danger');
    }

    /**
     * Placeholder links until the real modules exist.
     *
     * @return list<NavigationItem>
     */
    private static function placeholderNavigationItems(): array
    {
        $groups = [
            'Marketing' => [
                'Dock Space Availability' => Heroicon::OutlinedCalendarDays,
                'Quotation' => Heroicon::OutlinedDocumentCurrencyDollar,
                'Confirm Order' => Heroicon::OutlinedCheckBadge,
                'Launching Order' => Heroicon::OutlinedRocketLaunch,
                'Invoice' => Heroicon::OutlinedReceiptPercent,
            ],
            'Project Management' => [
                'Projects' => Heroicon::OutlinedFolder,
                'Teams' => Heroicon::OutlinedUsers,
                'Repair Lists' => Heroicon::OutlinedWrenchScrewdriver,
                'SPK' => Heroicon::OutlinedClipboardDocumentList,
                'Tasks' => Heroicon::OutlinedClipboardDocumentCheck,
                'Subcontractor' => Heroicon::OutlinedBuildingOffice,
                'Documents' => Heroicon::OutlinedDocumentText,
            ],
            'Subcont Management' => [
                'Subcontractors' => Heroicon::OutlinedBuildingOffice,
                'Contracts' => Heroicon::OutlinedDocumentText,
            ],
        ];

        $items = [];

        foreach ($groups as $group => $labels) {
            $sort = 0;

            foreach ($labels as $label => $icon) {
                $items[] = NavigationItem::make($label)
                    ->url('#')
                    ->icon($icon)
                    ->group($group)
                    ->sort(++$sort);
            }
        }

        return $items;
    }
}
