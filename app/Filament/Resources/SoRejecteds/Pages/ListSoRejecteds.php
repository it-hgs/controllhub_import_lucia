<?php

namespace App\Filament\Resources\SoRejecteds\Pages;

use App\Filament\Resources\SoRejecteds\SoRejectedResource;
use App\Models\VendorSalesOrderDRejected;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

class ListSoRejecteds extends ListRecords
{
    protected static string $resource = SoRejectedResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua SKU')
                ->badge(VendorSalesOrderDRejected::count())
                ->badgeColor('danger')
                ->icon('heroicon-o-list-bullet'),

            'sku_invalid' => Tab::make('SKU Tidak Valid')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('rejection_type', 'sku_invalid'))
                ->badge(VendorSalesOrderDRejected::where('rejection_type', 'sku_invalid')->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-x-circle'),

            'sku_deprecated' => Tab::make('SKU Deprecated')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('rejection_type', 'sku_deprecated'))
                ->badge(VendorSalesOrderDRejected::where('rejection_type', 'sku_deprecated')->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-arrow-path'),

            'sku_duplicate' => Tab::make('SKU Duplicate')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('rejection_type', 'sku_duplicate'))
                ->badge(VendorSalesOrderDRejected::where('rejection_type', 'sku_duplicate')->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-document-duplicate'),

            'stock_insufficient' => Tab::make('Stock Kurang')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('rejection_type', 'stock_insufficient'))
                ->badge(VendorSalesOrderDRejected::where('rejection_type', 'stock_insufficient')->count())
                ->badgeColor('info')
                ->icon('heroicon-o-archive-box-x-mark'),

            'manual_reject' => Tab::make('Manual Reject')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('rejection_type', 'manual_reject'))
                ->badge(VendorSalesOrderDRejected::where('rejection_type', 'manual_reject')->count())
                ->badgeColor('gray')
                ->icon('heroicon-o-no-symbol'),
        ];
    }
}
