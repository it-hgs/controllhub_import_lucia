<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class CustomerOverviewWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        try {
            // Get customer stats
            $customerStats = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    COUNT(*) as total_customers,
                    SUM(CASE WHEN latitude IS NOT NULL AND latitude != '' AND latitude != '0'
                             AND longitude IS NOT NULL AND longitude != '' AND longitude != '0' THEN 1 ELSE 0 END) as map_ready,
                    SUM(CASE WHEN mobile IS NOT NULL AND mobile != '' THEN 1 ELSE 0 END) as wa_ready
                FROM tgu_ms_retailer
            ");

            // Get Heinz customer count
            $heinzCount = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT COUNT(DISTINCT retailer_code_com) as count
                FROM retailer_company_principal
                WHERE [company_principal_xref-code] LIKE '%heinz%'
            ");

            // Get sales stats (this month)
            $salesStats = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    COUNT(DISTINCT h.so_number) as total_orders,
                    SUM(p.order_total_value_after_disc_ppn) as total_value
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date >= DATEADD(month, -1, GETDATE())
            ");

            // Get outstanding
            $outstanding = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as total
                FROM tgu_tr_invoice_d
                WHERE inv_statuspay = '01'
            ");

            $totalCustomers = $customerStats->total_customers ?? 0;
            $mapReady = $customerStats->map_ready ?? 0;
            $waReady = $customerStats->wa_ready ?? 0;
            $mapPct = $totalCustomers > 0 ? round($mapReady / $totalCustomers * 100, 1) : 0;
            $waPct = $totalCustomers > 0 ? round($waReady / $totalCustomers * 100, 1) : 0;

            return [
                Stat::make('Total Customer', number_format($totalCustomers))
                    ->description('Semua retailer di database')
                    ->icon('heroicon-o-building-storefront')
                    ->color('primary'),

                Stat::make('Heinz Customer', number_format($heinzCount->count ?? 0))
                    ->description('Customer dengan principal Heinz')
                    ->icon('heroicon-o-star')
                    ->color('warning'),

                Stat::make('Map Ready', "{$mapPct}%")
                    ->description(number_format($mapReady) . ' customer punya koordinat')
                    ->icon('heroicon-o-map-pin')
                    ->color($mapPct >= 80 ? 'success' : ($mapPct >= 50 ? 'warning' : 'danger')),

                Stat::make('WhatsApp Ready', "{$waPct}%")
                    ->description(number_format($waReady) . ' customer punya HP')
                    ->icon('heroicon-o-device-phone-mobile')
                    ->color($waPct >= 80 ? 'success' : ($waPct >= 50 ? 'warning' : 'danger')),

                Stat::make('Outstanding', 'Rp ' . number_format(($outstanding->total ?? 0) / 1000000, 1) . ' Jt')
                    ->description('Total piutang belum lunas')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color(($outstanding->total ?? 0) > 0 ? 'danger' : 'success'),
            ];
        } catch (\Exception $e) {
            // Return empty stats if SQL Server unavailable
            return [
                Stat::make('SQL Server', 'Offline')
                    ->description('Koneksi ke RCM tidak tersedia')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger'),
            ];
        }
    }
}

