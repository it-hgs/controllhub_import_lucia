<?php

namespace App\Filament\Resources\SalesOrderHS\Pages;

use App\Filament\Resources\SalesOrderHS\SalesOrderHResource;
use App\Models\VendorSalesOrderD;
use App\Models\VendorSalesOrderH;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ListSalesOrderHS extends ListRecords
{
    protected static string $resource = SalesOrderHResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tutorial')
                ->label('Panduan')
                ->icon('heroicon-o-academic-cap')
                ->color('info')
                ->url(route('filament.admin.pages.tutorial-import')),
            // CreateAction::make(),
        ];
    }
    
    /**
     * Get retailer codes yang memiliki gantungan dari SQL Server
     * Cache selama 5 menit untuk performa
     */
    protected function getGantunganRetailerCodes(): array
    {
        return Cache::remember('gantungan_retailer_codes', 300, function () {
            try {
                return DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_h_import as h')
                    ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                    ->where('h.invoice_date', '>=', '2022-01-01')
                    ->whereNull('d.inv_invoice_number')
                    ->distinct()
                    ->pluck('h.retailer_code')
                    ->filter()
                    ->toArray();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }
    
    /**
     * Get total gantungan amount untuk retailer codes yang ada di user's SO
     */
    protected function getTotalGantunganAmount(array $retailerCodes): float
    {
        if (empty($retailerCodes)) {
            return 0;
        }
        
        return Cache::remember('total_gantungan_amount_' . md5(implode(',', $retailerCodes)), 300, function () use ($retailerCodes) {
            try {
                return (float) DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_h_import as h')
                    ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                    ->where('h.invoice_date', '>=', '2022-01-01')
                    ->whereNull('d.inv_invoice_number')
                    ->whereIn('h.retailer_code', $retailerCodes)
                    ->sum('h.total');
            } catch (\Throwable $e) {
                return 0;
            }
        });
    }
    
    public function getTabs(): array
    {
        $userId = Auth::id();
        $gantunganRetailers = $this->getGantunganRetailerCodes();
        
        // Get retailer codes dari SO user yang punya gantungan
        $userRetailersWithGantungan = [];
        if (!empty($gantunganRetailers)) {
            $userRetailersWithGantungan = VendorSalesOrderH::where('user_id', $userId)
                ->whereIn('retailer_code', $gantunganRetailers)
                ->distinct()
                ->pluck('retailer_code')
                ->toArray();
        }
        
        // Hitung total nominal gantungan
        $totalGantungan = $this->getTotalGantunganAmount($userRetailersWithGantungan);
        $gantunganFormatted = 'Rp ' . number_format($totalGantungan, 0, ',', '.');
        $soCount = count($userRetailersWithGantungan) > 0 
            ? VendorSalesOrderH::where('user_id', $userId)->whereIn('retailer_code', $gantunganRetailers)->count()
            : 0;
        
        return [
            'all' => Tab::make('Semua')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereHas('header', function ($q) {
                        $q->where('invoice_status', 'PENDING')
                          ->whereDoesntHave('invoiceStaging');
                    });
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('invoice_status', 'PENDING')
                    ->whereDoesntHave('invoiceStaging')
                    ->count()),
            
            'clean' => Tab::make('✅ Aman Dikirim')
                ->modifyQueryUsing(function (Builder $query) use ($gantunganRetailers) {
                    return $query->whereHas('header', function ($q) use ($gantunganRetailers) {
                        $q->where('is_stock_sufficient', true)
                            ->where('is_business_name_valid', true)
                            ->where('is_retailer_valid', true)
                            ->where('is_sku_valid', true)
                            ->whereNotNull('rec_areacode')
                            ->where('vendor_status', 'Closed');
                        
                        if (!empty($gantunganRetailers)) {
                            $q->whereNotIn('retailer_code', $gantunganRetailers);
                        }
                    });
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('is_stock_sufficient', true)
                    ->where('is_business_name_valid', true)
                    ->where('is_retailer_valid', true)
                    ->where('is_sku_valid', true)
                    ->whereNotNull('rec_areacode')
                    ->where('vendor_status', 'Closed')
                    ->when(!empty($gantunganRetailers), fn ($q) => $q->whereNotIn('retailer_code', $gantunganRetailers))
                    ->count())
                ->badgeColor('success')
                ->icon('heroicon-o-shield-check'),
            
            'has_gantungan' => Tab::make('⚠️ Ada Gantungan')
                ->modifyQueryUsing(function (Builder $query) use ($gantunganRetailers) {
                    if (empty($gantunganRetailers)) {
                        return $query->whereRaw('1 = 0');
                    }
                    return $query->whereHas('header', fn ($q) => $q->whereIn('retailer_code', $gantunganRetailers));
                })
                ->badge($soCount > 0 ? "{$soCount} SO • {$gantunganFormatted}" : '0')
                ->badgeColor('danger')
                ->icon('heroicon-o-banknotes'),
            
            'invalid_retailer' => Tab::make('❌ Toko Tidak Ada')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('header', fn ($q) => $q->where('is_retailer_valid', false)))
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('is_retailer_valid', false)
                    ->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-building-storefront'),
            
            'invalid_sku' => Tab::make('❌ SKU Tidak Ada')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereIn('vendor_sales_order_h_id', VendorSalesOrderD::query()
                        ->whereHas('header', fn ($q) => $q->where('user_id', $userId))
                        ->where('is_sku_valid', false)
                        ->select('vendor_sales_order_h_id'));
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('is_sku_valid', false)
                    ->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-cube'),
            
            'stock_issue' => Tab::make('📦 Stock Kurang')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereIn('vendor_sales_order_h_id', VendorSalesOrderD::query()
                        ->whereHas('header', fn ($q) => $q->where('user_id', $userId))
                        ->where('is_stock_available', false)
                        ->select('vendor_sales_order_h_id'));
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('is_stock_sufficient', false)
                    ->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-archive-box-x-mark'),
            
            'duplicate_sku' => Tab::make('🔶 SKU Duplicate')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereIn('vendor_sales_order_h_id', VendorSalesOrderD::query()
                        ->whereHas('header', fn ($q) => $q->where('user_id', $userId))
                        ->where('is_duplicate_sku_by_name', true)
                        ->select('vendor_sales_order_h_id'));
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('has_duplicate_sku_by_name', true)
                    ->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-document-duplicate'),
            
            'qty_zero' => Tab::make('⚠️ Qty 0')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereIn('vendor_sales_order_h_id', VendorSalesOrderD::query()
                        ->whereHas('header', fn ($q) => $q->where('user_id', $userId))
                        ->where('unit_quantity', '<=', 0)
                        ->select('vendor_sales_order_h_id'));
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->whereHas('details', fn ($q) => $q->where('unit_quantity', '<=', 0))
                    ->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-exclamation-triangle'),
            
            // 'sent' => Tab::make('✓ Terkirim')
            //     ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('header', fn ($q) => $q->whereHas('invoiceStaging', fn ($sq) => $sq->where('status', 'sent'))))
            //     ->badge(VendorSalesOrderH::where('user_id', $userId)
            //         ->whereHas('invoiceStaging', fn ($q) => $q->where('status', 'sent'))
            //         ->count())
            //     ->badgeColor('info')
            //     ->icon('heroicon-o-check-circle'),
        ];
    }
}
