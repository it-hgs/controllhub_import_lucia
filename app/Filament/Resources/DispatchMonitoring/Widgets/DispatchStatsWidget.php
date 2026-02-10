<?php

namespace App\Filament\Resources\DispatchMonitoring\Widgets;

use App\Models\SqlServer\DispatchH;
use App\Models\SqlServer\DispatchMain;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class DispatchStatsWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        // Get stats from dispatch_main - use BIGINT cast to prevent overflow
        $mainStats = DispatchMain::where('rec_status', '1')
            ->selectRaw("
                COUNT(*) as total_trips,
                SUM(CASE WHEN Dpch_status IN ('Open', 'open') THEN 1 ELSE 0 END) as open_trips,
                SUM(CASE WHEN Dpch_status = 'Close' THEN 1 ELSE 0 END) as closed_trips,
                SUM(CAST(ISNULL(Dpch_dispach_inv_total, 0) AS BIGINT)) as total_invoices,
                SUM(CAST(ISNULL(Dpch_dispach_inv_cash, 0) AS BIGINT)) as delivered_invoices,
                SUM(CAST(ISNULL(Dpch_dispach_inv_cancel, 0) AS BIGINT)) as cancelled_invoices,
                SUM(CAST(ISNULL(Dpch_dispach_inv_partial, 0) AS BIGINT)) as partial_invoices,
                SUM(CAST(ISNULL(Dpch_dispach_inv_reschedule, 0) AS BIGINT)) as rescheduled_invoices
            ")
            ->first();

        // Today's stats
        $todayStats = DispatchMain::where('rec_status', '1')
            ->whereDate('Dptch_date', today())
            ->selectRaw("
                COUNT(*) as total_trips,
                SUM(CASE WHEN Dpch_status IN ('Open', 'open') THEN 1 ELSE 0 END) as open_trips,
                SUM(ISNULL(Dpch_dispach_inv_total, 0)) as total_invoices
            ")
            ->first();

        // Calculate delivery rate
        $totalInv = $mainStats->total_invoices ?? 1;
        $deliveredInv = $mainStats->delivered_invoices ?? 0;
        $deliveryRate = $totalInv > 0 ? round(($deliveredInv / $totalInv) * 100, 1) : 0;

        return [
            Stat::make('🚚 Active Trips', number_format($mainStats->open_trips ?? 0))
                ->description('Currently dispatched')
                ->descriptionIcon('heroicon-m-truck')
                ->color('warning')
                ->chart([7, 3, 4, 5, 6, 3, 5]),

            Stat::make('📅 Today\'s Trips', number_format($todayStats->total_trips ?? 0))
                ->description($todayStats->open_trips . ' still open')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('info'),

            Stat::make('✅ Delivered', number_format($mainStats->delivered_invoices ?? 0))
                ->description($deliveryRate . '% delivery rate')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('❌ Cancelled', number_format($mainStats->cancelled_invoices ?? 0))
                ->description(number_format($mainStats->rescheduled_invoices ?? 0) . ' rescheduled')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
