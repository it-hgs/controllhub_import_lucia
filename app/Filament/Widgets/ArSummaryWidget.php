<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class ArSummaryWidget extends BaseWidget
{
    protected ?string $pollingInterval = '60s';
    
    protected function getStats(): array
    {
        // Get AR summary from tgu_tr_invoice_d
        $summary = DB::connection('sqlsrv_tgu')->selectOne("
            SELECT 
                COUNT(DISTINCT inv_retailer_code) as total_customers,
                COUNT(*) as total_invoices,
                SUM(inv_value) as total_invoice_value,
                SUM(inv_valuepay) as total_paid,
                SUM(inv_value - ISNULL(inv_valuepay, 0)) as total_outstanding
            FROM tgu_tr_invoice_d
            WHERE inv_statuspay = '01'
        ");

        return [
            Stat::make('Total Outstanding', 'Rp ' . number_format($summary->total_outstanding ?? 0, 0, ',', '.'))
                ->description('Piutang belum lunas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger')
                ->chart([7, 3, 4, 5, 6, 3, 5]),
                
            Stat::make('Customers with AR', number_format($summary->total_customers ?? 0))
                ->description('Jumlah customer')
                ->descriptionIcon('heroicon-m-users')
                ->color('warning'),
                
            Stat::make('Unpaid Invoices', number_format($summary->total_invoices ?? 0))
                ->description('Invoice belum lunas')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('info'),
                
            Stat::make('Partial Paid', 'Rp ' . number_format($summary->total_paid ?? 0, 0, ',', '.'))
                ->description('Yang sudah terbayar sebagian')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
