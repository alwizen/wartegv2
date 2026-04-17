<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CustomerTransactionsChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Total Transaksi per Pelanggan';
    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $startDateStr = $this->filters['startDate'] ?? null;
        $endDateStr = $this->filters['endDate'] ?? null;

        $endDate = $endDateStr ?Carbon::parse($endDateStr)->endOfDay() : now()->endOfDay();
        $startDate = $startDateStr ?Carbon::parse($startDateStr)->startOfDay() : $endDate->copy()->subDays(6)->startOfDay();

        // 10 pelanggan teratas berdasarkan total transaksi dalam rentang waktu terpilih
        $customers = Order::whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('customer_name')
            ->where('customer_name', '!=', '')
            ->select('customer_name', DB::raw('SUM(total_amount) as total_amount'))
            ->groupBy('customer_name')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();

        $labels = $customers->pluck('customer_name')->toArray();
        $totals = $customers->pluck('total_amount')->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Total Transaksi',
                    'data' => $totals,
                    'backgroundColor' => '#f59e0b', // warna Amber
                    'borderColor' => '#d97706',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}