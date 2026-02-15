<?php

namespace App\Filament\Resources\SkuHistories\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class SkuHistoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('SKU History Details')
                    ->columnSpanFull()
                    ->description('Detail hierarchy dari BKB hingga SKU')
                    ->schema([
                        TextEntry::make('inv_out_code')
                            ->label('Inv Out Code'),
                        
                        TextEntry::make('BKB_code')
                            ->label('BKB Code'),
                        
                        TextEntry::make('rec_dateupdate')
                            ->label('Date')
                            ->date('d/m/Y'),
                        
                        ViewEntry::make('hierarchy_table')
                            ->label('Hierarchy Details')
                            ->view('filament.resources.sku-histories.components.hierarchy-table')
                            ->state(fn ($record) => self::getHierarchyData($record)),
                    ]),
            ]);
    }
    
    public static function getHierarchyData($record)
    {
        if (!$record) return [];
        
        // Query lengkap untuk mendapatkan semua data hierarchy
        $data = DB::connection('sqlsrv_tgu')
            ->table('TGU_tr_inv_out_h as bkb')
            ->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
            ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
            ->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
            ->leftJoin('tgu_tr_invoice_d_import as invd', 'inv.invoice_number', '=', 'invd.invoice_number')
            ->leftJoin('tgu_ms_product_Business as prod', function($join) {
                $join->on('invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
                     ->on('inv.client', '=', 'prod.Business'); // Filter by Business Unit
            })
            ->where('bkb.inv_out_code', $record->inv_out_code)
            ->select([
                'bkb.inv_out_code',
                'bkb.BKB_code',
                'dsp.Dpcth_code_h',
                'inv.sales_order_number',
                'inv.invoice_number',
                'inv.client as business',  // Tambahkan business unit
                'invd.distributor_stock_keeping_unit as sku',
                'prod.SKU_description as description',
                'prod.Business as sku_business',  // Business dari master product
                'invd.unit_quantity as qty',
                'invd.unit',
                'invd.unit_price as unit_price_invoice',      // Harga di invoice
                'invd.net_value as net_value',                 // Total jual di invoice
                'prod.SKU_Hargabeli_pcs as harga_beli_master' // Harga beli dari master
            ])
            ->distinct()
            ->get();
        
        // Group data by hierarchy
        $hierarchy = [];
        $totals = [
            'total_net_value' => 0,
            'total_harga_beli' => 0,
            'total_margin' => 0,
            'sku_count' => 0,
        ];
        
        foreach ($data as $row) {
            $invOutCode = $row->inv_out_code;
            $bkbCode = $row->BKB_code;
            $dispatchCode = $row->Dpcth_code_h;
            $invoiceNumber = $row->invoice_number;
            
            if (!isset($hierarchy[$invOutCode])) {
                $hierarchy[$invOutCode] = [
                    'inv_out_code' => $invOutCode,
                    'bkb_code' => $bkbCode,
                    'dispatches' => []
                ];
            }
            
            if ($dispatchCode && !isset($hierarchy[$invOutCode]['dispatches'][$dispatchCode])) {
                $hierarchy[$invOutCode]['dispatches'][$dispatchCode] = [
                    'dispatch_code' => $dispatchCode,
                    'invoices' => []
                ];
            }
            
            if ($invoiceNumber && !isset($hierarchy[$invOutCode]['dispatches'][$dispatchCode]['invoices'][$invoiceNumber])) {
                $hierarchy[$invOutCode]['dispatches'][$dispatchCode]['invoices'][$invoiceNumber] = [
                    'invoice_number' => $invoiceNumber,
                    'sales_order_number' => $row->sales_order_number ?? '-',
                    'business' => $row->business,
                    'skus' => [],
                    'invoice_totals' => [
                        'total_net_value' => 0,
                        'total_harga_beli' => 0,
                        'total_margin' => 0,
                        'sku_count' => 0,
                    ],
                ];
            }
            
            if ($row->sku) {
                // Cek apakah SKU sudah ada untuk mencegah duplikasi
                $skuExists = false;
                foreach ($hierarchy[$invOutCode]['dispatches'][$dispatchCode]['invoices'][$invoiceNumber]['skus'] as $existingSku) {
                    if ($existingSku['sku'] === $row->sku) {
                        $skuExists = true;
                        break;
                    }
                }
                
                if (!$skuExists) {
                    // PERBANDINGAN: Harga Invoice vs Harga Master
                    $unitPriceInvoice = (float) ($row->unit_price_invoice ?? 0); // Harga jual di invoice
                    $hargaBeliMaster = (float) ($row->harga_beli_master ?? 0);   // Harga beli dari master
                    $qty = (float) ($row->qty ?? 0);
                    $netValue = (float) ($row->net_value ?? 0);
                    
                    // Total Beli = Harga Beli Master × Qty
                    $totalHargaBeli = $hargaBeliMaster * $qty;
                    
                    // Margin = 100 - ((Total Beli / Net Value) × 100)
                    $margin = null;
                    if ($netValue > 0 && $totalHargaBeli > 0) {
                        $margin = 100 - (($totalHargaBeli / $netValue) * 100);
                    }
                    
                    // Accumulate totals
                    $totals['total_net_value'] += $netValue;
                    $totals['total_harga_beli'] += $totalHargaBeli;
                    $totals['sku_count']++;
                    
                    // Accumulate invoice-level totals
                    $hierarchy[$invOutCode]['dispatches'][$dispatchCode]['invoices'][$invoiceNumber]['invoice_totals']['total_net_value'] += $netValue;
                    $hierarchy[$invOutCode]['dispatches'][$dispatchCode]['invoices'][$invoiceNumber]['invoice_totals']['total_harga_beli'] += $totalHargaBeli;
                    $hierarchy[$invOutCode]['dispatches'][$dispatchCode]['invoices'][$invoiceNumber]['invoice_totals']['sku_count']++;
                    
                    $hierarchy[$invOutCode]['dispatches'][$dispatchCode]['invoices'][$invoiceNumber]['skus'][] = [
                        'sku' => $row->sku,
                        'description' => $row->description ?? '',
                        'business_invoice' => $row->business ?? '-',
                        'business_master' => $row->sku_business ?? '-',
                        'qty' => $row->qty ?? 0,
                        'unit' => $row->unit ?? '',
                        'unit_price_invoice' => $unitPriceInvoice,        // Harga jual per pcs (invoice)
                        'harga_beli_pcs' => $hargaBeliMaster,             // Harga beli per pcs (master)
                        'net_value' => $netValue,                          // Total jual (invoice)
                        'total_harga_beli' => $totalHargaBeli,            // Total beli (master × qty)
                        'margin' => $margin,                               // Margin %
                    ];
                }
            }
        }
        
        // Calculate invoice-level margins
        foreach ($hierarchy as $invOutCode => &$invData) {
            foreach ($invData['dispatches'] as $dispatchCode => &$dispatchData) {
                foreach ($dispatchData['invoices'] as $invoiceNumber => &$invoiceData) {
                    $invTotals = &$invoiceData['invoice_totals'];
                    if ($invTotals['total_net_value'] > 0 && $invTotals['total_harga_beli'] > 0) {
                        $invTotals['total_margin'] = 100 - (($invTotals['total_harga_beli'] / $invTotals['total_net_value']) * 100);
                    }
                }
            }
        }
        unset($invData, $dispatchData, $invoiceData, $invTotals);
        
        // Calculate overall margin
        if ($totals['total_net_value'] > 0 && $totals['total_harga_beli'] > 0) {
            $totals['total_margin'] = 100 - (($totals['total_harga_beli'] / $totals['total_net_value']) * 100);
        }
        
        return [
            'hierarchy' => $hierarchy,
            'totals' => $totals,
        ];
    }
}
