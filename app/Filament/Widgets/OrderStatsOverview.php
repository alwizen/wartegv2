<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;

class OrderStatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $startDate = $this->filters['startDate'] ?? null;
        $endDate = $this->filters['endDate'] ?? null;

        $query = Order::query()
            ->when($startDate, fn(Builder $query) => $query->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn(Builder $query) => $query->whereDate('created_at', '<=', $endDate));

        // TOTAL semua pesanan
        $totalOrders = (clone $query)->count();

        // TOTAL semua pending
        $pendingOrders = (clone $query)->where('payment_status', 'pending')->count();

        // TOTAL semua lunas
        $paidOrders = (clone $query)->where('payment_status', 'paid')->count();

        // TOTAL nominal
        $totalAmount = (clone $query)->sum('total_amount');

        $pendingAmount = (clone $query)->where('payment_status', 'pending')->sum('total_amount');

        $paidAmount = (clone $query)->where('payment_status', 'paid')->sum('total_amount');

        return [

            Stat::make('Total Pesanan', $totalOrders)
            ->description('Total nominal: Rp ' . number_format($totalAmount, 0, ',', '.'))
            ->descriptionIcon('heroicon-m-clipboard-document-check')
            ->color('primary'),

            Stat::make('Pesanan Lunas', $paidOrders)
            ->description('Total nominal: Rp ' . number_format($paidAmount, 0, ',', '.'))
            ->descriptionIcon('heroicon-m-check-badge')
            ->color('success'),

            Stat::make('Belum Lunas', $pendingOrders)
            ->description('Total nominal: Rp ' . number_format($pendingAmount, 0, ',', '.'))
            ->descriptionIcon('heroicon-m-exclamation-triangle')
            ->color('warning'),

        ];
    }
}