<?php

namespace App\Services;

use App\Models\VendorSalesOrderH;
use App\Models\VendorSalesOrderD;
use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Exception;

/**
 * Service untuk generate invoice staging dari Vendor Sales Order
 */
class InvoiceGeneratorService
{
    /**
     * Validasi SO sebelum generate invoice
     * 
     * @param VendorSalesOrderH $vendorSO
     * @return array ['valid' => bool, 'errors' => array]
     */
    public function validateBeforeGenerate(VendorSalesOrderH $vendorSO): array
    {
        $errors = [];

        // 1. Check retailer valid (toko ada)
        if ($vendorSO->is_retailer_valid !== true) {
            $errors[] = "Toko tidak ditemukan (retailer_code: {$vendorSO->retailer_code})";
        }

        // 2. Check SKU valid (semua SKU ada di master)
        if ($vendorSO->is_sku_valid !== true) {
            $invalidCount = $vendorSO->invalid_sku_count ?? 0;
            $errors[] = "Ada {$invalidCount} SKU tidak ditemukan di master";
        }

        // 3. Check ada detail items (SKU tidak kosong)
        if ($vendorSO->details()->count() === 0) {
            $errors[] = "SO tidak memiliki detail items (SKU kosong)";
        }

        // 4. Check gantungan (AR)
        if ($vendorSO->has_gantungan === true) {
            $amount = number_format($vendorSO->gantungan_amount ?? 0, 0, ',', '.');
            $errors[] = "Toko memiliki gantungan (AR) sebesar Rp {$amount}";
        }

        // 5. Check area sudah diset
        if (empty($vendorSO->rec_areacode)) {
            $errors[] = "Area belum dipilih";
        }

        // 6. Check stock sufficient (opsional - warning only)
        // if ($vendorSO->is_stock_sufficient === false) {
        //     $errors[] = "Stock tidak mencukupi";
        // }

        // 7. Check sudah ada invoice
        $existing = InvoiceStagingH::where('vendor_so_id', $vendorSO->id)->first();
        if ($existing) {
            $errors[] = "Invoice sudah dibuat sebelumnya";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Generate invimp_code dengan format INV-YYYYMM-NNNNN
     * Mengambil sequence terakhir dari SQL Server (RCM),
     * fallback ke tabel lokal jika SQL Server tidak tersedia.
     */
    public function generateInvimpCode(): string
    {
        $prefix = 'INV-' . now()->format('Ym') . '-';

        // 1) Prefer SQL Server (RCM)
        try {
            $latest = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import')
                ->where('invimp_code', 'like', $prefix . '%')
                ->orderBy('invimp_code', 'desc')
                ->first();

            if ($latest && preg_match('/INV-\d{6}-(\d{5})$/', $latest->invimp_code, $matches)) {
                $sequence = intval($matches[1]) + 1;
                return sprintf('%s%05d', $prefix, $sequence);
            }
        } catch (\Throwable $e) {
            // Fallback to local if SQL Server unavailable
        }

        // 2) Fallback: local staging table
        $lastInvoice = InvoiceStagingH::where('invimp_code', 'like', $prefix . '%')
            ->orderByRaw("CAST(SUBSTRING(invimp_code, -5) AS UNSIGNED) DESC")
            ->first();

        if ($lastInvoice && preg_match('/INV-\d{6}-(\d{5})$/', $lastInvoice->invimp_code, $matches)) {
            $sequence = intval($matches[1]) + 1;
        } else {
            $sequence = 1;
        }

        return sprintf('%s%05d', $prefix, $sequence);
    }

    /**
     * Generate invoice staging dari Vendor Sales Order
     * 
     * @param VendorSalesOrderH $vendorSO
     * @param bool $skipValidation Skip validasi (untuk force generate)
     * @return InvoiceStagingH
     * @throws Exception
     */
    public function generateFromVendorSO(VendorSalesOrderH $vendorSO, bool $skipValidation = false): InvoiceStagingH
    {
        // Validasi terlebih dahulu
        if (!$skipValidation) {
            $validation = $this->validateBeforeGenerate($vendorSO);
            if (!$validation['valid']) {
                throw new Exception("Validasi gagal: " . implode(", ", $validation['errors']));
            }
        }

        DB::beginTransaction();
        
        try {
            // 1. Create Header
            $staging = $this->createHeader($vendorSO);
            
            // 2. Create Details
            $this->createDetails($staging, $vendorSO);
            
            // 3. Calculate totals
            $staging->calculateTotals();
            $staging->save();
            
            // 4. Mark as ready (menunggu proses send ke RCM)
            $staging->update([
                'status' => 'ready',
                'sent_at' => null,
            ]);

            // 5. Update vendor SO status
            $vendorSO->update([
                'invoice_status' => 'GENERATED',
                'invoice_generated_at' => now(),
            ]);
            
            DB::commit();
            
            return $staging->fresh(['details']);
            
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Create header staging
     */
    protected function createHeader(VendorSalesOrderH $vendorSO): InvoiceStagingH
    {
        // Get retailer information
        $retailerName = $vendorSO->getRetailerName();
        
        // Prioritas: gunakan rec_areacode dari Vendor SO (dipilih saat import)
        $areaCodeToUse = $vendorSO->rec_areacode ?? $vendorSO->site_code;
        
        // Get branch/cabang information from ms_cabang
        $cabang = DB::connection('sqlsrv_tgu')
            ->table('ms_cabang')
            ->where('cab_code', $areaCodeToUse)
            ->first();
        
        if (!$cabang) {
            throw new Exception("Cabang tidak ditemukan: {$areaCodeToUse}. Pastikan rec_areacode sudah dipilih saat import.");
        }

        // Generate invimp_code dengan format baru: INV-YYYYMM-NNNNN
        $invimpCode = $this->generateInvimpCode();

        $staging = InvoiceStagingH::create([
            // Source reference
            'vendor_so_id' => $vendorSO->id,
            'vendor_so_code' => $vendorSO->sales_order_number,
            'vendor_so_number' => $vendorSO->sales_order_number,
            
            // Invoice info
            'invimp_code' => $invimpCode,
            'invoice_number' => null, // Set null, akan diisi saat sync ke RCM
            'sales_order_number' => $vendorSO->sales_order_number,
            
            // Retailer
            'retailer_code' => $vendorSO->retailer_code,
            'business_name' => $retailerName,
            
            // Dates
            'header_order_date' => $vendorSO->order_date,
            'header_request_delivery_date' => $vendorSO->order_date,
            'invoice_date' => now(),
            'delivered_date' => now(), // Assume delivered same day
            
            // RCM Metadata
            'rec_comcode' => $cabang->cab_desc ?? $cabang->cab_code, // Nama cabang dari ms_cabang (contoh: "TGU SUNTER 008")
            'rec_areacode' => $cabang->cab_code, // Kode cabang (contoh: "TGU0008")
            'site_code' => $cabang->cab_add_city ?? $cabang->cab_code,
            
            // Vendor fields untuk export CSV
            'type' => $vendorSO->type,
            'auxiliary_number' => $vendorSO->auxiliary_number,
            'company_code' => $vendorSO->company_code,
            'customer_purchase_order_number' => $vendorSO->customer_purchase_order_number,
            'van_eod_number' => $vendorSO->van_eod_number,
            'cashbill_number' => $vendorSO->cashbill_number,
            'sales_representative_code' => $vendorSO->sales_representative_code,
            'terms' => $vendorSO->terms,
            'remarks' => $vendorSO->remarks,
            'billing_retailer_code' => $vendorSO->billing_retailer_code,
            'invoice_discount' => $vendorSO->invoice_discount ?? 0,
            'vendor_status' => $vendorSO->vendor_status,
            'vendor_last_updated_at' => $vendorSO->vendor_last_updated_at,
            
            // Payment & Order type
            'payment_method' => $vendorSO->payment_method,
            'order_type' => $vendorSO->terms == 0 ? 'CASH' : 'CREDIT',
            
            // Status - langsung sent
            'status' => 'draft',
            'created_by' => auth()->user()->name ?? 'SYSTEM',
            'updated_by' => auth()->user()->name ?? 'SYSTEM',
        ]);

        return $staging;
    }

    /**
     * Create detail items
     */
    protected function createDetails(InvoiceStagingH $staging, VendorSalesOrderH $vendorSO): void
    {
        $lineNumber = 1;
        
        foreach ($vendorSO->details as $detail) {
            // Calculate discount breakdown
            $breakdown = $detail->calculateDiscountBreakdown();
            
            InvoiceStagingD::create([
                'invoice_staging_h_id' => $staging->id,
                'vendor_so_code' => $vendorSO->sales_order_number,
                'vendor_so_detail_id' => $detail->id,
                
                // Line info
                'invimp_no' => $lineNumber,
                'line_number' => $lineNumber,
                
                // Product - VendorSalesOrderD uses stock_keeping_unit field
                'distributor_stock_keeping_unit' => $detail->stock_keeping_unit ?? $detail->sku,
                'principal_stock_keeping_unit' => $detail->principal_stock_keeping_unit ?? $detail->psku ?? $detail->stock_keeping_unit,
                'product_name' => $detail->product_name,
                'unit' => 'CTN', // Default, bisa disesuaikan
                
                // Quantity
                'unit_quantity' => $detail->unit_quantity,
                'eaches_quantity' => (string)$detail->unit_quantity,
                
                // Pricing from calculation
                'unit_price' => $detail->unit_quantity > 0 ? $breakdown['gross'] / $detail->unit_quantity : 0,
                'gross_value' => $breakdown['gross'],
                'discount_percentage' => $breakdown['discount_percentage'],
                'discount_value' => $breakdown['discount_value'],
                'ppn_value' => $breakdown['ppn_value'],
                'subtotal_after_discount' => $breakdown['subtotal_after_discount'],
                'net_value' => $breakdown['net_value'],
                
                // RCM Metadata
                'rec_comcode' => $staging->rec_comcode,
                'rec_areacode' => $staging->rec_areacode,
            ]);
            
            $lineNumber++;
        }
    }

    /**
     * Generate multiple invoices in batch
     * 
     * @param array $vendorSOIds
     * @return array ['success' => int, 'failed' => int, 'invoices' => array, 'errors' => array]
     */
    public function generateBatch(array $vendorSOIds): array
    {
        $success = 0;
        $failed = 0;
        $invoices = [];
        $errors = [];

        foreach ($vendorSOIds as $id) {
            $vendorSO = VendorSalesOrderH::find($id);
            
            if (!$vendorSO) {
                $errors[] = "Vendor SO ID {$id} not found";
                $failed++;
                continue;
            }

            try {
                $invoice = $this->generateFromVendorSO($vendorSO);
                $invoices[] = $invoice;
                $success++;
            } catch (Exception $e) {
                $errors[] = "SO {$vendorSO->code}: {$e->getMessage()}";
                $failed++;
            }
        }

        return [
            'success' => $success,
            'failed' => $failed,
            'invoices' => $invoices,
            'errors' => $errors,
        ];
    }
}
