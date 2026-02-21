<?php

namespace App\Filament\Sales\Widgets;

use App\Services\SalesDashboardService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Carbon\Carbon;

class CollectionKpiWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $service = app(SalesDashboardService::class);
        
        // MTD collection
        $collection = $service->getPaymentCollection(
            Carbon::now()->startOfMonth(),
            Carbon::now()
        );
        
        // AR data
        $arAging = $service->getArAging();
        
        // Payment type breakdown (all time)
        $paymentTypes = $service->getCreditCashRatio();

        // Get top payment type
        $topType = !empty($paymentTypes['types']) ? $paymentTypes['types'][0] : null;
        $topTypeName = $topType ? $topType['type'] : '-';
        $topTypePercentage = $topType ? $topType['percentage'] : 0;

        return [
            Stat::make('Collection MTD', 'Rp ' . number_format($collection['total_collected'] / 1000000, 1) . ' Jt')
                ->description($collection['invoice_count'] . ' invoice dari ' . $collection['customer_count'] . ' customer')
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make('Total AR', 'Rp ' . number_format($arAging['total_ar'] / 1000000, 1) . ' Jt')
                ->description('Outstanding piutang')
                ->icon('heroicon-o-document-text')
                ->color($arAging['total_ar'] > 0 ? 'warning' : 'success'),

            Stat::make('Total Transaksi', number_format($paymentTypes['total_count']))
                ->description('MTD Payment')
                ->icon('heroicon-o-credit-card')
                ->color('info'),

            Stat::make('Top Method', $topTypeName)
                ->description($topTypePercentage . '% dari total')
                ->icon('heroicon-o-chart-pie')
                ->color('primary'),
        ];
    }
}
