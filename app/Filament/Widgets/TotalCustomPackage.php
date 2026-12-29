<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CustomPackageResource;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;

class TotalCustomPackage extends ChartWidget
{
    protected static ?string $heading = 'Custom packages created';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $activeFilter = $this->filter;
        $query = CustomPackageResource::getEloquentQuery();

        switch ($activeFilter) {
            case 'today':
                $start = now()->startOfDay();
                $data = Trend::query($query)
                    ->between(
                        start: $start,
                        end: now(),
                    )
                    ->perHour()
                    ->count();
                $labelFormat = 'H:i'; // Hour and minute format
                break;

            case 'week':
            case 'month':
                $start = $activeFilter === 'week' ? now()->subWeek()->startOfDay() : now()->subMonth()->startOfDay();
                $data = Trend::query($query)
                    ->between(
                        start: $start,
                        end: now(),
                    )
                    ->perDay()
                    ->count();
                $labelFormat = 'd M'; // Day and month format
                break;

            case 'year':
            default:
                $start = now()->subYear()->startOfDay();
                $data = Trend::query($query)
                    ->between(
                        start: $start,
                        end: now(),
                    )
                    ->perMonth()
                    ->count();
                $labelFormat = 'M Y'; // Month and year format
                break;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Custom packages',
                    'data' => $data->map(fn (TrendValue $value) => $value->aggregate),
                    'borderColor' => '#0284c7',
                    'pointBackgroundColor' => '#0284c7',
                    'pointBorderColor' => '#0284c7',
                    'pointRadius' => 5, // Adjust point size
                    'pointHoverRadius' => 7, // Adjust hover point size
                    'fill' => false,
                ],
            ],
            'labels' => $data->map(fn (TrendValue $value) => \Carbon\Carbon::parse($value->date)->format($labelFormat)),
            'options' => [
                'plugins' => [
                    'datalabels' => [
                        'display' => true,
                        'align' => 'top',
                        'anchor' => 'end',
                        'formatter' => fn ($value) => round($value, 2), // Format the displayed value
                        'font' => [
                            'weight' => 'bold',
                            'size' => 12,
                        ],
                    ],
                ],
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                    ],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getFilters(): ?array
    {
        return [
            'year' => 'This year',
            'today' => 'Today',
            'week' => 'Last week',
            'month' => 'Last month',
        ];
    }
}
