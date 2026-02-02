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
                    // Get selected primary keys yang akan di-export
                    $selectedKeys = $query->getQuery()->wheres ?? [];
                    $primaryKeyValues = [];
                    
                    // Extract primary key values from WHERE IN conditions
                    foreach ($selectedKeys as $where) {
                        if (isset($where['type']) && $where['type'] === 'InRaw' && isset($where['values'])) {
                            $primaryKeyValues = $where['values'];
                            break;
                        } elseif (isset($where['type']) && $where['type'] === 'In' && isset($where['values'])) {
                            $primaryKeyValues = $where['values'];
                            break;
                        }
                    }
                    
                    // Get the base model to create completely fresh query
                    $model = $query->getModel();
                    
                    // Create new query from scratch untuk export dengan semua join yang diperlukan
                    $freshQuery = $model->newQuery()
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
                        ->distinct();
                    
                    // Apply selected records filter jika ada (menggunakan alias bkb)
                    if (!empty($primaryKeyValues)) {
                        $freshQuery->whereIn('bkb.inv_out_code', $primaryKeyValues);
                    }
                    
                    // Apply filter dari table jika ada (date range filter)
                    $tableFilters = request()->get('tableFilters');
                    if ($tableFilters && isset($tableFilters['inv_out_date'])) {
                        if (!empty($tableFilters['inv_out_date']['date_from'])) {
                            $freshQuery->whereDate('bkb.inv_out_date', '>=', $tableFilters['inv_out_date']['date_from']);
                        }
                        if (!empty($tableFilters['inv_out_date']['date_until'])) {
                            $freshQuery->whereDate('bkb.inv_out_date', '<=', $tableFilters['inv_out_date']['date_until']);
                        }
                    }
                    
                    return $freshQuery->orderBy('bkb.inv_out_date', 'desc')
                                      ->orderBy('bkb.inv_out_code', 'asc');
                })
                ->label('Download All Detail CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->fileName(fn (): string => 'sku_history_detail_' . now()->format('YmdHis')),
        ];
    }
}
