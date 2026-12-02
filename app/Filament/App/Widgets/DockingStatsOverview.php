<?php

namespace App\Filament\App\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Demo widget with static dummy figures.
 */
class DockingStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Vessels in Dock', '6')
                ->description('2 more than last week')
                ->descriptionIcon(Heroicon::ArrowTrendingUp)
                ->color('success')
                ->chart([3, 4, 4, 5, 4, 6, 6]),
            Stat::make('Active Projects', '12')
                ->description('3 finishing this month')
                ->descriptionIcon(Heroicon::Clock)
                ->color('primary')
                ->chart([8, 9, 11, 10, 12, 12, 12]),
            Stat::make('Pending Quotations', '9')
                ->description('4 awaiting client reply')
                ->descriptionIcon(Heroicon::DocumentText)
                ->color('warning')
                ->chart([5, 7, 6, 8, 9, 8, 9]),
            Stat::make('Dock Utilization', '78%')
                ->description('5% down from last month')
                ->descriptionIcon(Heroicon::ArrowTrendingDown)
                ->color('danger')
                ->chart([85, 83, 82, 80, 81, 79, 78]),
        ];
    }
}
