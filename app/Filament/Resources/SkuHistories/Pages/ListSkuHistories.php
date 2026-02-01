<?php

namespace App\Filament\Resources\SkuHistories\Pages;

use App\Filament\Resources\SkuHistories\SkuHistoryResource;
use App\Filament\Exports\SkuHistoryExporter;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\ExportAction;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ListSkuHistories extends ListRecords
{
    protected static string $resource = SkuHistoryResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(SkuHistoryExporter::class)
                ->modifyQueryUsing(function (Builder $query) {
                    // Reset all previous order by to prevent duplicate order by error
                    $query->getQuery()->orders = null;
                    
                    // Gunakan struktur query yang sama persis dengan infolist
                    return $query
                        ->from('TGU_tr_inv_out_h as bkb')
                        ->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
                        ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                        ->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
                        ->leftJoin('tgu_tr_invoice_d_import as invd', 'inv.invoice_number', '=', 'invd.invoice_number')
                        ->leftJoin('tgu_ms_product_Business as prod', 'invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
                        ->select([
                            'bkb.inv_out_code',
                            'bkb.BKB_code',
                            'bkb.rec_dateupdate',
                            'bkb.inv_out_date',
                            'dsp.Dpcth_code_h',
                            'inv.invoice_number',
                            DB::raw('invd.distributor_stock_keeping_unit as distributor_stock_keeping_unit'),
                            DB::raw('prod.SKU_description as SKU_description'),
                            DB::raw('invd.unit_quantity as unit_quantity'),
                            'invd.unit',
                            DB::raw('invd.unit_price as unit_price_invoice'),
                            'invd.net_value',
                            DB::raw('prod.SKU_Hargabeli_pcs as harga_beli_pcs'),
                            DB::raw('(prod.SKU_Hargabeli_pcs * invd.unit_quantity) as total_harga_beli'),
                            DB::raw('CASE 
                                WHEN invd.net_value > 0 AND prod.SKU_Hargabeli_pcs > 0 
                                THEN 100 - ((prod.SKU_Hargabeli_pcs * invd.unit_quantity) / invd.net_value * 100)
                                ELSE NULL 
                            END as margin')
                        ])
                        ->where('bkb.inv_out_date', '>=', '2025-01-01')
                        ->distinct()
                        ->orderBy('bkb.inv_out_date', 'desc')
                        ->orderBy('bkb.inv_out_code', 'asc');
                })
                ->label('Download All Detail CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->fileName(fn (): string => 'sku_history_detail_' . now()->format('YmdHis')),
        ];
    }
}
