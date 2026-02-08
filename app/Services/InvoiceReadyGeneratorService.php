<?php

namespace App\Services;

use App\Models\VendorSalesOrderH;
use App\Models\InvoiceReadyH;
use App\Models\InvoiceReadyD;
use Illuminate\Support\Facades\DB;
use Exception;

/**
 * Service untuk generate invoice ready (jalur langsung siap kirim)
 */
class InvoiceReadyGeneratorService
{
    /**
     * Validasi SO sebelum generate invoice ready
     */
    public function validateBeforeGenerate(VendorSalesOrderH $vendorSO): array
    {
        $errors = [];

        if ($vendorSO->is_retailer_valid !== true) {
            $errors[] = "Toko tidak ditemukan (retailer_code: {$vendorSO->retailer_code})";
        }

        if ($vendorSO->is_sku_valid !== true) {
            $invalidCount = $vendorSO->invalid_sku_count ?? 0;
            $errors[] = "Ada {$invalidCount} SKU tidak ditemukan di master";
        }

        if ($vendorSO->details()->count() === 0) {
            $errors[] = "SO tidak memiliki detail items (SKU kosong)";
        }

        if ($vendorSO->has_gantungan === true) {
            $amount = number_format($vendorSO->gantungan_amount ?? 0, 0, ',', '.');
            $errors[] = "Toko memiliki gantungan (AR) sebesar Rp {$amount}";
        }

        if (empty($vendorSO->rec_areacode)) {
            $errors[] = "Area belum dipilih";
        }

        $existing = InvoiceReadyH::where('vendor_so_id', $vendorSO->id)->first();
        if ($existing) {
            $errors[] = "Invoice ready sudah dibuat sebelumnya";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Generate invoice ready dari Vendor Sales Order
     */
    public function generateFromVendorSO(VendorSalesOrderH $vendorSO, bool $skipValidation = false): InvoiceReadyH
    {
        if (!$skipValidation) {
            $validation = $this->validateBeforeGenerate($vendorSO);
            if (!$validation['valid']) {
                throw new Exception("Validasi gagal: " . implode(", ", $validation['errors']));
            }
        }

        DB::beginTransaction();

        try {
            $ready = $this->createHeader($vendorSO);
            $this->createDetails($ready, $vendorSO);

            $ready->calculateTotals();
            $ready->save();

            $ready->update([
                'status' => 'ready',
                'sent_at' => null,
            ]);

            $vendorSO->update([
                'invoice_status' => 'GENERATED',
                'invoice_generated_at' => now(),
            ]);

            DB::commit();

            return $ready->fresh(['details']);
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Create header ready
     */
    protected function createHeader(VendorSalesOrderH $vendorSO): InvoiceReadyH
    {
        $retailerName = $vendorSO->getRetailerName();
        $areaCodeToUse = $vendorSO->rec_areacode ?? $vendorSO->site_code;

        $cabang = DB::connection('sqlsrv_tgu')
            ->table('ms_cabang')
            ->where('cab_code', $areaCodeToUse)
            ->first();

        if (!$cabang) {
            throw new Exception("Cabang tidak ditemukan: {$areaCodeToUse}. Pastikan rec_areacode sudah dipilih saat import.");
        }

        $type = $vendorSO->type ?: $vendorSO->details()->value('type');

        $ready = InvoiceReadyH::create([
            'vendor_so_id' => $vendorSO->id,
            'vendor_so_code' => $vendorSO->sales_order_number,
            'vendor_so_number' => $vendorSO->sales_order_number,

            'invimp_code' => null,
            'invoice_number' => $vendorSO->sales_order_number,
            'sales_order_number' => $vendorSO->sales_order_number,

            'retailer_code' => $vendorSO->retailer_code,
            'business_name' => $retailerName,

            'header_order_date' => $vendorSO->order_date,
            'header_request_delivery_date' => $vendorSO->order_date,
            'invoice_date' => now(),
            'delivered_date' => now(),

            'rec_comcode' => $cabang->cab_desc ?? $cabang->cab_code,
            'rec_areacode' => $cabang->cab_code,
            'site_code' => $vendorSO->site_code ?? ($cabang->cab_add_city ?? $cabang->cab_code),

            'type' => $type,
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

            'payment_method' => $vendorSO->payment_method,
            'order_type' => $vendorSO->terms == 0 ? 'CASH' : 'CREDIT',

            'status' => 'draft',
            'created_by' => auth()->user()->name ?? 'SYSTEM',
            'updated_by' => auth()->user()->name ?? 'SYSTEM',
        ]);

        return $ready;
    }

    /**
     * Create detail items
     */
    protected function createDetails(InvoiceReadyH $ready, VendorSalesOrderH $vendorSO): void
    {
        $lineNumber = 1;

        foreach ($vendorSO->details as $detail) {
            $breakdown = $detail->calculateDiscountBreakdown();

            InvoiceReadyD::create([
                'invoice_ready_h_id' => $ready->id,
                'vendor_so_code' => $vendorSO->sales_order_number,
                'vendor_so_detail_id' => $detail->id,

                'invimp_no' => $lineNumber,
                'line_number' => $lineNumber,

                'distributor_stock_keeping_unit' => $detail->stock_keeping_unit ?? $detail->sku,
                'principal_stock_keeping_unit' => $detail->principal_stock_keeping_unit ?? $detail->psku ?? $detail->stock_keeping_unit,
                'product_name' => $detail->product_name,
                'unit' => 'CTN',

                'unit_quantity' => $detail->unit_quantity,
                'eaches_quantity' => (string) $detail->unit_quantity,

                'unit_price' => $detail->unit_quantity > 0 ? $breakdown['gross'] / $detail->unit_quantity : 0,
                'gross_value' => $breakdown['gross'],
                'discount_percentage' => $breakdown['discount_percentage'],
                'discount_value' => $breakdown['discount_value'],
                'ppn_value' => $breakdown['ppn_value'],
                'subtotal_after_discount' => $breakdown['subtotal_after_discount'],
                'net_value' => $breakdown['net_value'],

                'rec_comcode' => $ready->rec_comcode,
                'rec_areacode' => $ready->rec_areacode,
            ]);

            $lineNumber++;
        }
    }
}
