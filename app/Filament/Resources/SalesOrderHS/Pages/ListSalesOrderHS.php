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
use Carbon\Carbon;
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
     * Get retailer codes yang merupakan toko spesial (special_retail = 1)
     */
    protected function getSpecialRetailerCodes(): array
    {
        return Cache::remember('special_retailer_codes', 300, function () {
            try {
                return DB::connection('sqlsrv_tgu')
                    ->table('tgu_ms_retailer')
                    ->where('special_retail', 1)
                    ->distinct()
                    ->pluck('code')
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
        $specialRetailers = $this->getSpecialRetailerCodes();
        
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
            
            'clean' => Tab::make('Aman Dikirim')
                ->modifyQueryUsing(function (Builder $query) use ($gantunganRetailers) {
                    return $query->whereHas('header', function ($q) use ($gantunganRetailers) {
                        $q->whereNotNull('rec_areacode')
                            ->whereNotNull('validated_at')
                            ->where('invoice_status', 'PENDING') // HANYA yang belum di-generate
                            // Validasi tidak FALSE (bisa true atau null)
                            ->where(function ($sub) {
                                $sub->where('is_retailer_valid', '!=', false)
                                    ->orWhereNull('is_retailer_valid');
                            })
                            ->where(function ($sub) {
                                $sub->where('is_sku_valid', '!=', false)
                                    ->orWhereNull('is_sku_valid');
                            })
                            ->where(function ($sub) {
                                $sub->where('is_stock_sufficient', '!=', false)
                                    ->orWhereNull('is_stock_sufficient');
                            })
                            // Blocking: SO tidak duplikat
                            ->where(function ($sub) {
                                $sub->where('is_duplicate', false)
                                    ->orWhereNull('is_duplicate');
                            })
                            // Blocking: Net value >= 55.000
                            ->where('net_value', '>=', 55000)
                            // Blocking: Tidak ada SKU bermasalah (deprecated/replaced)
                            ->where(function ($sub) {
                                $sub->where('has_deprecated_sku', false)
                                    ->orWhereNull('has_deprecated_sku');
                            });
                        
                        // Blocking: Tidak ada gantungan
                        if (!empty($gantunganRetailers)) {
                            $q->whereNotIn('retailer_code', $gantunganRetailers);
                        }
                    });
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->whereNotNull('rec_areacode')
                    ->whereNotNull('validated_at')
                    ->where('invoice_status', 'PENDING')
                    ->where(function ($sub) {
                        $sub->where('is_retailer_valid', '!=', false)
                            ->orWhereNull('is_retailer_valid');
                    })
                    ->where(function ($sub) {
                        $sub->where('is_sku_valid', '!=', false)
                            ->orWhereNull('is_sku_valid');
                    })
                    ->where(function ($sub) {
                        $sub->where('is_stock_sufficient', '!=', false)
                            ->orWhereNull('is_stock_sufficient');
                    })
                    ->where(function ($sub) {
                        $sub->where('is_duplicate', false)
                            ->orWhereNull('is_duplicate');
                    })
                    ->where('net_value', '>=', 55000)
                    ->where(function ($sub) {
                        $sub->where('has_deprecated_sku', false)
                            ->orWhereNull('has_deprecated_sku');
                    })
                    ->when(!empty($gantunganRetailers), fn ($q) => $q->whereNotIn('retailer_code', $gantunganRetailers))
                    ->count())
                ->badgeColor('success')
                ->icon('heroicon-o-shield-check'),
            
            'has_gantungan' => Tab::make('Ada Gantungan')
                ->modifyQueryUsing(function (Builder $query) use ($gantunganRetailers) {
                    if (empty($gantunganRetailers)) {
                        return $query->whereRaw('1 = 0');
                    }
                    return $query->whereHas('header', fn ($q) => $q->whereIn('retailer_code', $gantunganRetailers));
                })
                ->badge($soCount > 0 ? "{$soCount} SO • {$gantunganFormatted}" : '0')
                ->badgeColor('danger')
                ->icon('heroicon-o-banknotes'),
            
            'invalid_retailer' => Tab::make('Toko Tidak Ada')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('header', fn ($q) => $q->where('is_retailer_valid', false)))
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('is_retailer_valid', false)
                    ->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-building-storefront'),
            
            'invalid_sku' => Tab::make('SKU Tidak Ada')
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
            
            'stock_issue' => Tab::make('Stock Kurang')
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
            
            'duplicate_sku' => Tab::make('SKU Duplicate')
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
            
            'deprecated_sku' => Tab::make('SKU Deprecated')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereIn('vendor_sales_order_h_id', VendorSalesOrderD::query()
                        ->whereHas('header', fn ($q) => $q->where('user_id', $userId))
                        ->where('is_deprecated_sku', true)
                        ->select('vendor_sales_order_h_id'));
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('has_deprecated_sku', true)
                    ->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-arrow-path'),
            
            'qty_zero' => Tab::make('Qty 0')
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
            
            'below_minimum' => Tab::make('< 55rb')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereHas('header', function ($q) use ($userId) {
                        $q->where('user_id', $userId)
                          ->where('net_value', '>', 0)
                          ->where('net_value', '<', 55000);
                    });
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('net_value', '>', 0)
                    ->where('net_value', '<', 55000)
                    ->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-currency-dollar'),
            
            'so_duplicate' => Tab::make('SO Duplikat')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereHas('header', function ($q) use ($userId) {
                        $q->where('user_id', $userId)
                          ->where('is_duplicate', true);
                    });
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->where('is_duplicate', true)
                    ->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-document-duplicate'),
            
            'expired_order' => Tab::make('Tanggal Lewat')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    return $query->whereHas('header', function ($q) use ($userId) {
                        $q->where('user_id', $userId)
                          ->whereNotNull('order_date')
                          ->whereDate('order_date', '<', Carbon::today());
                    });
                })
                ->badge(VendorSalesOrderH::where('user_id', $userId)
                    ->whereNotNull('order_date')
                    ->whereDate('order_date', '<', Carbon::today())
                    ->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-clock'),
            
            'special_retail' => Tab::make('Toko Spesial')
                ->modifyQueryUsing(function (Builder $query) use ($specialRetailers) {
                    if (empty($specialRetailers)) {
                        return $query->whereRaw('1 = 0');
                    }
                    return $query->whereHas('header', fn ($q) => $q->whereIn('retailer_code', $specialRetailers));
                })
                ->badge(!empty($specialRetailers) 
                    ? VendorSalesOrderH::where('user_id', $userId)
                        ->whereIn('retailer_code', $specialRetailers)
                        ->count()
                    : 0)
                ->badgeColor('info')
                ->icon('heroicon-o-star'),
            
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
