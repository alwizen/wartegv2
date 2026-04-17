<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // TOTAL semua pesanan
        $totalOrders = Order::count();

        // TOTAL semua pending
        $pendingOrders = Order::where('payment_status', 'pending')->count();

        // TOTAL semua lunas
        $paidOrders = Order::where('payment_status', 'paid')->count();


        // TOTAL nominal
        $totalAmount = Order::sum('total_amount');

        $pendingAmount = Order::where('payment_status', 'pending')->sum('total_amount');

        $paidAmount = Order::where('payment_status', 'paid')->sum('total_amount');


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