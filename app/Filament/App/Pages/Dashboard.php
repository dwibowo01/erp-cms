<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Widgets\DockingStatsOverview;
use App\Filament\App\Widgets\VesselsDockedChart;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;

class Dashboard extends BaseDashboard
{
    /**
     * Docking gets its own demo widgets; every other tenant keeps the default ones.
     *
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        if (Filament::getTenant()?->slug === 'docking') {
            return [
                DockingStatsOverview::class,
                VesselsDockedChart::class,
            ];
        }

        return [
            AccountWidget::class,
            FilamentInfoWidget::class,
        ];
    }
}
