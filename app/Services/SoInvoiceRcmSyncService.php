<?php

namespace App\Services;

use App\Models\SoInvoiceH;
use App\Models\SoInvoiceD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;
use Exception;

class SoInvoiceRcmSyncService
{
    protected InvoiceValidator $validator;

    public function __construct()
    {
        $this->validator = new InvoiceValidator();
    }
    /**
     * Sync single invoice to RCM import tables
     *
     * @param SoInvoiceH $invoice
     * @return array ['success' => bool, 'message' => string, 'reference' => string|null]
     */
    public function syncInvoice(SoInvoiceH $invoice): array
    {
        $startTime = microtime(true);
        
        try {
            // Comprehensive validation
            $validation = $this->validator->validate($invoice);
            
            if (!$validation['valid']) {
                $errorMessage = $this->validator->formatResult($validation);
                
                Log::warning("[INVOICE_SYNC] Validation failed", [
                    'invoice_number' => $invoice->invoice_number,
                    'errors' => $validation['errors'],
                    'warnings' => $validation['warnings'],
                ]);
                
                return [
                    'success' => false,
                    'message' => $errorMessage,
                    'reference' => null,
                    'validation' => $validation,
                ];
            }
            
            // Log warnings if any
            if (!empty($validation['warnings'])) {
                Log::info("[INVOICE_SYNC] Validation passed with warnings", [
                    'invoice_number' => $invoice->invoice_number,
                    'warnings' => $validation['warnings'],
                ]);
            }

            DB::beginTransaction();

            try {
                // Generate invimp_code
                $invimpCode = $this->generateInvimpCode();
                
                Log::info("[INVOICE_SYNC] Starting sync", [
                    'invoice_number' => $invoice->invoice_number,
                    'invimp_code' => $invimpCode,
                ]);

                // Prepare and insert header
                $headerData = $this->prepareHeaderData($invoice, $invimpCode);
                DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_h_import')
                    ->insert($headerData);

                // Prepare and insert details
                $detailsData = [];
                foreach ($invoice->details as $detail) {
                    $detailsData[] = $this->prepareDetailData($detail, $invimpCode);
                }
                
                if (!empty($detailsData)) {
                    DB::connection('sqlsrv_tgu')
                        ->table('tgu_tr_invoice_d_import')
                        ->insert($detailsData);
                }

                // Verify sync
                $verification = $this->validator->verifySync($invimpCode, $invoice);
                
                if (!$verification['verified']) {
                    throw new Exception("Post-sync verification failed: {$verification['message']}");
                }

                // Update local invoice status
                $this->updateSyncStatus($invoice, true, 'Successfully synced to RCM', $invimpCode);

                DB::commit();

                $duration = round((microtime(true) - $startTime) * 1000, 2);
                Log::info("[INVOICE_SYNC] Completed successfully", [
                    'invoice_number' => $invoice->invoice_number,
                    'invimp_code' => $invimpCode,
                    'duration_ms' => $duration,
                    'verification' => $verification['message'],
                ]);

                return [
                    'success' => true,
                    'message' => "Invoice synced successfully. RCM Invoice: {$invimpCode}. {$verification['message']}",
                    'reference' => $invimpCode,
                    'verification' => $verification,
                ];

            } catch (Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (Exception $e) {
            $errorMessage = "Sync failed: {$e->getMessage()}";
            
            Log::error("[INVOICE_SYNC] Failed", [
                'invoice_number' => $invoice->invoice_number,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->updateSyncStatus($invoice, false, $errorMessage);

            return [
                'success' => false,
                'message' => $errorMessage,
                'reference' => null,
            ];
        }
    }

    /**
     * Sync multiple invoices in batch
     *
     * @param Collection $invoices
     * @return array
     */
    public function syncBatch(Collection $invoices): array
    {
        $results = [
            'total' => $invoices->count(),
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'results' => [],
        ];

        foreach ($invoices as $invoice) {
            $result = $this->syncInvoice($invoice);
            
            $results['results'][] = [
                'invoice_number' => $invoice->invoice_number,
                'success' => $result['success'],
                'message' => $result['message'],
                'reference' => $result['reference'],
            ];

            if ($result['success']) {
                $results['success']++;
            } else {
                $results['failed']++;
            }
        }

        Log::info("[INVOICE_SYNC] Batch completed", $results);

        return $results;
    }

    /**
     * Retry all failed syncs with attempts below max
     *
     * @param int $maxAttempts
     * @return array
     */
    public function retrySyncFailed(int $maxAttempts = 3): array
    {
        $failedInvoices = SoInvoiceH::where('sync_status', 'FAILED')
            ->where('sync_attempts', '<', $maxAttempts)
            ->where('approval_status', 'APPROVED')
            ->get();

        Log::info("[INVOICE_SYNC] Retrying failed syncs", [
            'count' => $failedInvoices->count(),
            'max_attempts' => $maxAttempts,
        ]);

        return $this->syncBatch($failedInvoices);
    }

    /**
     * Validate invoice before sync
     *
     * @param SoInvoiceH $invoice
     * @return bool
     */
    protected function validateInvoice(SoInvoiceH $invoice): bool
    {
        // Check approval status
        if ($invoice->approval_status !== 'APPROVED') {
            Log::warning("[INVOICE_SYNC] Invoice not approved", [
                'invoice_number' => $invoice->invoice_number,
                'approval_status' => $invoice->approval_status,
            ]);
            return false;
        }

        // Check if already synced
        if ($invoice->sync_status === 'SYNCED') {
            Log::warning("[INVOICE_SYNC] Invoice already synced", [
                'invoice_number' => $invoice->invoice_number,
                'external_reference' => $invoice->external_reference,
            ]);
            return false;
        }

        // Check required fields
        $requiredFields = [
            'invoice_number', 'invoice_date', 'retailer_code', 
            'business_name', 'rec_areacode', 'grand_total'
        ];

        foreach ($requiredFields as $field) {
            if (empty($invoice->$field)) {
                Log::error("[INVOICE_SYNC] Missing required field", [
                    'invoice_number' => $invoice->invoice_number,
                    'field' => $field,
                ]);
                return false;
            }
        }

        // Check has details
        if ($invoice->details->isEmpty()) {
            Log::error("[INVOICE_SYNC] Invoice has no detail lines", [
                'invoice_number' => $invoice->invoice_number,
            ]);
            return false;
        }

        return true;
    }

    /**
     * Generate invimp_code with format INV-YYYYMM-XXXXX
     *
     * @return string
     */
    protected function generateInvimpCode(): string
    {
        $yearMonth = date('Ym'); // Format: 202512
        $prefix = "INV-{$yearMonth}-";

        // Lock to prevent concurrent generation
        return DB::connection('sqlsrv_tgu')->transaction(function () use ($prefix, $yearMonth) {
            // Get last invoice number for current month
            $lastInvoice = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import')
                ->where('invimp_code', 'LIKE', $prefix . '%')
                ->orderByDesc('invimp_code')
                ->lockForUpdate() // Prevent race condition
                ->value('invimp_code');

            if ($lastInvoice) {
                // Extract sequence number and increment
                $lastSequence = (int) substr($lastInvoice, -5);
                $newSequence = $lastSequence + 1;
            } else {
                // First invoice of the month
                $newSequence = 1;
            }

            // Format with 5-digit padding
            $invimpCode = $prefix . str_pad($newSequence, 5, '0', STR_PAD_LEFT);

            Log::info("[INVOICE_SYNC] Generated invimp_code", [
                'invimp_code' => $invimpCode,
                'last_invoice' => $lastInvoice,
                'sequence' => $newSequence,
            ]);

            return $invimpCode;
        });
    }

    /**
     * Get cabang description from ms_cabang
     *
     * @param string $areaCode
     * @return string|null
     */
    protected function getCabangDesc(string $areaCode): ?string
    {
        $cacheKey = "cabang_desc_{$areaCode}";

        return Cache::remember($cacheKey, 3600, function () use ($areaCode) {
            $result = DB::connection('sqlsrv_tgu')
                ->table('ms_cabang')
                ->where('cab_code', $areaCode)
                ->value('cab_desc');

            if (!$result) {
                Log::warning("[INVOICE_SYNC] Cabang not found", [
                    'area_code' => $areaCode,
                ]);
            }

            return $result;
        });
    }

    /**
     * Get site code (cab_add_city) from ms_cabang
     *
     * @param string $areaCode
     * @return string|null
     */
    protected function getSiteCode(string $areaCode): ?string
    {
        $cacheKey = "cabang_site_{$areaCode}";

        return Cache::remember($cacheKey, 3600, function () use ($areaCode) {
            $result = DB::connection('sqlsrv_tgu')
                ->table('ms_cabang')
                ->where('cab_code', $areaCode)
                ->value('cab_add_city');

            if (!$result) {
                Log::warning("[INVOICE_SYNC] Site code not found", [
                    'area_code' => $areaCode,
                ]);
            }

            return $result;
        });
    }

    /**
     * Prepare header data for RCM import
     *
     * @param SoInvoiceH $invoice
     * @param string $invimpCode
     * @return array
     */
    protected function prepareHeaderData(SoInvoiceH $invoice, string $invimpCode): array
    {
        // Get cabang description
        $recComcode = $this->getCabangDesc($invoice->rec_areacode) ?? $invoice->rec_areacode;
        
        // Get site code from ms_cabang.cab_add_city
        $siteCode = $this->getSiteCode($invoice->rec_areacode);

        // Payment method sudah dalam format terms (0=Cash, 12=Credit)
        $terms = (int) $invoice->payment_method;

        return [
            'rec_comcode' => $recComcode,
            'rec_areacode' => $invoice->rec_areacode,
            'invimp_code' => $invimpCode, // Generated INV-YYYYMM-XXXXX
            'site_code' => $siteCode, // From ms_cabang.cab_add_city
            'invoice_number' => $invoice->invoice_number,
            'sales_order_number' => $invoice->so_number,
            'type' => 'CS', // Fixed value
            'retailer_code' => $invoice->retailer_code,
            'retailer_name' => $invoice->retailer_name,
            'sales_representative_code' => $invoice->sr_code,
            'invoice_date' => \Carbon\Carbon::parse($invoice->invoice_date)->format('Y-m-d'),
            'sales_order_date' => $invoice->so_date ? \Carbon\Carbon::parse($invoice->so_date)->format('Y-m-d') : null,
            'terms' => $terms, // 0 for CASH, 12 for CREDIT
            'billing_retailer_code' => $invoice->retailer_code,
            'billing_retailer_name' => $invoice->retailer_name,
            'net_value' => $invoice->grand_total,
            'line_count' => $invoice->total_items,
            'last_updated_at' => now(),
            'branch_code' => $invoice->rec_areacode,
            'status' => 'NONE',
            'movloc_code' => 'NONE',
            'client' => $invoice->preferred_unit_bisnis ?? 'Heinz', // Unit bisnis (Heinz, Kraft, etc)
            'client_status' => '01',
            'Dispatch_to' => 'NONE',
            'Kulier' => 'NONE',
            'rec_status' => '1',
            'rec_usercreated' => \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::user()->name : 'System',
            'rec_userupdate' => \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::user()->name : 'System',
            'rec_datecreated' => now(),
            'rec_dateupdate' => now(),
        ];
    }

    /**
     * Prepare detail data for RCM import
     *
     * @param SoInvoiceD $detail
     * @param string $invimpCode
     * @return array
     */
    protected function prepareDetailData(SoInvoiceD $detail, string $invimpCode): array
    {
        // Get rec_comcode from rec_areacode (same as header)
        $recComcode = $this->getCabangDesc($detail->header->rec_areacode) ?? $detail->header->rec_areacode;
        
        // Get site_code from ms_cabang.cab_add_city
        $siteCode = $this->getSiteCode($detail->header->rec_areacode);
        
        return [
            'rec_comcode' => $recComcode,  // Sync dengan rec_areacode seperti di header
            'rec_areacode' => $detail->header->rec_areacode,
            'invimp_code' => $invimpCode,
            'invimp_no' => (int) $detail->line_number,  // Cast to integer
            'site_code' => $siteCode,  // From ms_cabang.cab_add_city
            'invoice_number' => $detail->header->invoice_number,
            'type' => 'SD',  // Fixed value
            'line_number' => (int) $detail->line_number,  // Cast to integer
            'distributor_stock_keeping_unit' => $detail->sku,
            'unit_quantity' => (int) $detail->quantity,  // Cast to integer
            'unit' => $detail->uom ?? 'PCS',
            'unit_price' => (float) $detail->unit_price,
            'gross_value' => (float) $detail->line_total,
            'net_value' => (float) $detail->line_total,
            'last_updated_at' => now(),  // Waktu update terbaru
        ];
    }

    /**
     * Update invoice sync status
     *
     * @param SoInvoiceH $invoice
     * @param bool $success
     * @param string|null $message
     * @param string|null $reference
     * @return void
     */
    protected function updateSyncStatus(
        SoInvoiceH $invoice, 
        bool $success, 
        ?string $message = null,
        ?string $reference = null
    ): void {
        $updates = [
            'sync_status' => $success ? 'SYNCED' : 'FAILED',
            'sync_message' => $message,
            'sync_attempts' => $invoice->sync_attempts + 1,
        ];

        if ($success) {
            $updates['synced_at'] = now();
            $updates['external_reference'] = $reference;
        }

        $invoice->update($updates);

        Log::info("[INVOICE_SYNC] Status updated", [
            'invoice_number' => $invoice->invoice_number,
            'sync_status' => $updates['sync_status'],
            'sync_attempts' => $updates['sync_attempts'],
            'external_reference' => $reference,
        ]);
    }

    /**
     * Get sync statistics
     *
     * @return array
     */
    public function getSyncStatistics(): array
    {
        return [
            'total_invoices' => SoInvoiceH::count(),
            'synced' => SoInvoiceH::where('sync_status', 'SYNCED')->count(),
            'pending' => SoInvoiceH::where('sync_status', 'NOT_SYNCED')->count(),
            'failed' => SoInvoiceH::where('sync_status', 'FAILED')->count(),
            'approved_pending_sync' => SoInvoiceH::where('approval_status', 'APPROVED')
                ->where('sync_status', 'NOT_SYNCED')
                ->count(),
        ];
    }
}
