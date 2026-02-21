<?php

namespace App\Services;

use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use App\Models\InvoiceCompareH;
use App\Models\InvoiceCompareD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Service untuk sync invoice staging ke RCM SQL Server
 *
 * ========================================================================
 * DOKUMENTASI SYNC KE RCM - QC PRODUCTION CHECKLIST
 * ========================================================================
 *
 * FLOW INVOICE DI RCM (sqlsrv_tgu):
 * ┌────────────────────────┐    
 * │ tgu_tr_invoice_h_import│
 * │ tgu_tr_invoice_d_import│
 * │ tr_inv_draft_main      │    
 * │ (Import dari DOME)     │    
 * └────────────────────────┘    
 *                                                       
 *
 * TABEL YANG DIISI OLEH DOME (WRITE):
 * ┌──────────────────────────────┬──────────────────────────────────────────────────┐
 * │ Tabel                        │ Keterangan                                       │
 * ├──────────────────────────────┼──────────────────────────────────────────────────┤
 * │ tgu_tr_invoice_h_import      │ ✅ Header invoice import (intake utama)           │
 * │ tgu_tr_invoice_d_import      │ ✅ Detail per SKU (line items)                    │
 * │ tr_inv_draft_main            │ ✅ Draft invoice (untuk proses picking/packing)   │
 * └──────────────────────────────┴──────────────────────────────────────────────────┘
 *
 * TABEL YANG HANYA DIBACA (READ ONLY - diisi oleh proses internal RCM):
 * ┌──────────────────────────────┬──────────────────────────────────────────────────┐
 * │ Tabel                        │ Keterangan                                       │
 * ├──────────────────────────────┼──────────────────────────────────────────────────┤
 * │ Tr_Invoice_Main              │ Final invoice (setelah approval/picking di RCM)  │
 * │ Tr_Invoice_main_product      │ Detail produk final invoice                      │
 * │ tgu_tr_invoice_d             │ Outstanding/AR tracking                          │
 * │ tgu_tr_invoice_h             │ Internal header (payment summary)                │
 * │ tgu_tr_invsales_pay_d/h      │ Payment history (diisi kasir/collection)         │
 * │ TGU_tr_invoice_out_h/d       │ Invoice out (driver delivery)                    │
 * │ TGU_tr_invoice_h/d_driver    │ Driver handover                                  │
 * └──────────────────────────────┴──────────────────────────────────────────────────┘
 *

 * SERVICE YANG MENGGUNAKAN CLASS INI:
 * ┌──────────────────────────────────┬─────────────────────────────┬────────────────────┐
 * │ Service                          │ Source                      │ Tabel Ditulis      │
 * ├──────────────────────────────────┼─────────────────────────────┼────────────────────┤
 * │ InvoiceRcmSyncService (ini)      │ InvoiceStagingH (Compare)   │ h_import + d_import│
 * │                                  │                             │ + draft_main       │
 * │ InvoiceReadyRcmSyncService       │ InvoiceReadyH (Vendor SO)   │ h_import + d_import│
 * │  (extends ini)                   │                             │ + draft_main       │
 * │ SoInvoiceRcmSyncService          │ SoInvoiceH (SO Approval)    │ h_import + d_import│
 * │  (standalone)                    │                             │ ⚠️ TANPA draft!    │
 * │ SalesInvoiceSyncService          │ SalesInvoiceHead (Staging)  │ h_import + d_import│
 * │  (standalone)                    │                             │ + draft_main       │
 * └──────────────────────────────────┴─────────────────────────────┴────────────────────┘
 *
 * ⚠️ GAP: SoInvoiceRcmSyncService TIDAK insert ke tr_inv_draft_main!
 *   Ini mungkin menyebabkan invoice dari SO Approval tidak muncul di proses
 *   picking/packing warehouse. Perlu dikonfirmasi apakah ini by design atau bug.
 *
 * URUTAN INSERT YANG BENAR:
 *   1. tgu_tr_invoice_h_import  (header dulu)
 *   2. tr_inv_draft_main        (draft untuk warehouse)
 *   3. tgu_tr_invoice_d_import  (detail/line items terakhir)
 *
 * @see InvoiceReadyRcmSyncService - extends class ini untuk flow ReadyH
 * @see SoInvoiceRcmSyncService   - standalone service untuk SO Invoice flow
 * @see SalesInvoiceSyncService    - standalone service untuk CSV staging flow
 */
class InvoiceRcmSyncService
{
    /**
     * Send invoice staging to RCM
     * 
     * @param InvoiceStagingH $staging
     * @return bool
     * @throws Exception
     */
    public function sendToRcm(InvoiceStagingH $staging): bool
    {
        // Validate before sending
        if (!$staging->isReadyToSend()) {
            throw new Exception('Invoice staging not ready to send. Status: ' . $staging->status);
        }

        // Check if already exists in SQL Server
        $existingInvoice = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import')
            ->where('invoice_number', $staging->invoice_number)
            ->first();

        if ($existingInvoice) {
            // Already sent - just update local status
            $staging->invimp_code = $existingInvoice->invimp_code;
            $staging->markAsSent();
            
            Log::info("Invoice already exists in RCM, marked as sent", [
                'invoice_number' => $staging->invoice_number,
                'invimp_code' => $existingInvoice->invimp_code,
            ]);
            
            return true;
        }

        DB::beginTransaction();
        
        try {
            // 0. Generate invimp_code if not exists
            if (empty($staging->invimp_code)) {
                $staging->invimp_code = $this->generateInvImpCode($staging->invoice_number);
                $staging->save();
            }

            // 1. Insert Header ke tgu_tr_invoice_h_import
            $this->insertHeader($staging);
            
            // 2. Insert ke tr_inv_draft_main
            $this->insertDraftMain($staging);
            
            // 3. Insert Details ke tgu_tr_invoice_d_import
            $this->insertDetails($staging);
            
            // 4. Mark staging as sent
            $staging->markAsSent();
            
            DB::commit();
            
            Log::info("Invoice sent to RCM successfully", [
                'invimp_code' => $staging->invimp_code,
                'invoice_number' => $staging->invoice_number,
            ]);
            
            return true;
            
        } catch (Exception $e) {
            DB::rollBack();
            
            $staging->markAsError($e->getMessage());
            
            Log::error("Failed to send invoice to RCM", [
                'invimp_code' => $staging->invimp_code,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Insert header to tgu_tr_invoice_h_import
     */
    protected function insertHeader(InvoiceStagingH $staging): void
    {
        // Get compare data for additional fields
        $compare = InvoiceCompareH::where('invoice_number', $staging->invoice_number)->first();
        
        $data = [
            // RCM Metadata
            'rec_comcode' => $staging->rec_comcode,
            'rec_areacode' => $staging->rec_areacode,
            'rec_usercreated' => $staging->created_by ?? 'DOME_SYSTEM',
            'rec_userupdate' => $staging->updated_by ?? 'DOME_SYSTEM',
            'rec_datecreated' => $staging->created_at ?? now(),
            'rec_dateupdate' => $staging->updated_at ?? now(),
            'rec_status' => '1', // Active
            
            // Type & Identification
            'type' => $staging->type ?? 'DOME_INVOICE',
            'invimp_code' => $staging->invimp_code,
            'invoice_number' => $staging->invoice_number,
            'sales_order_number' => $staging->sales_order_number,
            // 'sales_order_number' => 'NONE',
            
            // Retailer
            'retailer_code' => $staging->retailer_code,
            'retailer_name' => $staging->business_name,
            
            // Billing retailer (same as retailer)
            'billing_retailer_code' => $staging->retailer_code,
            'billing_retailer_name' => $staging->business_name,
            
            // Sales representative - from staging first, then compare as fallback
            'sales_representative_code' => $staging->sales_representative_code ?? $compare->sales_representative_code ?? null, 
            
            // Terms - from staging first, then compare as fallback
            'terms' => $staging->terms ?? $compare->terms ?? 0,
            
            // Dates
            'sales_order_date' => $staging->header_order_date,
            'invoice_date' => $staging->invoice_date ?? now(),
            'delivered_date' => $staging->delivered_date ?? $staging->header_request_delivery_date,
            'proof_of_delivery_date' => '1900-01-01 00:00:00.000',
            
            // Financial
            'net_value' => $staging->net_value,
            'line_count' => $staging->line_count ?? $staging->details()->count(),
            
            // Discount fields - set to 0
            'invoice_discount' => 0,
            'invoice_discrepancy' => 0,
            'promotional_discount' => 0,
            
            // Site and Branch
            'site_code' => $compare->distributor_code ?? $staging->site_code,
            'branch_code' => $staging->rec_areacode,
            
            // Client info - Heinz
            'client' => 'Heinz',
            'client_status' => '01',
            
            // Dispatch
            'Dispatch_to' => 'NONE',
            'Kulier' => 'NONE',
            
            // Van EOD & Cashbill - empty string (not null)
            'van_eod_number' => '',
            'cashbill_number' => '',
            
            // Remarks - from compare CSV
            'remarks' => $compare->remarks ?? '',
            'remarks2' => null,
            
            // Timestamp
            'last_updated_at' => now(),
            'status_invoice_jasa' => '01',
        ];

        DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import')
            ->insert($data);
    }

    /**
     * Insert to tr_inv_draft_main
     */
    protected function insertDraftMain(InvoiceStagingH $staging): void
    {
        // Generate Tr_Inv_draft_main_Code
        $trInvDraftMainCode = $this->generateTrInvDraftMainCode($staging->rec_areacode);

        $data = [
            // Audit Fields
            'rec_usercreated' => $staging->created_by ?? 'DOME_SYSTEM',
            'rec_userupdate' => $staging->updated_by ?? 'DOME_SYSTEM',
            'rec_datecreated' => now(),
            'rec_dateupdate' => now(),
            'rec_status' => '1',
            'rec_comcode' => $staging->rec_comcode,
            'rec_areacode' => $staging->rec_areacode,

            // Key Fields
            'Tr_Inv_draft_main_Code' => $trInvDraftMainCode,
            'invoice_number' => $staging->invoice_number,

            // Transaction Fields
            'Tr_SO_main_Code' => $staging->sales_order_number,
            'Inv_Date' => $staging->invoice_date ?? now(),
            'Date_Inv_Draft' => now(),
            'Value_Inv_Draft' => $staging->net_value,
            'Ms_bisnis' => 'Heinz', // Fixed value
            'Picking_Check' => '0',
            'Valid_Check' => '0',
            'Retailer_Code' => $staging->retailer_code,
            'generator_code_print' => null,
            'date_generator_code_print' => null,
            'inv_status_pod' => null,
        ];

        DB::connection('sqlsrv_tgu')
            ->table('tr_inv_draft_main')
            ->insert($data);
    }

    /**
     * Generate kode unik untuk Tr_Inv_draft_main_Code
     * Format: DPC-{areacode}-YYYYMM-NNNN
     */
    protected function generateTrInvDraftMainCode(string $areacode): string
    {
        $prefix = 'DPC-' . $areacode . '-' . date('Ym') . '-';
        
        // Get latest code matching prefix
        $latest = DB::connection('sqlsrv_tgu')
            ->table('tr_inv_draft_main')
            ->where('Tr_Inv_draft_main_Code', 'like', $prefix . '%')
            ->orderBy('Tr_Inv_draft_main_Code', 'desc')
            ->first();

        if ($latest) {
            // Extract sequence number (last 4 digits)
            $lastSequence = (int) substr($latest->Tr_Inv_draft_main_Code, -4);
            $newSequence = $lastSequence + 1;
        } else {
            $newSequence = 1;
        }

        return $prefix . str_pad($newSequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate invimp_code for invoice
     * Format: INV-YYYYMM-NNNNN
     */
    protected function generateInvImpCode(string $invoiceNumber): string
    {
        // 1. Check if invoice already exists in SQL Server
        $existing = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import')
            ->where('invoice_number', $invoiceNumber)
            ->first();
            
        if ($existing && $existing->invimp_code) {
            return $existing->invimp_code;
        }

        // 2. Generate New Code
        $prefix = 'INV-' . date('Ym') . '-';
        
        // Get latest code matching prefix
        $latest = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import')
            ->where('invimp_code', 'like', $prefix . '%')
            ->orderBy('invimp_code', 'desc')
            ->first();

        if ($latest) {
            // Extract sequence number
            $lastSequence = (int) substr($latest->invimp_code, strlen($prefix));
            $newSequence = $lastSequence + 1;
        } else {
            $newSequence = 1;
        }

        return $prefix . str_pad($newSequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Insert details to tgu_tr_invoice_d_import
     * Data diambil dari Compare CSV (source of truth)
     * Compare adalah sumber utama - hanya item yang ada di compare yang masuk RCM
     */
    protected function insertDetails(InvoiceStagingH $staging): void
    {
        // Get compare header for site_code
        $compareHeader = InvoiceCompareH::where('invoice_number', $staging->invoice_number)->first();
        
        // Get site_code from compare
        $siteCode = $compareHeader->distributor_code ?? $staging->site_code;
        
        // Get ALL compare details - compare is source of truth
        $compareDetails = InvoiceCompareD::where('invoice_number', $staging->invoice_number)
            ->orderBy('line_number')
            ->get();
        
        $lineNumber = 1;
        foreach ($compareDetails as $compareDetail) {
            // Get staging detail if exists (for invimp_no)
            $stagingDetail = $staging->details()
                ->where('distributor_stock_keeping_unit', $compareDetail->distributor_stock_keeping_unit)
                ->first();
            
            $data = [
                // RCM Metadata
                'rec_comcode' => $staging->rec_comcode,
                'rec_areacode' => $staging->rec_areacode,
                'type' => $staging->type ?? 'DOME_INVOICE',
                
                // Identification
                'invimp_code' => $staging->invimp_code,
                'invimp_no' => $stagingDetail->invimp_no ?? $lineNumber,
                'invoice_number' => $staging->invoice_number,
                'site_code' => $siteCode,
                'line_number' => $lineNumber,
                
                // Product - from compare (source of truth)
                'distributor_stock_keeping_unit' => $compareDetail->distributor_stock_keeping_unit,
                'unit_quantity' => $compareDetail->quantity ?? 0,
                'eaches_quantity' => '0',
                'unit' => $compareDetail->unit_of_measure ?? 'PCS',
                
                // Pricing - from compare (source of truth)
                'unit_price' => $compareDetail->unit_price ?? 0,
                'gross_value' => $compareDetail->subtotal ?? 0,
                'discount_percentage' => $compareDetail->discount_percentage ?? '0',
                'net_value' => $compareDetail->net_value ?? 0,
                
                // Timestamp
                'last_updated_at' => now(),
            ];

            DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d_import')
                ->insert($data);
            
            $lineNumber++;
        }
        
        Log::info("Inserted {$compareDetails->count()} details from compare to RCM", [
            'invoice_number' => $staging->invoice_number
        ]);
    }

    /**
     * Send multiple invoices in batch
     * 
     * @param array $stagingIds
     * @return array ['success' => int, 'failed' => int, 'errors' => array]
     */
    public function sendBatchToRcm(array $stagingIds): array
    {
        $success = 0;
        $failed = 0;
        $errors = [];

        foreach ($stagingIds as $id) {
            $staging = InvoiceStagingH::find($id);
            
            if (!$staging) {
                $errors[] = "Invoice staging ID {$id} not found";
                $failed++;
                continue;
            }

            try {
                $this->sendToRcm($staging);
                $success++;
            } catch (Exception $e) {
                $errors[] = "Invoice {$staging->invoice_number}: {$e->getMessage()}";
                $failed++;
            }
        }

        return [
            'success' => $success,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }
}
