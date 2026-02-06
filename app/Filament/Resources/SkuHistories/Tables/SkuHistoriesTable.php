<?php

namespace App\Filament\Resources\SkuHistories\Tables;

use App\Filament\Exports\SkuHistoryExporter;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SkuHistoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->leftJoin('tgu_pickinglist_rack_h as pl', 'TGU_tr_inv_out_h.BKB_code', '=', 'pl.pl_rack_code')
                      ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                      ->select(
                          'TGU_tr_inv_out_h.inv_out_code',
                          'TGU_tr_inv_out_h.BKB_code',
                          'TGU_tr_inv_out_h.rec_dateupdate',
                          'TGU_tr_inv_out_h.inv_out_date',
                          DB::raw('MAX(dsp.Dpcth_code_h) as Dpcth_code_h'),
                          DB::raw('MAX(dsp.Dpcth_SO) as Dpcth_SO')
                      )
                      ->where('TGU_tr_inv_out_h.inv_out_date', '>=', '2025-01-01')
                      ->groupBy(
                          'TGU_tr_inv_out_h.inv_out_code',
                          'TGU_tr_inv_out_h.BKB_code',
                          'TGU_tr_inv_out_h.rec_dateupdate',
                          'TGU_tr_inv_out_h.inv_out_date'
                      );
            })
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([10, 25, 50,100, 250, 500, 1000])
            ->extremePaginationLinks()
            ->deferLoading()
            ->columns([
                TextColumn::make('rec_dateupdate')
                    ->label('Inv Out Date')
                    ->date('d-m-Y')
                    ->searchable(),
                TextColumn::make('inv_out_code')
                    ->label('Inv Out Code')
                    ->searchable(),
                TextColumn::make('BKB_code')
                    ->label('BKB Code')
                    ->searchable(),
                TextColumn::make('Dpcth_code_h')
                    ->label('Dispatch Code')
                    ->searchable(),
                TextColumn::make('Dpcth_SO')
                    ->label('SO Number')
                    ->searchable(),
            ])
            ->filters([
                Filter::make('inv_out_date')
                    ->form([
                        DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->placeholder('Pilih tanggal awal'),
                        DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->placeholder('Pilih tanggal akhir'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->where('TGU_tr_inv_out_h.inv_out_date', '>=', $date),
                            )
                            ->when(
                                $data['date_until'],
                                fn (Builder $query, $date): Builder => $query->where('TGU_tr_inv_out_h.inv_out_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['date_from'] ?? null) {
                            $indicators[] = 'Dari: ' . \Carbon\Carbon::parse($data['date_from'])->format('d M Y');
                        }
                        if ($data['date_until'] ?? null) {
                            $indicators[] = 'Sampai: ' . \Carbon\Carbon::parse($data['date_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->bulkActions([
                BulkAction::make('export_selected')
                    ->label('Download Selected Detail')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function (Collection $records): StreamedResponse {
                        // Get primary keys dari selected records
                        $primaryKeyValues = $records->pluck('inv_out_code')->toArray();
                        
                        // Create fresh query untuk export
                        $data = DB::connection('sqlsrv_tgu')
                            ->table('TGU_tr_inv_out_h as bkb')
                            ->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
                            ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                            ->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
                            ->leftJoin('tgu_tr_invoice_d_import as invd', function($join) {
                                $join->on('inv.invoice_number', '=', 'invd.invoice_number')
                                     ->whereNotNull('invd.distributor_stock_keeping_unit');
                            })
                            ->leftJoin('tgu_ms_product_Business as prod', 'invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
                            ->select([
                                'bkb.inv_out_code',
                                'bkb.BKB_code',
                                'bkb.rec_dateupdate',
                                'bkb.inv_out_date',
                                'dsp.Dpcth_code_h',
                                'inv.sales_order_number',
                                'inv.invoice_number',
                                DB::raw('invd.distributor_stock_keeping_unit as distributor_stock_keeping_unit'),
                                DB::raw('prod.SKU_description as SKU_description'),
                                DB::raw('CAST(invd.unit_quantity as decimal(18,2)) as unit_quantity'),
                                'invd.unit',
                                DB::raw('CAST(invd.unit_price as decimal(18,2)) as unit_price_invoice'),
                                DB::raw('CAST(invd.net_value as decimal(18,2)) as net_value'),
                                DB::raw('CAST(prod.SKU_Hargabeli_pcs as decimal(18,2)) as harga_beli_pcs'),
                                DB::raw('CAST(prod.SKU_Hargabeli_pcs * invd.unit_quantity as decimal(18,2)) as total_harga_beli'),
                                DB::raw('CASE 
                                    WHEN invd.net_value > 0 AND (prod.SKU_Hargabeli_pcs * invd.unit_quantity) > 0 
                                    THEN CAST(100 - ((prod.SKU_Hargabeli_pcs * invd.unit_quantity) / invd.net_value * 100) as decimal(18,2))
                                    ELSE NULL 
                                END as margin')
                            ])
                            ->where('bkb.inv_out_date', '>=', '2025-01-01')
                            ->whereIn('bkb.inv_out_code', $primaryKeyValues)
                            ->orderBy('bkb.inv_out_date', 'desc')
                            ->orderBy('bkb.inv_out_code', 'asc')
                            ->orderBy('dsp.Dpcth_code_h', 'asc')
                            ->orderBy('inv.invoice_number', 'asc')
                            ->get();
                        
                        // Generate CSV langsung
                        $filename = 'sku_history_selected_' . now()->format('YmdHis') . '.csv';
                        
                        $headers = [
                            'Date',
                            'Inv Out Code',
                            'BKB Code',
                            'Dispatch Code',
                            'SO Number',
                            'Invoice Number',
                            'SKU',
                            'Description',
                            'Qty',
                            'Unit',
                            'Harga Jual/Unit (Invoice)',
                            'Harga Beli/Unit (Master)',
                            'Total Jual (Invoice)',
                            'Total Beli (Master)',
                            'Margin %',
                        ];
                        
                        return response()->streamDownload(function () use ($data, $headers) {
                            $handle = fopen('php://output', 'w');
                            
                            // Write BOM for Excel UTF-8 compatibility
                            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
                            
                            // Write headers
                            fputcsv($handle, $headers);
                            
                            // Write data rows
                            foreach ($data as $row) {
                                fputcsv($handle, [
                                    $row->rec_dateupdate ? \Carbon\Carbon::parse($row->rec_dateupdate)->format('d/m/Y') : '-',
                                    $row->inv_out_code ?? '-',
                                    $row->BKB_code ?? '-',
                                    $row->Dpcth_code_h ?? '-',
                                    $row->sales_order_number ?? '-',
                                    $row->invoice_number ?? '-',
                                    $row->distributor_stock_keeping_unit ?? '-',
                                    $row->SKU_description ?? '-',
                                    $row->unit_quantity ? number_format($row->unit_quantity, 2) : '0',
                                    $row->unit ?? '-',
                                    $row->unit_price_invoice ? number_format($row->unit_price_invoice, 2, '.', '') : '0',
                                    $row->harga_beli_pcs ? number_format($row->harga_beli_pcs, 2, '.', '') : '0',
                                    $row->net_value ? number_format($row->net_value, 2, '.', '') : '0',
                                    $row->total_harga_beli ? number_format($row->total_harga_beli, 2, '.', '') : '0',
                                    $row->margin !== null ? number_format($row->margin, 2) : '-',
                                ]);
                            }
                            
                            fclose($handle);
                        }, $filename, [
                            'Content-Type' => 'text/csv; charset=UTF-8',
                        ]);
                    }),
            ]);
    }
}
