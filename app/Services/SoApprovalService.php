<?php

namespace App\Services;

use App\Models\SoApproval;
use App\Models\SoApprovalConfig;
use App\Models\SoApprovalItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SoApprovalService
{
    /**
     * Check if an SO requires approval based on credit limit
     */
    public function checkSoRequiresApproval(array $soData): ?array
    {
        $creditLimit = floatval($soData['credit_limit'] ?? 0);
        $currentAr = floatval($soData['current_ar'] ?? 0);
        $soValue = floatval($soData['so_value'] ?? $soData['so_total_value'] ?? 0);

        // Calculate available credit and over credit
        $availableLimit = $creditLimit - $currentAr;
        $overLimitAmount = max(0, $soValue - $availableLimit);
        $overLimitPercent = $creditLimit > 0 ? ($overLimitAmount / $creditLimit) * 100 : 0;

        // If not over credit, no approval needed
        if ($overLimitAmount <= 0) {
            return null;
        }

        // Find matching config
        $config = SoApprovalConfig::findMatchingConfig($overLimitPercent, $soValue);

        if (!$config) {
            // Default to level 4 if no config matches but over credit
            return [
                'requires_approval' => true,
                'level_required' => 4,
                'over_limit_amount' => $overLimitAmount,
                'over_limit_percent' => $overLimitPercent,
                'available_limit' => $availableLimit,
                'config_code' => 'DEFAULT',
            ];
        }

        return [
            'requires_approval' => true,
            'level_required' => $config->approval_level,
            'over_limit_amount' => $overLimitAmount,
            'over_limit_percent' => $overLimitPercent,
            'available_limit' => $availableLimit,
            'config_code' => $config->code,
        ];
    }

    /**
     * Create an approval request from SO data
     */
    public function createApprovalFromSo(array $soData, array $items = [], bool $isUrgent = false): SoApproval
    {
        return DB::transaction(function () use ($soData, $items, $isUrgent) {
            // Check if already exists
            $existing = SoApproval::where('so_code', $soData['so_code'] ?? $soData['so_number'])
                ->first();

            if ($existing) {
                Log::info('SO Approval already exists', ['approval_code' => $existing->approval_code]);
                return $existing;
            }

            // Calculate credit check
            $creditCheck = $this->checkSoRequiresApproval($soData);

            if (!$creditCheck) {
                throw new \Exception('SO does not require approval - within credit limit');
            }

            // Create approval
            $approval = SoApproval::create([
                // SO Codes
                'so_code' => $soData['so_code'] ?? $soData['so_number'],
                'so_import_code' => $soData['so_import_code'] ?? $soData['rcm_so_code'] ?? null,
                'order_code' => $soData['order_code'] ?? null,
                'source_system' => $soData['source_system'] ?? $soData['so_source'] ?? 'IMPORT',

                // Retailer Info
                'retailer_code' => $soData['retailer_code'],
                'retailer_name' => $soData['retailer_name'],
                'area_code' => $soData['area_code'] ?? null,
                'branch_code' => $soData['branch_code'] ?? null,

                // SO Data
                'so_date' => Carbon::parse($soData['so_date']),
                'so_value' => $soData['so_value'] ?? $soData['so_total_value'] ?? 0,
                'so_items_count' => count($items),

                // Credit Information
                'credit_limit' => $soData['credit_limit'] ?? 0,
                'current_ar' => $soData['current_ar'] ?? 0,
                'available_limit' => $creditCheck['available_limit'],
                'over_limit_amount' => $creditCheck['over_limit_amount'],
                'over_limit_percent' => $creditCheck['over_limit_percent'],

                // Approval Configuration
                'config_id' => $soData['config_id'] ?? null,
                'level_required' => $creditCheck['level_required'],
                'current_level' => 0,

                // Status
                'status' => SoApproval::STATUS_PENDING,
                'is_urgent' => $isUrgent,

                // Notes
                'request_note' => $soData['request_note'] ?? $soData['notes'] ?? null,
            ]);

            // Create items
            foreach ($items as $item) {
                SoApprovalItem::create([
                    'so_approval_id' => $approval->id,
                    'rcm_item_id' => $item['rcm_item_id'] ?? null,
                    'line_number' => $item['line_number'] ?? 1,
                    'sku_code' => $item['sku_code'],
                    'sku_name' => $item['sku_name'],
                    'uom' => $item['uom'] ?? 'PCS',
                    'qty_order' => $item['qty_order'],
                    'qty_approved' => $item['qty_order'], // Default same as order
                    'unit_price' => $item['unit_price'] ?? 0,
                    'discount_percent' => $item['discount_percent'] ?? 0,
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'line_total' => $item['line_total'] ?? ($item['qty_order'] * ($item['unit_price'] ?? 0)),
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            // Create history
            $approval->histories()->create([
                'action_type' => 'CREATE',
                'old_status' => null,
                'new_status' => SoApproval::STATUS_PENDING,
                'notes' => 'Approval request created from SO import',
                'metadata' => json_encode([
                    'over_limit_percent' => $creditCheck['over_limit_percent'],
                    'level_required' => $creditCheck['level_required'],
                ]),
            ]);

            Log::info('SO Approval created', [
                'approval_code' => $approval->approval_code,
                'so_code' => $approval->so_code,
                'level_required' => $approval->level_required,
                'over_limit_percent' => $approval->over_limit_percent,
            ]);

            return $approval;
        });
    }

    /**
     * Create an approval request from SO data - ALWAYS create (no credit check required)
     * All SOs need approval regardless of credit limit
     */
    public function createApprovalFromSoAlways(array $soData, array $items = [], bool $isOverCredit = false): SoApproval
    {
        return DB::transaction(function () use ($soData, $items, $isOverCredit) {
            // Check if already exists
            $existing = SoApproval::where('so_code', $soData['so_code'] ?? $soData['so_number'])
                ->first();

            if ($existing) {
                Log::info('SO Approval already exists', ['approval_code' => $existing->approval_code]);
                return $existing;
            }

            // Calculate credit info for display
            $creditLimit = floatval($soData['credit_limit'] ?? 0);
            $currentAr = floatval($soData['current_ar'] ?? 0);
            $soValue = floatval($soData['so_value'] ?? 0);
            $availableLimit = max(0, $creditLimit - $currentAr);
            $overLimitAmount = max(0, $soValue - $availableLimit);
            $overLimitPercent = $creditLimit > 0 ? ($overLimitAmount / $creditLimit) * 100 : 0;

            // Create approval - level always 1 (single level)
            $approval = SoApproval::create([
                // SO Codes
                'so_code' => $soData['so_code'] ?? $soData['so_number'],
                'so_import_code' => $soData['so_import_code'] ?? null,
                'order_code' => $soData['order_code'] ?? null,
                'source_system' => $soData['source_system'] ?? 'IMPORT',

                // Retailer Info
                'retailer_code' => $soData['retailer_code'],
                'retailer_name' => $soData['retailer_name'],
                'area_code' => $soData['area_code'] ?? null,
                'branch_code' => $soData['branch_code'] ?? null,

                // SO Data
                'so_date' => Carbon::parse($soData['so_date']),
                'so_value' => $soValue,
                'so_items_count' => count($items),

                // Credit Information
                'credit_limit' => $creditLimit,
                'current_ar' => $currentAr,
                'available_limit' => $availableLimit,
                'over_limit_amount' => $overLimitAmount,
                'over_limit_percent' => $overLimitPercent,

                // Approval Configuration - single level
                'config_id' => null,
                'level_required' => 1,
                'current_level' => 0,

                // Status
                'status' => SoApproval::STATUS_PENDING,
                'is_urgent' => $isOverCredit, // Mark as urgent if over credit

                // Notes
                'request_note' => $isOverCredit ? 'SO melebihi credit limit' : null,
            ]);

            // Create items
            foreach ($items as $item) {
                SoApprovalItem::create([
                    'so_approval_id' => $approval->id,
                    'sku_code' => $item['sku_code'],
                    'sku_name' => $item['sku_name'],
                    'uom' => $item['uom'] ?? 'PCS',
                    'qty_pcs' => $item['qty_order'] ?? $item['qty_pcs'] ?? 0,
                    'unit_price' => $item['unit_price'] ?? 0,
                    'discount_percent' => $item['discount_percent'] ?? 0,
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'line_value' => $item['line_total'] ?? $item['line_value'] ?? (($item['qty_order'] ?? $item['qty_pcs'] ?? 0) * ($item['unit_price'] ?? 0)),
                ]);
            }

            // Create history
            $approval->histories()->create([
                'action_type' => 'CREATE',
                'old_status' => null,
                'new_status' => SoApproval::STATUS_PENDING,
                'notes' => $isOverCredit 
                    ? 'Approval request created - OVER CREDIT LIMIT' 
                    : 'Approval request created from SO import',
                'metadata' => json_encode([
                    'is_over_credit' => $isOverCredit,
                    'over_limit_percent' => $overLimitPercent,
                ]),
            ]);

            Log::info('SO Approval created (always)', [
                'approval_code' => $approval->approval_code,
                'so_code' => $approval->so_code,
                'is_over_credit' => $isOverCredit,
                'over_limit_percent' => $overLimitPercent,
            ]);

            return $approval;
        });
    }

    /**
     * Sync SO from RCM database
     */
    public function syncFromRcm(\DateTime $fromDate = null, \DateTime $toDate = null): array
    {
        $fromDate = $fromDate ?? Carbon::today();
        $toDate = $toDate ?? Carbon::today();

        $stats = [
            'total_checked' => 0,
            'requires_approval' => 0,
            'created' => 0,
            'skipped' => 0,
            'errors' => 0,
        ];

        try {
            // Get SOs from RCM that might need approval
            $soList = $this->fetchSoFromRcm($fromDate, $toDate);

            foreach ($soList as $soData) {
                $stats['total_checked']++;

                try {
                    // Check if requires approval
                    $check = $this->checkSoRequiresApproval($soData);

                    if (!$check) {
                        $stats['skipped']++;
                        continue;
                    }

                    $stats['requires_approval']++;

                    // Check if already exists
                    $existing = SoApproval::where('so_code', $soData['so_number'])->first();
                    if ($existing) {
                        $stats['skipped']++;
                        continue;
                    }

                    // Get items
                    $items = $this->fetchSoItemsFromRcm($soData['rcm_so_id']);

                    // Create approval
                    $this->createApprovalFromSo($soData, $items);
                    $stats['created']++;

                } catch (\Exception $e) {
                    $stats['errors']++;
                    Log::error('Error syncing SO', [
                        'so_number' => $soData['so_number'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ]);
                }
            }

        } catch (\Exception $e) {
            Log::error('Error fetching SOs from RCM', ['error' => $e->getMessage()]);
            throw $e;
        }

        return $stats;
    }

    /**
     * Fetch SO list from RCM database
     */
    protected function fetchSoFromRcm(\DateTime $fromDate, \DateTime $toDate): array
    {
        // Check if RCM connection is available
        try {
            $connection = DB::connection('sqlsrv_tgu');
        } catch (\Exception $e) {
            Log::warning('RCM connection not available, returning empty array');
            return [];
        }

        $results = $connection->select("
            SELECT 
                h.ID_TR_ORDERTAKE_SALES as rcm_so_id,
                h.NO_BUKTI as so_number,
                h.TGL_BUKTI as so_date,
                h.SOURCE as so_source,
                h.ID_CUSTOMER as retailer_code,
                c.CUSTOMER_NAME as retailer_name,
                c.ADDRESS as retailer_address,
                c.PHONE as retailer_phone,
                h.ID_EMPLOYEE as salesman_code,
                e.EMPLOYEE_NAME as salesman_name,
                h.ID_AREA as area_code,
                a.AREA_NAME as area_name,
                h.ID_BRANCH as branch_code,
                b.BRANCH_NAME as branch_name,
                ISNULL(r.CREDIT_LIMIT, 0) as credit_limit,
                ISNULL(r.CURRENT_AR, 0) as current_ar,
                ISNULL(h.GRAND_TOTAL, 0) as so_value,
                h.REMARK as request_note
            FROM TGU_tr_ordertake_sales_h h
            LEFT JOIN ms_customer c ON h.ID_CUSTOMER = c.ID_CUSTOMER
            LEFT JOIN ms_employee e ON h.ID_EMPLOYEE = e.ID_EMPLOYEE
            LEFT JOIN ms_area a ON h.ID_AREA = a.ID_AREA
            LEFT JOIN ms_branch b ON h.ID_BRANCH = b.ID_BRANCH
            LEFT JOIN tgu_ms_retailer r ON h.ID_CUSTOMER = r.ID_CUSTOMER
            WHERE h.TGL_BUKTI BETWEEN ? AND ?
            AND h.STATUS = 'A'
            ORDER BY h.TGL_BUKTI DESC
        ", [$fromDate->format('Y-m-d'), $toDate->format('Y-m-d')]);

        return collect($results)->map(function ($row) {
            return (array) $row;
        })->toArray();
    }

    /**
     * Fetch SO items from RCM database
     */
    protected function fetchSoItemsFromRcm($soId): array
    {
        try {
            $connection = DB::connection('sqlsrv_tgu');
        } catch (\Exception $e) {
            Log::warning('RCM connection not available, returning empty items');
            return [];
        }

        $results = $connection->select("
            SELECT 
                d.ID_TR_ORDERTAKE_SALES_D as rcm_item_id,
                d.LINE_NO as line_number,
                d.ID_PRODUCT as sku_code,
                p.PRODUCT_NAME as sku_name,
                d.UOM as uom,
                d.QTY as qty_order,
                d.PRICE as unit_price,
                d.DISC_PERCENT as discount_percent,
                d.DISC_AMOUNT as discount_amount,
                d.AMOUNT as line_total,
                d.REMARK as notes
            FROM TGU_tr_ordertake_sales_d d
            LEFT JOIN ms_product p ON d.ID_PRODUCT = p.ID_PRODUCT
            WHERE d.ID_TR_ORDERTAKE_SALES = ?
            ORDER BY d.LINE_NO
        ", [$soId]);

        return collect($results)->map(function ($row) {
            return (array) $row;
        })->toArray();
    }

    /**
     * Update approval status back to RCM when fully approved
     */
    public function syncApprovalToRcm(SoApproval $approval): bool
    {
        if ($approval->status !== SoApproval::STATUS_APPROVED) {
            return false;
        }

        if (!$approval->so_import_code) {
            Log::warning('Cannot sync to RCM - no so_import_code', ['approval_code' => $approval->approval_code]);
            return false;
        }

        try {
            $connection = DB::connection('sqlsrv_tgu');

            // Update RCM SO with approval info
            $connection->update("
                UPDATE TGU_tr_ordertake_sales_h 
                SET 
                    IS_APPROVED = 1,
                    APPROVED_BY = ?,
                    APPROVED_DATE = GETDATE(),
                    APPROVAL_CODE = ?
                WHERE ID_TR_ORDERTAKE_SALES = ?
            ", [
                $approval->{"level{$approval->level_required}_approved_by_name"} ?? 'SYSTEM',
                $approval->approval_code,
                $approval->rcm_so_id,
            ]);

            // Update local sync status
            $approval->update([
                'synced_to_rcm' => true,
                'synced_at' => now(),
            ]);

            Log::info('Approval synced to RCM', [
                'approval_code' => $approval->approval_code,
                'rcm_so_id' => $approval->rcm_so_id,
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Error syncing approval to RCM', [
                'approval_code' => $approval->approval_code,
                'error' => $e->getMessage(),
            ]);

            $approval->update([
                'synced_to_rcm' => false,
                'sync_error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Get pending approvals for a specific user role
     */
    public function getPendingForRole(string $role): \Illuminate\Database\Eloquent\Collection
    {
        $levelMap = [
            'supervisor' => 1,
            'area_manager' => 2,
            'finance' => 3,
            'director' => 4,
        ];

        $level = $levelMap[strtolower($role)] ?? null;

        if (!$level) {
            return SoApproval::where('status', 'like', '%PENDING%')->get();
        }

        $status = "LEVEL{$level}_PENDING";

        return SoApproval::where('status', $status)->get();
    }
}
