<?php

namespace App\Filament\Resources\Retailers\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RetailerStatsWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $basicStats = DB::connection('sqlsrv_tgu')->selectOne("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN latitude IS NOT NULL AND latitude != '' AND latitude != '0'
                         AND longitude IS NOT NULL AND longitude != '' AND longitude != '0' THEN 1 ELSE 0 END) as with_coordinates,
                SUM(CASE WHEN mobile IS NOT NULL AND mobile != '' THEN 1 ELSE 0 END) as with_mobile
            FROM tgu_ms_retailer
        ");

        $total = $basicStats->total ?? 0;
        $active = $basicStats->active ?? 0;
        $withCoords = $basicStats->with_coordinates ?? 0;
        $withMobile = $basicStats->with_mobile ?? 0;

        $coordPct = $total > 0 ? round($withCoords / $total * 100, 1) : 0;
        $mobilePct = $total > 0 ? round($withMobile / $total * 100, 1) : 0;
        
        // Get activity stats (cached for 5 minutes)
        $activityStats = Cache::remember('retailer_activity_stats', 300, function () {
            $oneYearAgo = now()->subYear()->format('Y-m-d');
            
            return DB::connection('sqlsrv_tgu')->selectOne("
                WITH RetailerOrderStats AS (
                    SELECT 
                        r.code,
                        COUNT(DISTINCT i.inv_invoice_number) as order_count
                    FROM tgu_ms_retailer r
                    LEFT JOIN tgu_tr_invoice_d i ON r.code = i.inv_retailer_code 
                        AND i.inv_invoice_date >= '{$oneYearAgo}'
                    WHERE r.status = 'Active'
                    GROUP BY r.code
                )
                SELECT 
                    SUM(CASE WHEN order_count > 12 THEN 1 ELSE 0 END) as very_active,
                    SUM(CASE WHEN order_count BETWEEN 6 AND 12 THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN order_count BETWEEN 1 AND 5 THEN 1 ELSE 0 END) as less_active,
                    SUM(CASE WHEN order_count = 0 THEN 1 ELSE 0 END) as no_order
                FROM RetailerOrderStats
            ");
        });
        
        $veryActive = $activityStats->very_active ?? 0;
        $activeOrder = $activityStats->active ?? 0;
        $lessActive = $activityStats->less_active ?? 0;
        $noOrder = $activityStats->no_order ?? 0;
        
        $activeWithOrder = $veryActive + $activeOrder + $lessActive;
        $activeTotal = $activeWithOrder + $noOrder;
        $orderPct = $activeTotal > 0 ? round($activeWithOrder / $activeTotal * 100, 1) : 0;

        return [
            Stat::make('Total Customer', number_format($total))
                ->description(number_format($active) . ' status Active')
                ->icon('heroicon-o-building-storefront')
                ->color('primary'),
                
            Stat::make('Toko Order (1 Tahun)', number_format($activeWithOrder))
                ->description("{$orderPct}% dari Active pernah order")
                ->icon('heroicon-o-shopping-cart')
                ->color($orderPct >= 70 ? 'success' : ($orderPct >= 50 ? 'warning' : 'danger')),

            Stat::make('Sangat Aktif', number_format($veryActive))
                ->description('>12 order/tahun')
                ->icon('heroicon-o-fire')
                ->color('success'),
                
            Stat::make('Tidak Order 1 Thn', number_format($noOrder))
                ->description('Status Active tapi 0 order')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger'),

            Stat::make('Map Ready', number_format($withCoords))
                ->description("{$coordPct}% punya koordinat")
                ->icon('heroicon-o-map-pin')
                ->color($coordPct >= 80 ? 'success' : ($coordPct >= 50 ? 'warning' : 'danger')),

            Stat::make('WhatsApp Ready', number_format($withMobile))
                ->description("{$mobilePct}% punya no HP")
                ->icon('heroicon-o-device-phone-mobile')
                ->color($mobilePct >= 80 ? 'success' : ($mobilePct >= 50 ? 'warning' : 'danger')),
        ];
    }
}

