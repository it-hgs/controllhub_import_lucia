<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Widgets;

use App\Models\SalesInvoiceHead;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesInvoiceHeadStats extends BaseWidget
{
    protected $listeners = ['refreshStats' => '$refresh'];

    protected function getStats(): array
    {
        $baseQuery = SalesInvoiceHead::where('user_id', auth()->id())
            ->where('upload_status', '!=', 'sent');

        return [
            Stat::make('Toko Tidak Valid', (clone $baseQuery)->where('is_retailer_valid', false)->count())
                ->description('Jumlah toko yang tidak sesuai data master')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),

            Stat::make('Terms Tidak Valid', (clone $baseQuery)->where('is_terms_valid', false)->count())
                ->description('Jumlah terms yang tidak sesuai data toko')
                ->descriptionIcon('heroicon-m-document-minus')
                ->color('warning'),

            Stat::make('Total Invoice', (clone $baseQuery)->count())
                ->description('Total seluruh invoice yang terupload')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary'),

            Stat::make('Total Nilai Invoice', 'Rp ' . number_format((clone $baseQuery)->sum('net_value'), 0, ',', '.'))
                ->description('Total nilai bersih invoice')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),
        ];
    }
}
