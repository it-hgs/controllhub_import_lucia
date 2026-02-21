<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class SoTracking extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;
    protected Width|string|null $maxContentWidth = Width::Full;
    protected static ?string $navigationLabel = 'SO Tracking';
    protected static ?string $title = 'SO Tracking';
    protected static string|UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';
    
    protected static ?int $navigationSort = 50;

    public ?string $soNumber = null;
    public ?array $trackingData = null;

    public function getView(): string
    {
        return 'filament.pages.so-tracking';
    }

    public function searchSO(): void
    {
        $this->validate([
            'soNumber' => 'required',
        ]);

        try {
            $trackingData = $this->getTrackingData($this->soNumber);

            if (empty($trackingData)) {
                Notification::make()
                    ->title('SO Tidak Ditemukan')
                    ->body("Sales Order '{$this->soNumber}' tidak ditemukan dalam sistem.")
                    ->warning()
                    ->send();
                
                $this->trackingData = null;
                return;
            }

            $this->trackingData = $trackingData;

            Notification::make()
                ->title('SO Ditemukan')
                ->body("Data tracking untuk SO '{$this->soNumber}' berhasil dimuat.")
                ->success()
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error')
                ->body('Terjadi kesalahan: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    protected function getTrackingData(string $soNumber): array
    {
        // Get Invoice Header
        $invoice = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import as inv')
            ->where('inv.sales_order_number', $soNumber)
            ->select([
                'inv.invimp_code',
                'inv.sales_order_number',
                'inv.invoice_number',
                'inv.invoice_date',
                'inv.retailer_code',
                'inv.retailer_name',
                'inv.site_code',
                'inv.rec_areacode',
                'inv.net_value',
                'inv.client',
                'inv.rec_datecreated',
                'inv.rec_dateupdate',
            ])
            ->first();

        if (!$invoice) {
            return [];
        }

        // Get Invoice Details with Product Names
        $client = $invoice->client ?? 'Heinz';
        $details = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_d_import as d')
            ->leftJoin('tgu_ms_product_Business as p', function($join) use ($client) {
                $join->on('d.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
                     ->where('p.Business', '=', $client);
            })
            ->where('d.invimp_code', $invoice->invimp_code)
            ->select([
                'd.line_number',
                'd.distributor_stock_keeping_unit as sku',
                'p.SKU_description as product_name',
                'd.unit_quantity as qty',
                'd.unit',
                'd.unit_price',
                'd.net_value',
            ])
            ->distinct()
            ->orderBy('d.line_number')
            ->get();

        // Get Dispatch Data - JOIN BY INVOICE NUMBER (bukan SO!)
        $dispatch = DB::connection('sqlsrv_tgu')
            ->table('TGU_dispatch_h as dsp')
            ->where('dsp.Dpcth_SO', $invoice->invoice_number)
            ->select([
                'dsp.Dpcth_code_h',
                'dsp.Dpcth_SO',
                'dsp.rec_datecreated as dpc_created',
                'dsp.rec_dateupdate as dpc_updated',
            ])
            ->first();

        // Get Picking List Data
        $picking = null;
        if ($dispatch) {
            $picking = DB::connection('sqlsrv_tgu')
                ->table('tgu_pickinglist_rack_h as pl')
                ->where('pl.pl_dispaching_h', $dispatch->Dpcth_code_h)
                ->select([
                    'pl.pl_rack_code',
                    'pl.pl_dispaching_h',
                    'pl.pl_request',
                    'pl.rec_datecreated as pick_created',
                    'pl.rec_dateupdate as pick_updated',
                ])
                ->first();
        }

        // Get BKB (Inv Out) Data
        $bkb = null;
        if ($picking) {
            $bkb = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_inv_out_h as bkb')
                ->where('bkb.BKB_code', $picking->pl_rack_code)
                ->select([
                    'bkb.inv_out_code',
                    'bkb.BKB_code',
                    'bkb.rec_datecreated as bkb_created',
                    'bkb.rec_dateupdate as bkb_updated',
                ])
                ->first();
        }

        // Get Return Data (DPC Close) - Barang yang balik
        $returns = collect();
        $returnSummary = null;
        
        // Cari return dari BKB inv_out_code (fokus pada req_socode match, tidak wajib BTBRV)
        if ($bkb) {
            $returns = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invinreturvh_d as ret')
                ->leftJoin('tgu_tr_invinreturvh_h as reth', 'ret.req_inv_h_code', '=', 'reth.invinreturvh_code')
                ->leftJoin('tgu_ms_product_Business as p', function($join) {
                    // Match dengan atau tanpa suffix -PCS/-CTN
                    $join->on(DB::raw("REPLACE(REPLACE(ret.req_productcode, '-PCS', ''), '-CTN', '')"), '=', 'p.SKU_Business');
                })
                ->where('ret.req_socode', '=', $bkb->inv_out_code) // Primary filter: req_socode match (tanpa filter BTBRV)
                ->select([
                    'ret.req_inv_h_code',
                    'ret.req_inv_d_code',
                    'ret.req_productcode',
                    DB::raw("REPLACE(REPLACE(ret.req_productcode, '-PCS', ''), '-CTN', '') as sku"),
                    DB::raw("MIN(p.SKU_description) as product_name"), // MIN instead of MAX untuk consistency
                    'ret.req_qty_retur_pcs',
                    'ret.req_qty_retur_ctn',
                    'ret.req_qtyreturtotal_cnvrtpcs as qty_return_total',
                    'ret.req_reason as reason',
                    DB::raw("MIN(reth.invinreturvh_date) as return_date"),
                    DB::raw("MIN(reth.invinreturvh_desc) as return_desc"),
                    DB::raw("MIN(reth.invinreturvh_status) as return_status"),
                ])
                ->groupBy([
                    'ret.req_inv_h_code',
                    'ret.req_inv_d_code',
                    'ret.req_productcode',
                    'ret.req_qty_retur_pcs',
                    'ret.req_qty_retur_ctn',
                    'ret.req_qtyreturtotal_cnvrtpcs',
                    'ret.req_reason'
                ])
                ->get();
        }
        
        // Jika tidak ada return dari BKB, coba cari dari area code + bulan invoice
        if ($returns->isEmpty() && $invoice) {
            // Ekstrak tahun-bulan dari invoice date
            $invoiceMonth = $invoice->invoice_date 
                ? date('Ym', strtotime($invoice->invoice_date)) 
                : date('Ym', strtotime($invoice->rec_datecreated));
            
            $returns = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invinreturvh_d as ret')
                ->leftJoin('tgu_tr_invinreturvh_h as reth', 'ret.req_inv_h_code', '=', 'reth.invinreturvh_code')
                ->leftJoin('tgu_ms_product_Business as p', function($join) {
                    $join->on(DB::raw("REPLACE(REPLACE(ret.req_productcode, '-PCS', ''), '-CTN', '')"), '=', 'p.SKU_Business');
                })
                ->where('ret.rec_areacode', '=', $invoice->rec_areacode)
                ->where(function($query) use ($invoice, $invoiceMonth) {
                    // Coba cocokkan dengan invoice number atau area-month pattern di req_socode
                    $query->where('ret.req_socode', 'LIKE', "%{$invoice->invoice_number}%")
                          ->orWhere('ret.req_socode', 'LIKE', "%{$invoice->rec_areacode}%-INVO-{$invoiceMonth}%");
                })
                ->select([
                    'ret.req_inv_h_code',
                    'ret.req_inv_d_code',
                    'ret.req_productcode',
                    DB::raw("REPLACE(REPLACE(ret.req_productcode, '-PCS', ''), '-CTN', '') as sku"),
                    DB::raw("MIN(p.SKU_description) as product_name"),
                    'ret.req_qty_retur_pcs',
                    'ret.req_qty_retur_ctn',
                    'ret.req_qtyreturtotal_cnvrtpcs as qty_return_total',
                    'ret.req_reason as reason',
                    DB::raw("MIN(reth.invinreturvh_date) as return_date"),
                    DB::raw("MIN(reth.invinreturvh_desc) as return_desc"),
                    DB::raw("MIN(reth.invinreturvh_status) as return_status"),
                ])
                ->groupBy([
                    'ret.req_inv_h_code',
                    'ret.req_inv_d_code',
                    'ret.req_productcode',
                    'ret.req_qty_retur_pcs',
                    'ret.req_qty_retur_ctn',
                    'ret.req_qtyreturtotal_cnvrtpcs',
                    'ret.req_reason'
                ])
                ->limit(100) // Limit untuk performa
                ->get();
        }

        if ($returns->isNotEmpty()) {
            $returnSummary = [
                'total_items' => $returns->count(),
                'total_qty' => $returns->sum('qty_return_total'),
                'code' => $returns->first()->req_inv_h_code,
                'date' => $returns->first()->return_date,
                'description' => $returns->first()->return_desc,
                'status' => $returns->first()->return_status,
            ];
        }

        // Build timeline
        $timeline = [];

        // 1. SO Created
        $timeline[] = [
            'stage' => 'SO Created',
            'status' => 'completed',
            'timestamp' => $invoice->rec_datecreated,
            'description' => "Sales Order {$soNumber} dibuat",
            'icon' => 'heroicon-o-document-text',
            'color' => 'success',
        ];

        // 2. Invoice Generated
        if ($invoice->invoice_number) {
            $timeline[] = [
                'stage' => 'Invoice Generated',
                'status' => 'completed',
                'timestamp' => $invoice->invoice_date ?? $invoice->rec_datecreated,
                'description' => "Invoice {$invoice->invoice_number} dibuat (Code: {$invoice->invimp_code})",
                'icon' => 'heroicon-o-document-duplicate',
                'color' => 'success',
            ];
        }

        // 3. Dispatch Created
        if ($dispatch) {
            $timeline[] = [
                'stage' => 'Dispatch Created (DPC Open)',
                'status' => 'completed',
                'timestamp' => $dispatch->dpc_created,
                'description' => "Dispatch {$dispatch->Dpcth_code_h} dibuka",
                'icon' => 'heroicon-o-truck',
                'color' => 'success',
            ];
        }

        // 4. RQI (Request for Picking)
        if ($picking && $picking->pl_request) {
            $timeline[] = [
                'stage' => 'RQI (Request for Picking)',
                'status' => 'completed',
                'timestamp' => $picking->pick_created,
                'description' => "Request {$picking->pl_request} - Permintaan picking dibuat",
                'icon' => 'heroicon-o-clipboard-document-list',
                'color' => 'success',
            ];
        }

        // 5. Picking List
        if ($picking) {
            $timeline[] = [
                'stage' => 'Picking',
                'status' => 'completed',
                'timestamp' => $picking->pick_created,
                'description' => "Picking List {$picking->pl_rack_code} dibuat",
                'icon' => 'heroicon-o-clipboard-document-check',
                'color' => 'success',
            ];
        }

        // 6. BKB / Serah Terima
        if ($bkb) {
            $timeline[] = [
                'stage' => 'Serah Terima (BKB)',
                'status' => 'completed',
                'timestamp' => $bkb->bkb_created,
                'description' => "BKB {$bkb->BKB_code} - Barang keluar dari gudang (Inv Out: {$bkb->inv_out_code})",
                'icon' => 'heroicon-o-archive-box-arrow-down',
                'color' => 'success',
            ];
        }

        // 7. DPC Close / Return (jika ada barang kembali)
        if ($returnSummary) {
            $description = "Return {$returnSummary['code']} - {$returnSummary['total_items']} item dikembalikan (Total: {$returnSummary['total_qty']} pcs)";
            
            // Tambahkan deskripsi return jika ada
            if (!empty($returnSummary['description'])) {
                $description .= " - {$returnSummary['description']}";
            }
            
            // Cek apakah return lebih banyak dari yang dikirim (kemungkinan bundled shipment)
            $totalSent = $details->sum('qty');
            if ($returnSummary['total_qty'] > $totalSent) {
                $description .= " ⚠️ Catatan: Return mungkin termasuk dari SO lain dalam pengiriman yang sama";
            }
            
            $timeline[] = [
                'stage' => 'DPC Close (Barang Kembali)',
                'status' => 'completed',
                'timestamp' => $returnSummary['date'] ?? null,
                'description' => $description,
                'icon' => 'heroicon-o-arrow-uturn-left',
                'color' => 'warning',
            ];
        }

        return [
            'so_number' => $soNumber,
            'invoice' => $invoice,
            'details' => $details,
            'dispatch' => $dispatch,
            'picking' => $picking,
            'bkb' => $bkb,
            'returns' => $returns,
            'return_summary' => $returnSummary,
            'timeline' => $timeline,
        ];
    }
}
