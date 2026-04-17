<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class OrderTransactionsChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Transaksi';
    // protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $data = $this->getTransactionsData();
        return [
            'datasets' => [
                [
                    'label' => 'Total Transaksi',
                    'data' => $data['totals'],
                    'backgroundColor' => '#36A2EB',
                    'borderColor' => '#36A2EB',
                ],
            ],
            'labels' => $data['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    private function getTransactionsData(): array
    {
        $startDateStr = $this->filters['startDate'] ?? null;
        $endDateStr = $this->filters['endDate'] ?? null;

        $endDate = $endDateStr ?Carbon::parse($endDateStr)->endOfDay() : now()->endOfDay();
        $startDate = $startDateStr ?Carbon::parse($startDateStr)->startOfDay() : $endDate->copy()->subDays(6)->startOfDay();

        $days = (int)$startDate->diffInDays($endDate);

        // Sanity checks for interval
        if ($days < 0) {
            $days = 0;
            $startDate = $endDate->copy()->startOfDay();
        }
        elseif ($days > 90) {
            $days = 90; // Limit rendering range to avoid overwhelming chart
            $startDate = $endDate->copy()->subDays($days)->startOfDay();
        }

        $orders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at')
            ->get()
            ->groupBy(function ($order) {
            return Carbon::parse($order->created_at)->format('Y-m-d');
        });

        $labels = [];
        $totals = [];

        for ($i = $days; $i >= 0; $i--) {
            $dateObj = $endDate->copy()->subDays($i);
            $dateStr = $dateObj->format('Y-m-d');
            $labels[] = $dateObj->format('d M');
            $total = $orders->get($dateStr, collect())->sum('total_amount');
            $totals[] = $total;
        }

        return [
            'labels' => $labels,
            'totals' => $totals,
        ];
    }
}