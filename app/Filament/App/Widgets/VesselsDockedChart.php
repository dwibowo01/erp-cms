<?php

namespace App\Filament\App\Widgets;

use Filament\Widgets\ChartWidget;

/**
 * Demo widget with static dummy figures.
 */
class VesselsDockedChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Vessels Docked per Month';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Vessels docked',
                    'data' => [4, 6, 5, 8, 7, 9, 6, 10, 8, 11, 9, 12],
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                    'fill' => true,
                ],
            ],
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
