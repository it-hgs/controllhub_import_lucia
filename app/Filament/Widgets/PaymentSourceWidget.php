<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class PaymentSourceWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 'full';
    
    protected function getStats(): array
    {
        $sources = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                CASE 
                    WHEN invsales_from = 'Driver' THEN 'Driver'
                    WHEN invsales_from = 'Sales' THEN 'Sales'
                    WHEN invsales_from IS NULL OR invsales_from = '' THEN 'NONE'
                    ELSE 'Other'
                END as source,
                COUNT(*) as record_count,
                SUM(value_faktur_cash) as total_cash,
                SUM(ISNULL(inv_value_giro, 0)) as total_giro,
                SUM(value_faktur_cash + ISNULL(inv_value_giro, 0)) as total_payment
            FROM tgu_tr_invsales_pay_d
            GROUP BY 
                CASE 
                    WHEN invsales_from = 'Driver' THEN 'Driver'
                    WHEN invsales_from = 'Sales' THEN 'Sales'
                    WHEN invsales_from IS NULL OR invsales_from = '' THEN 'NONE'
                    ELSE 'Other'
                END
        ");

        $stats = [];
        $colors = [
            'Driver' => 'success',
            'Sales' => 'info', 
            'NONE' => 'warning',
            'Other' => 'gray',
        ];
        $icons = [
            'Driver' => 'heroicon-m-truck',
            'Sales' => 'heroicon-m-user-group',
            'NONE' => 'heroicon-m-banknotes',
            'Other' => 'heroicon-m-question-mark-circle',
        ];
        $descriptions = [
            'Driver' => 'Collection via Driver delivery',
            'Sales' => 'Collection via Sales visit',
            'NONE' => 'Direct/Legacy payments',
            'Other' => 'Unclassified payments',
        ];

        foreach ($sources as $row) {
            $stats[] = Stat::make(
                $row->source . ' Payments',
                'Rp ' . number_format($row->total_payment / 1000000000, 2) . ' M'
            )
                ->description(number_format($row->record_count) . ' records - ' . $descriptions[$row->source] ?? '')
                ->descriptionIcon($icons[$row->source] ?? 'heroicon-m-banknotes')
                ->color($colors[$row->source] ?? 'gray')
                ->extraAttributes([
                    'class' => 'cursor-pointer',
                ]);
        }

        return $stats;
    }
}
