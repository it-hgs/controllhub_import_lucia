<?php

namespace App\Filament\Resources\Historyinvoices\Widgets;

use App\Models\SalesInvoiceHead;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class HistoryInvoiceStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $isAdmin = Auth::user()?->hasRole('Admin');
        
        // Base query - Admin sees all, regular users see only their own
        $baseQuery = SalesInvoiceHead::where('upload_status', 'sent');
        if (!$isAdmin) {
            $baseQuery->where('user_id', Auth::id());
        }

        $totalInvoices = (clone $baseQuery)->count();
        $totalValue = (clone $baseQuery)->sum('net_value');
        
        // Get today's sent count
        $todaySent = (clone $baseQuery)
            ->whereDate('uploaded_at', today())
            ->count();

        // Get this month's sent count
        $thisMonthSent = (clone $baseQuery)
            ->whereMonth('uploaded_at', now()->month)
            ->whereYear('uploaded_at', now()->year)
            ->count();

        $description = $isAdmin ? 'Semua user' : 'Data Anda';

        return [
            Stat::make('Total Invoice Terkirim', number_format($totalInvoices))
                ->description($description . ' - Sudah dikirim ke RCM')
                ->icon('heroicon-o-document-check')
                ->color('success'),

            Stat::make('Total Nilai', 'Rp ' . number_format($totalValue, 0, ',', '.'))
                ->description('Total net value')
                ->icon('heroicon-o-currency-dollar')
                ->color('primary'),

            Stat::make('Hari Ini', number_format($todaySent))
                ->description('Invoice dikirim hari ini')
                ->icon('heroicon-o-calendar')
                ->color('info'),

            Stat::make('Bulan Ini', number_format($thisMonthSent))
                ->description('Invoice dikirim bulan ini')
                ->icon('heroicon-o-chart-bar')
                ->color('warning'),
        ];
    }
}
