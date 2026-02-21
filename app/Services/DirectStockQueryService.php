<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class DirectStockQueryService
{
    /**
     * Get stock for a single SKU from temp_stock_sku table
     * Gets ONLY the latest record per sku_order+areacode+bisnis based on created_at
     * Used for SO Head stock lookup
     * 
     * @param string $sku SKU order code (sku_order)
     * @param string $areaCode Area code (areacode, e.g., TGU0011)
     * @param string|null $bisnis Unit bisnis filter (optional)
     * @return int stock_akhir from latest record
     */
    public function getStockFromTempTable(string $sku, string $areaCode, ?string $bisnis = null): int
    {
        $skuEscaped = str_replace("'", "''", $sku);
        $areaEscaped = str_replace("'", "''", $areaCode);
        
        $bisnisFilter = '';
        $bisnisPartition = '';
        if ($bisnis) {
            $bisnisEscaped = str_replace("'", "''", $bisnis);
            $bisnisFilter = "AND bisnis = '{$bisnisEscaped}'";
            $bisnisPartition = ", bisnis";
        }
        
        // Get only the latest record per sku_order+areacode+bisnis
        $result = DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT ISNULL(SUM(stock_akhir), 0) as stock
                FROM (
                    SELECT 
                        stock_akhir,
                        ROW_NUMBER() OVER (
                            PARTITION BY sku_order, areacode {$bisnisPartition}
                            ORDER BY created_at DESC
                        ) AS RN
                    FROM temp_stock_sku WITH (NOLOCK)
                    WHERE sku_order = '{$skuEscaped}'
                      AND areacode = '{$areaEscaped}'
                      {$bisnisFilter}
                ) sub
                WHERE sub.RN = 1
            ");
            
        return (int) ($result->stock ?? 0);
    }
    
    /**
     * Get stock for multiple SKUs from temp_stock_sku table
     * Gets ONLY the latest record per sku_order+areacode+bisnis based on created_at
     * Used for SO Head stock lookup
     * 
     * @param array $skus Array of SKU order codes
     * @param string $areaCode Area code (areacode, e.g., TGU0011)
     * @param string|null $bisnis Unit bisnis filter (optional)
     * @return array [sku => stock_akhir]
     */
    public function getMultipleStockFromTempTable(array $skus, string $areaCode, ?string $bisnis = null): array
    {
        if (empty($skus)) {
            return [];
        }
        
        $skuList = collect($skus)
            ->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")
            ->implode(',');
            
        $areaEscaped = str_replace("'", "''", $areaCode);
        
        $bisnisFilter = '';
        $bisnisPartition = '';
        if ($bisnis) {
            $bisnisEscaped = str_replace("'", "''", $bisnis);
            $bisnisFilter = "AND bisnis = '{$bisnisEscaped}'";
            $bisnisPartition = ", bisnis";
        }
        
        // Get only the latest record per sku_order+areacode+bisnis
        $results = DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    sku_order,
                    SUM(stock_akhir) as stock
                FROM (
                    SELECT 
                        sku_order,
                        stock_akhir,
                        ROW_NUMBER() OVER (
                            PARTITION BY sku_order, areacode {$bisnisPartition}
                            ORDER BY created_at DESC
                        ) AS RN
                    FROM temp_stock_sku WITH (NOLOCK)
                    WHERE sku_order IN ({$skuList})
                      AND areacode = '{$areaEscaped}'
                      {$bisnisFilter}
                ) sub
                WHERE sub.RN = 1
                GROUP BY sku_order
            ");
        
        $stock = [];
        foreach ($results as $row) {
            $stock[$row->sku_order] = (int) $row->stock;
        }
        
        // Fill missing SKUs with 0
        foreach ($skus as $sku) {
            if (!isset($stock[$sku])) {
                $stock[$sku] = 0;
            }
        }
        
        return $stock;
    }
    
    /**
     * Get real-time stock for a single SKU
     * Uses Stock_akhir from latest record per rack
     * Query matches RCM stored procedure logic:
     * - JOIN tgu_ms_rack_internal for rack validation
     * - Filter by rack_active != 0, rack_branch = @branch
     * - Include Transit via UNION ALL
     * - Date filter >= 2022/05/01
     * 
     * @param string $sku SKU code (ms_product_business_order_code)
     * @param string|null $branch Area/branch code filter (rec_areacode, e.g., TGU0008)
     * @param string|null $unitBisnis Unit bisnis filter (e.g., 'Heinz', 'Heinz Project')
     * @return int Total stock
     */
    public function getStockRealtime(string $sku, ?string $branch = null, ?string $unitBisnis = null): int
    {
        $branchFilter = '';
        $unitBisnisFilter = '';
        
        if ($branch) {
            $branchEscaped = str_replace("'", "''", $branch);
            $branchFilter = "AND rack.rec_areacode = '{$branchEscaped}'";
        }
        
        if ($unitBisnis) {
            $unitBisnisEscaped = str_replace("'", "''", $unitBisnis);
            $unitBisnisFilter = "AND rack.unit_bisnis = '{$unitBisnisEscaped}'";
        }
        
        $skuEscaped = str_replace("'", "''", $sku);
        
        // Query matches RCM SP logic - TANPA Transit (hanya rack fisik)
        $result = DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT SUM(Stock_akhir) as stock FROM (
                    -- Hanya rack fisik (exclude Transit)
                    SELECT racksku.Stock_akhir
                    FROM (
                        SELECT
                            rack.ms_rack_code,
                            rack.ms_product_business_code,
                            rack.ms_product_business_order_code,
                            rack.Stock_akhir,
                            ROW_NUMBER() OVER (
                                PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_product_code, rack.ms_rack_code
                                ORDER BY rack.rec_dateupdate DESC
                            ) AS RN
                        FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                        WHERE rack.ms_product_business_order_code = '{$skuEscaped}'
                          AND rack.ms_rack_code != 'Transit'
                          {$branchFilter}
                          {$unitBisnisFilter}
                    ) racksku
                    INNER JOIN tgu_ms_rack_internal orackinternal 
                        ON racksku.ms_rack_code = orackinternal.rack_internal_code
                        AND orackinternal.rack_active != 0
                        " . ($branch ? "AND orackinternal.rack_branch = '{$branchEscaped}'" : "") . "
                    INNER JOIN (
                        SELECT 
                            SKU_Business,
                            SKU_default,
                            SKU_description,
                            ROW_NUMBER() OVER (PARTITION BY SKU_Business ORDER BY SKU_description) AS ProductRN
                        FROM tgu_ms_product_Business WITH (NOLOCK)
                    ) oproduct 
                        ON racksku.ms_product_business_code = oproduct.SKU_default
                        AND racksku.ms_product_business_order_code = oproduct.SKU_Business
                        AND oproduct.ProductRN = 1
                    WHERE racksku.RN = 1
                      AND racksku.Stock_akhir != 0
                ) rack_stock
            ");
            
        return (int) ($result->stock ?? 0);
    }
    
    /**
     * Get real-time stock for multiple SKUs
     * Uses Stock_akhir from latest record per rack
     * Query matches RCM stored procedure logic
     * Returns array keyed by SKU
     * 
     * @param array $skus Array of SKU codes
     * @param string|null $branch Area/branch code filter (rec_areacode)
     * @param string|null $unitBisnis Unit bisnis filter (optional)
     * @return array [sku => stock]
     */
    public function getMultipleStockRealtime(array $skus, ?string $branch = null, ?string $unitBisnis = null): array
    {
        if (empty($skus)) {
            return [];
        }
        
        $skuList = collect($skus)
            ->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")
            ->implode(',');
        
        $branchFilter = '';
        $branchJoinFilter = '';
        if ($branch) {
            $branchEscaped = str_replace("'", "''", $branch);
            $branchFilter = "AND rack.rec_areacode = '{$branchEscaped}'";
            $branchJoinFilter = "AND orackinternal.rack_branch = '{$branchEscaped}'";
        }
        
        $unitBisnisFilter = '';
        if ($unitBisnis) {
            $unitBisnisEscaped = str_replace("'", "''", $unitBisnis);
            $unitBisnisFilter = "AND rack.unit_bisnis = '{$unitBisnisEscaped}'";
        }
        
        // Query matches RCM SP logic - TANPA Transit (hanya rack fisik)
        $results = DB::connection('sqlsrv_tgu')
            ->select("
                SELECT sku, SUM(Stock_akhir) as stock FROM (
                    -- Hanya rack fisik (exclude Transit)
                    SELECT 
                        racksku.ms_product_business_order_code as sku,
                        racksku.Stock_akhir
                    FROM (
                        SELECT
                            rack.ms_rack_code,
                            rack.ms_product_business_code,
                            rack.ms_product_business_order_code,
                            rack.Stock_akhir,
                            ROW_NUMBER() OVER (
                                PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_product_code, rack.ms_rack_code
                                ORDER BY rack.rec_dateupdate DESC
                            ) AS RN
                        FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                        WHERE rack.ms_product_business_order_code IN ({$skuList})
                          AND rack.ms_rack_code != 'Transit'
                          {$branchFilter}
                          {$unitBisnisFilter}
                    ) racksku
                    INNER JOIN tgu_ms_rack_internal orackinternal 
                        ON racksku.ms_rack_code = orackinternal.rack_internal_code
                        AND orackinternal.rack_active != 0
                        {$branchJoinFilter}
                    INNER JOIN (
                        SELECT 
                            SKU_Business,
                            SKU_default,
                            SKU_description,
                            ROW_NUMBER() OVER (PARTITION BY SKU_Business ORDER BY SKU_description) AS ProductRN
                        FROM tgu_ms_product_Business WITH (NOLOCK)
                    ) oproduct 
                        ON racksku.ms_product_business_code = oproduct.SKU_default
                        AND racksku.ms_product_business_order_code = oproduct.SKU_Business
                        AND oproduct.ProductRN = 1
                    WHERE racksku.RN = 1
                      AND racksku.Stock_akhir != 0
                ) rack_stock
                GROUP BY sku
            ");
        
        $stock = [];
        foreach ($results as $row) {
            $stock[$row->sku] = (int) $row->stock;
        }
        
        // Fill missing SKUs with 0
        foreach ($skus as $sku) {
            if (!isset($stock[$sku])) {
                $stock[$sku] = 0;
            }
        }
        
        return $stock;
    }
    
    /**
     * Get all stock summaries per SKU per area (for table listing)
     * Returns data like stock_summaries table but directly from RCM
     * Query matches RCM stored procedure logic
     * 
     * @param string|null $areaCode Filter by specific area code
     * @param string|null $search Search by SKU code
     * @param int $limit Number of records
     * @param int $offset Offset for pagination
     */
    public function getAllStockSummaries(?string $areaCode = null, ?string $search = null, int $limit = 50, int $offset = 0): Collection
    {
        $branchFilter = '';
        $branchJoinFilter = '';
        $searchFilter = '';
        
        if ($areaCode) {
            $areaEscaped = str_replace("'", "''", $areaCode);
            $branchFilter = "AND rack.rec_areacode = '{$areaEscaped}'";
            $branchJoinFilter = "AND orackinternal.rack_branch = '{$areaEscaped}'";
        }
        
        if ($search) {
            $searchEscaped = str_replace("'", "''", $search);
            $searchFilter = "AND (racksku.ms_product_business_order_code LIKE '%{$searchEscaped}%' OR oproduct.SKU_description LIKE '%{$searchEscaped}%')";
        }
        
        // Query matches RCM SP logic - TANPA Transit (hanya rack fisik)
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    product_code,
                    MAX(product_name) as product_name,
                    area_code,
                    MAX(area_name) as area_name,
                    SUM(Stock_akhir) as current_stock,
                    COUNT(DISTINCT rack_code) as rack_count,
                    MAX(last_updated) as last_updated
                FROM (
                    -- Hanya rack fisik (exclude Transit)
                    SELECT 
                        racksku.ms_product_business_order_code as product_code,
                        oproduct.SKU_description as product_name,
                        racksku.rec_areacode as area_code,
                        racksku.rec_comcode as area_name,
                        racksku.ms_rack_code as rack_code,
                        racksku.Stock_akhir,
                        racksku.rec_dateupdate as last_updated
                    FROM (
                        SELECT
                            rack.ms_rack_code,
                            rack.ms_product_business_code,
                            rack.ms_product_business_order_code,
                            rack.rec_areacode,
                            rack.rec_comcode,
                            rack.Stock_akhir,
                            rack.rec_dateupdate,
                            ROW_NUMBER() OVER (
                                PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_product_code, rack.ms_rack_code
                                ORDER BY rack.rec_dateupdate DESC
                            ) AS RN
                        FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                        WHERE rack.ms_product_business_order_code IS NOT NULL
                          AND rack.ms_product_business_order_code != ''
                          AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                          AND rack.ms_rack_code != 'Transit'
                          {$branchFilter}
                    ) racksku
                    INNER JOIN tgu_ms_rack_internal orackinternal 
                        ON racksku.ms_rack_code = orackinternal.rack_internal_code
                        AND orackinternal.rack_active != 0
                        {$branchJoinFilter}
                    INNER JOIN (
                        SELECT 
                            SKU_Business,
                            SKU_default,
                            SKU_description,
                            ROW_NUMBER() OVER (PARTITION BY SKU_Business ORDER BY SKU_description) AS ProductRN
                        FROM tgu_ms_product_Business WITH (NOLOCK)
                    ) oproduct 
                        ON racksku.ms_product_business_code = oproduct.SKU_default
                        AND racksku.ms_product_business_order_code = oproduct.SKU_Business
                        AND oproduct.ProductRN = 1
                    WHERE racksku.RN = 1
                      AND racksku.Stock_akhir != 0
                      {$searchFilter}
                ) rack_stock
                GROUP BY product_code, area_code
                ORDER BY area_code, product_code
                OFFSET {$offset} ROWS FETCH NEXT {$limit} ROWS ONLY
            "));
    }
    
    /**
     * Count total stock summaries for pagination
     * Query matches RCM SP logic - TANPA Transit (hanya rack fisik)
     */
    public function countStockSummaries(?string $areaCode = null, ?string $search = null): int
    {
        $branchFilter = '';
        $branchJoinFilter = '';
        $searchFilter = '';
        
        if ($areaCode) {
            $areaEscaped = str_replace("'", "''", $areaCode);
            $branchFilter = "AND rack.rec_areacode = '{$areaEscaped}'";
            $branchJoinFilter = "AND orackinternal.rack_branch = '{$areaEscaped}'";
        }
        
        if ($search) {
            $searchEscaped = str_replace("'", "''", $search);
            $searchFilter = "AND (racksku.ms_product_business_order_code LIKE '%{$searchEscaped}%' OR oproduct.SKU_description LIKE '%{$searchEscaped}%')";
        }
        
        // Count query - TANPA Transit (hanya rack fisik)
        $result = DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT COUNT(*) as total FROM (
                    SELECT DISTINCT product_code, area_code FROM (
                        -- Hanya rack fisik (exclude Transit)
                        SELECT 
                            racksku.ms_product_business_order_code as product_code,
                            racksku.rec_areacode as area_code
                        FROM (
                            SELECT
                                rack.ms_rack_code,
                                rack.ms_product_business_code,
                                rack.ms_product_business_order_code,
                                rack.rec_areacode,
                                rack.Stock_akhir,
                                ROW_NUMBER() OVER (
                                    PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_product_code, rack.ms_rack_code
                                    ORDER BY rack.rec_dateupdate DESC
                                ) AS RN
                            FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                            WHERE rack.ms_product_business_order_code IS NOT NULL
                              AND rack.ms_product_business_order_code != ''
                              AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                              AND rack.ms_rack_code != 'Transit'
                              {$branchFilter}
                        ) racksku
                        INNER JOIN tgu_ms_rack_internal orackinternal 
                            ON racksku.ms_rack_code = orackinternal.rack_internal_code
                            AND orackinternal.rack_active != 0
                            {$branchJoinFilter}
                        INNER JOIN (
                            SELECT 
                                SKU_Business,
                                SKU_default,
                                SKU_description,
                                ROW_NUMBER() OVER (PARTITION BY SKU_Business ORDER BY SKU_description) AS ProductRN
                            FROM tgu_ms_product_Business WITH (NOLOCK)
                        ) oproduct 
                            ON racksku.ms_product_business_code = oproduct.SKU_default
                            AND racksku.ms_product_business_order_code = oproduct.SKU_Business
                            AND oproduct.ProductRN = 1
                        WHERE racksku.RN = 1
                          AND racksku.Stock_akhir != 0
                          {$searchFilter}
                    ) rack_stock
                ) final_count
            ");
            
        return (int) ($result->total ?? 0);
    }
    
    /**
     * Get list of all area codes for filter dropdown
     */
    public function getAreaList(): Collection
    {
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT DISTINCT 
                    cab.cab_code as area_code,
                    cab.cab_desc as area_name
                FROM ms_cabang cab
                WHERE cab.cab_code LIKE 'TGU%'
                ORDER BY cab.cab_desc
            "));
    }
    
    /**
     * Get stock across all areas for a SKU
     * Uses Stock_akhir from latest record per rack
     * 
     * Logic:
     * - Filter by rec_comcode (warehouse name like TGU SUNTER 008)
     * - Group by rec_areacode (area code like TGU0008)
     * - Display rec_comcode as area name
     * 
     * @param string $sku SKU code
     * @param string|null $warehouse Filter by warehouse (rec_comcode) with LIKE
     */
    public function getStockAllAreas(string $sku, ?string $warehouse = null): Collection
    {
        $warehouseFilter = '';
        $bindings = [$sku];
        
        if ($warehouse) {
            $warehouseFilter = "AND rack.rec_comcode LIKE ?";
            $bindings[] = $warehouse . '%';
        }
        
        // GROUP BY rec_areacode (code), display rec_comcode (name)
        // Partition by sku + areacode + rack to avoid double counting
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    sub.rec_areacode as area_code,
                    MAX(sub.rec_comcode) as area_name,
                    SUM(sub.Stock_akhir) as stock,
                    COUNT(DISTINCT sub.ms_rack_code) as rack_count,
                    MAX(sub.rec_dateupdate) as last_updated
                FROM (
                    SELECT
                        rack.rec_areacode,
                        rack.rec_comcode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        rack.rec_dateupdate,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.rec_areacode, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.ms_product_business_order_code = ?
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      AND rack.rec_status = '1'
                      {$warehouseFilter}
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.rec_areacode
                ORDER BY stock DESC
            ", $bindings));
    }
    
    /**
     * Validate if stock is sufficient for an order
     * Returns validation result with details
     * Uses Stock_akhir method
     */
    public function validateStockForOrder(array $items, ?string $area = null): array
    {
        $skus = array_column($items, 'sku');
        $currentStock = $this->getMultipleStockRealtime($skus, $area);
        
        $validation = [
            'valid' => true,
            'items' => [],
            'insufficient' => [],
        ];
        
        foreach ($items as $item) {
            $sku = $item['sku'];
            $requestedQty = $item['qty'];
            $availableStock = $currentStock[$sku] ?? 0;
            
            $itemResult = [
                'sku' => $sku,
                'requested' => $requestedQty,
                'available' => $availableStock,
                'sufficient' => $availableStock >= $requestedQty,
            ];
            
            $validation['items'][] = $itemResult;
            
            if (!$itemResult['sufficient']) {
                $validation['valid'] = false;
                $validation['insufficient'][] = $itemResult;
            }
        }
        
        return $validation;
    }
    
    /**
     * Get recent stock movements for a SKU
     * Includes transaction type classification
     * Uses ms_product_business_order_code (SKU Business) for consistency
     * 
     * @param string $sku SKU code
     * @param string|null $areaCode Area code (rec_areacode) e.g. TGU0008. If null, returns all areas.
     * @param int $limit Number of records to return
     */
    public function getRecentMovements(string $sku, ?string $areaCode = null, int $limit = 50): Collection
    {
        $areaFilter = '';
        $bindings = [$sku];
        
        if ($areaCode) {
            $areaFilter = "AND rec_areacode = ?";
            $bindings[] = $areaCode;
        }
        
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT TOP {$limit}
                    rec_datecreated as date,
                    ms_rack_code as rack,
                    rec_comcode as warehouse,
                    rec_areacode as area_code,
                    Qty_in as qty_in,
                    Qty_out as qty_out,
                    Stock_akhir as stock_after,
                    exp_date_in,
                    main_type_transaksi as trans_type,
                    rec_trans_id as ref_code,
                    CASE 
                        WHEN main_type_transaksi IN ('From Supplier', 'INV_IN_SUPP', 'INV_IN_SUPP_INTO_RACK') 
                            THEN 'STOCK_IN'
                        WHEN main_type_transaksi IN ('PICKING_LIST', 'Inventory Out', 'To Toko') 
                            THEN 'STOCK_OUT'
                        WHEN main_type_transaksi LIKE '%RETURN%' OR main_type_transaksi LIKE '%Retur%'
                            THEN 'RETURN'
                        WHEN main_type_transaksi LIKE 'ADJ%' 
                            THEN 'ADJUSTMENT'
                        WHEN main_type_transaksi LIKE '%MUTASI%' AND main_type_transaksi LIKE '%GUDANG%'
                            THEN 'TRANSIT'
                        WHEN main_type_transaksi LIKE '%Transit%' OR main_type_transaksi LIKE '%TRANSIT%'
                            THEN 'TRANSIT'
                        WHEN main_type_transaksi LIKE '%MUTASI%' OR main_type_transaksi LIKE '%RACK%'
                            THEN 'RACK_TRANSFER'
                        ELSE 'OTHER'
                    END as movement_type
                FROM TGU_tr_inv_main_mutasi_rack WITH (NOLOCK)
                WHERE ms_product_business_order_code = ?
                  AND rec_status = '1'
                  {$areaFilter}
                ORDER BY rec_datecreated DESC
            ", $bindings));
    }
    
    /**
     * Get stock movement summary by type
     * Useful for dashboard and reports
     * If no date range, returns all-time summary
     */
    public function getMovementSummary(string $warehouse, string $startDate = null, string $endDate = null): Collection
    {
        // Build date filter only if provided
        $dateFilter = '';
        $bindings = [$warehouse];
        
        if ($startDate && $endDate) {
            $dateFilter = "AND rec_datecreated BETWEEN ? AND ?";
            $bindings[] = $startDate;
            $bindings[] = $endDate;
        }
        
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    CASE 
                        WHEN main_type_transaksi IN ('From Supplier', 'INV_IN_SUPP', 'INV_IN_SUPP_INTO_RACK') 
                            THEN 'STOCK_IN'
                        WHEN main_type_transaksi IN ('PICKING_LIST', 'Inventory Out', 'To Toko') 
                            THEN 'STOCK_OUT'
                        WHEN main_type_transaksi LIKE '%RETURN%' OR main_type_transaksi LIKE '%Retur%'
                            THEN 'RETURN'
                        WHEN main_type_transaksi LIKE 'ADJ%' 
                            THEN 'ADJUSTMENT'
                        ELSE 'OTHER'
                    END as movement_type,
                    COUNT(*) as transaction_count,
                    SUM(ISNULL(Qty_in, 0)) as total_in,
                    SUM(ISNULL(Qty_out, 0)) as total_out
                FROM TGU_tr_inv_main_mutasi_rack
                WHERE rec_comcode = ?
                  AND rec_status = '1'
                  {$dateFilter}
                GROUP BY 
                    CASE 
                        WHEN main_type_transaksi IN ('From Supplier', 'INV_IN_SUPP', 'INV_IN_SUPP_INTO_RACK') 
                            THEN 'STOCK_IN'
                        WHEN main_type_transaksi IN ('PICKING_LIST', 'Inventory Out', 'To Toko') 
                            THEN 'STOCK_OUT'
                        WHEN main_type_transaksi LIKE '%RETURN%' OR main_type_transaksi LIKE '%Retur%'
                            THEN 'RETURN'
                        WHEN main_type_transaksi LIKE 'ADJ%' 
                            THEN 'ADJUSTMENT'
                        ELSE 'OTHER'
                    END
                ORDER BY transaction_count DESC
            ", $bindings));
    }
    
    /**
     * Get available areas for a warehouse
     */
    public function getAreas(?string $warehouse = null): array
    {
        $warehouseFilter = '';
        $bindings = [];
        
        if ($warehouse) {
            $warehouseFilter = "AND rec_comcode LIKE ?";
            $bindings[] = $warehouse . '%';
        }
        
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT DISTINCT rec_areacode as area_code
                FROM TGU_tr_inv_main_mutasi_rack WITH (NOLOCK)
                WHERE rec_status = '1'
                  AND rec_areacode IS NOT NULL
                  AND LTRIM(RTRIM(rec_areacode)) != ''
                  {$warehouseFilter}
                ORDER BY rec_areacode
            ", $bindings);
    }
    
    /**
     * Get top stock items with product names from RCM
     * OPTIMIZED: Uses indexed columns (rec_areacode) for better performance
     * Uses Stock_akhir from latest record per rack, excluding Transit
     * 
     * @param string|null $warehouse Warehouse code (e.g., 'TGU' matches 'TGU%')
     * @param string|null $area Area code filter (e.g., 'TGU0002') - RECOMMENDED for performance
     * @param int $limit Number of top items to return
     */
    public function getTopStockWithProductNames(?string $warehouse = null, ?string $area = null, int $limit = 20): array
    {
        // IMPORTANT: Area filter significantly improves performance
        // Without area filter, query scans 5M+ records
        
        $filters = [];
        
        if ($warehouse) {
            $filters[] = "rack.rec_comcode LIKE '" . str_replace("'", "''", $warehouse) . "%'";
        }
        
        if ($area) {
            // Area is part of clustered index - much faster
            $filters[] = "rack.rec_areacode = '" . str_replace("'", "''", $area) . "'";
        }
        
        $whereClause = count($filters) > 0 ? 'AND ' . implode(' AND ', $filters) : '';
        
        // Use Stock_akhir from latest record per rack, exclude Transit
        // Query optimized for indexed columns
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT TOP {$limit}
                    sub.sku,
                    MAX(sub.product_name) as product_name,
                    MAX(sub.principal) as principal,
                    SUM(sub.Stock_akhir) as stock,
                    MAX(sub.last_updated) as last_updated
                FROM (
                    SELECT
                        rack.ms_product_business_order_code as sku,
                        p.SKU_description as product_name,
                        p.SKU_brandcode as principal,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        rack.rec_dateupdate as last_updated,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    LEFT JOIN tgu_ms_product_Business p WITH (NOLOCK) 
                        ON rack.ms_product_business_order_code = p.SKU_Business
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code IS NOT NULL
                      AND rack.ms_product_business_order_code != 'NONE'
                      AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      {$whereClause}
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.sku
                ORDER BY stock DESC
            ");
    }
    
    /**
     * Get stock breakdown by area for a specific SKU
     * Uses Stock_akhir from latest record per rack
     */
    public function getStockByAreaForSku(string $sku, ?string $warehouse = null): array
    {
        $warehouseFilter = '';
        
        if ($warehouse) {
            $warehouseFilter = "AND rack.rec_comcode LIKE '" . str_replace("'", "''", $warehouse) . "%'";
        }
        
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    sub.rec_areacode as area_code,
                    SUM(sub.Stock_akhir) as stock,
                    COUNT(DISTINCT sub.ms_rack_code) as rack_count,
                    MAX(sub.rec_dateupdate) as last_updated
                FROM (
                    SELECT
                        rack.rec_areacode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        rack.rec_dateupdate,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code = ?
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      {$warehouseFilter}
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.rec_areacode
                ORDER BY stock DESC
            ", [$sku]);
    }
    
    /**
     * Get stock per SKU per area (may be slow for large datasets)
     * Uses Stock_akhir from latest record per rack
     */
    public function getStockByArea(?string $warehouse = null, ?string $area = null, int $limit = 50): array
    {
        $filters = [];
        
        if ($warehouse) {
            $filters[] = "rack.rec_comcode LIKE '" . str_replace("'", "''", $warehouse) . "%'";
        }
        
        if ($area) {
            $filters[] = "rack.rec_areacode = '" . str_replace("'", "''", $area) . "'";
        }
        
        $whereClause = count($filters) > 0 ? 'AND ' . implode(' AND ', $filters) : '';
        
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT TOP {$limit}
                    sub.ms_product_business_order_code as sku,
                    sub.rec_areacode as area_code,
                    SUM(sub.Stock_akhir) as stock,
                    COUNT(DISTINCT sub.ms_rack_code) as rack_count,
                    MAX(sub.rec_dateupdate) as last_updated
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.rec_areacode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        rack.rec_dateupdate,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code IS NOT NULL
                      AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      {$whereClause}
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.ms_product_business_order_code, sub.rec_areacode
                ORDER BY stock DESC
            ");
    }
    
    /**
     * Search stock by SKU or product name
     * OPTIMIZED: Two-step approach - search products first, then get stock
     * Uses Stock_akhir from latest record per rack, excluding Transit
     * 
     * @param string $search Search term (SKU or product name)
     * @param string|null $warehouse Warehouse code filter
     * @param string|null $area Area code filter - RECOMMENDED for performance
     * @param int $limit Max results
     */
    public function searchStock(string $search, ?string $warehouse = null, ?string $area = null, int $limit = 50): array
    {
        $searchPattern = '%' . str_replace("'", "''", $search) . '%';
        
        // Step 1: Search products in master table (fast, small table)
        // Use subquery with ROW_NUMBER to get unique SKUs (product master may have duplicates)
        $products = DB::connection('sqlsrv_tgu')
            ->select("
                SELECT TOP {$limit} *
                FROM (
                    SELECT 
                        p.SKU_Business as sku,
                        p.SKU_description as product_name,
                        p.SKU_brandcode as principal,
                        ROW_NUMBER() OVER (PARTITION BY p.SKU_Business ORDER BY p.SKU_Business) AS rn
                    FROM tgu_ms_product_Business p WITH (NOLOCK)
                    WHERE p.SKU_Business LIKE '{$searchPattern}'
                       OR p.SKU_description LIKE '{$searchPattern}'
                ) sub
                WHERE sub.rn = 1
                ORDER BY sub.sku
            ");
        
        if (empty($products)) {
            return [];
        }
        
        // Step 2: Get stock for found SKUs (using indexed columns)
        $skuList = collect($products)
            ->pluck('sku')
            ->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")
            ->implode(',');
        
        $filters = ["rack.ms_product_business_order_code IN ({$skuList})"];
        
        if ($warehouse) {
            $filters[] = "rack.rec_comcode LIKE '" . str_replace("'", "''", $warehouse) . "%'";
        }
        
        if ($area) {
            // Area is part of clustered index - much faster
            $filters[] = "rack.rec_areacode = '" . str_replace("'", "''", $area) . "'";
        }
        
        $whereClause = implode(' AND ', $filters);
        
        $stockData = DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    sub.ms_product_business_order_code as sku,
                    SUM(sub.Stock_akhir) as stock,
                    MAX(sub.rec_dateupdate) as last_updated
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        rack.rec_dateupdate,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      AND {$whereClause}
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.ms_product_business_order_code
            ");
        
        // Combine product info with stock
        $stockMap = collect($stockData)->keyBy('sku');
        
        $results = [];
        foreach ($products as $product) {
            $stock = $stockMap->get($product->sku);
            $results[] = (object) [
                'sku' => $product->sku,
                'product_name' => $product->product_name,
                'principal' => $product->principal,
                'stock' => (int) ($stock->stock ?? 0),
                'last_updated' => $stock->last_updated ?? null,
            ];
        }
        
        // Sort by stock descending
        usort($results, fn($a, $b) => $b->stock <=> $a->stock);
        
        return $results;
    }
    
    /**
     * Get available warehouses with stock count
     */
    public function getWarehouses(): array
    {
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    rec_comcode as warehouse_code,
                    COUNT(DISTINCT ms_product_business_order_code) as product_count
                FROM TGU_tr_inv_main_mutasi_rack
                WHERE rec_status = '1'
                  AND rec_comcode IS NOT NULL
                  AND rec_comcode != ''
                GROUP BY rec_comcode
                ORDER BY rec_comcode
            ");
    }
    
    /**
     * Get dashboard statistics directly from RCM
     * Returns total stock, SKU count, warehouses, low stock, expiring stock
     */
    public function getDashboardStats(?string $warehouse = null): array
    {
        $warehouseFilter = '';
        if ($warehouse) {
            $warehouseFilter = "AND rack.rec_comcode LIKE '" . str_replace("'", "''", $warehouse) . "%'";
        }
        
        // Get overall stats using Stock_akhir method
        $stats = DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT 
                    COUNT(DISTINCT sub.ms_product_business_order_code) as total_sku,
                    COUNT(DISTINCT sub.rec_comcode) as total_warehouses,
                    SUM(sub.Stock_akhir) as total_stock,
                    SUM(CASE WHEN sub.Stock_akhir < 100 THEN 1 ELSE 0 END) as low_stock_count,
                    SUM(sub.qty_expiring_soon) as expiring_soon_qty
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.rec_comcode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        CASE WHEN rack.exp_date_in BETWEEN GETDATE() AND DATEADD(month, 3, GETDATE()) AND rack.Stock_akhir > 0
                            THEN rack.Stock_akhir ELSE 0 END as qty_expiring_soon,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.rec_comcode, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code IS NOT NULL
                      AND rack.ms_product_business_order_code != ''
                      AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      {$warehouseFilter}
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
            ");
        
        return [
            'total_sku' => (int) ($stats->total_sku ?? 0),
            'total_warehouses' => (int) ($stats->total_warehouses ?? 0),
            'total_stock' => (int) ($stats->total_stock ?? 0),
            'low_stock_count' => (int) ($stats->low_stock_count ?? 0),
            'expiring_soon_qty' => (int) ($stats->expiring_soon_qty ?? 0),
        ];
    }
    
    /**
     * Get stock per warehouse from RCM
     */
    public function getStockPerWarehouse(): array
    {
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    sub.rec_comcode as warehouse_code,
                    COUNT(DISTINCT sub.ms_product_business_order_code) as product_count,
                    SUM(sub.Stock_akhir) as total_stock
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.rec_comcode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.rec_comcode, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code IS NOT NULL
                      AND rack.ms_product_business_order_code != ''
                      AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.rec_comcode
                ORDER BY total_stock DESC
            ");
    }
    
    /**
     * Get low stock items from RCM (stock < threshold)
     */
    public function getLowStockItems(?string $warehouse = null, int $threshold = 100, int $limit = 10): array
    {
        $warehouseFilter = '';
        if ($warehouse) {
            $warehouseFilter = "AND rack.rec_comcode LIKE '" . str_replace("'", "''", $warehouse) . "%'";
        }
        
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT TOP {$limit}
                    sub.ms_product_business_order_code as sku,
                    p.SKU_description as product_name,
                    sub.rec_comcode as warehouse_code,
                    SUM(sub.Stock_akhir) as stock
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.rec_comcode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.rec_comcode, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code IS NOT NULL
                      AND rack.ms_product_business_order_code != ''
                      AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      {$warehouseFilter}
                ) sub
                LEFT JOIN tgu_ms_product_Business p ON sub.ms_product_business_order_code = p.SKU_Business
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.ms_product_business_order_code, sub.rec_comcode, p.SKU_description
                HAVING SUM(sub.Stock_akhir) < {$threshold}
                ORDER BY SUM(sub.Stock_akhir) ASC
            ");
    }
    
    /**
     * Get expiring soon items from RCM (within 3 months)
     */
    public function getExpiringItems(?string $warehouse = null, int $limit = 10): array
    {
        $warehouseFilter = '';
        if ($warehouse) {
            $warehouseFilter = "AND rack.rec_comcode LIKE '" . str_replace("'", "''", $warehouse) . "%'";
        }
        
        return DB::connection('sqlsrv_tgu')
            ->select("
                SELECT TOP {$limit}
                    sub.ms_product_business_order_code as sku,
                    p.SKU_description as product_name,
                    sub.rec_comcode as warehouse_code,
                    SUM(sub.qty_expiring) as qty_expiring,
                    MIN(sub.exp_date_in) as earliest_expiry
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.rec_comcode,
                        rack.ms_rack_code,
                        rack.exp_date_in,
                        rack.Stock_akhir as qty_expiring,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.rec_comcode, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code IS NOT NULL
                      AND rack.ms_product_business_order_code != ''
                      AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                      AND rack.exp_date_in BETWEEN GETDATE() AND DATEADD(month, 3, GETDATE())
                      AND rack.Stock_akhir > 0
                      {$warehouseFilter}
                ) sub
                LEFT JOIN tgu_ms_product_Business p ON sub.ms_product_business_order_code = p.SKU_Business
                WHERE sub.RN = 1
                GROUP BY sub.ms_product_business_order_code, sub.rec_comcode, p.SKU_description
                ORDER BY MIN(sub.exp_date_in) ASC
            ");
    }
    
    /**
     * Get stock detail per rack grouped by unit bisnis
     * Shows stock_akhir for each rack location categorized by business unit
     * 
     * @param string $sku SKU code (ms_product_business_order_code)
     * @param string $areaCode Area code (rec_areacode)
     * @return Collection
     */
    public function getStockByRackAndBisnis(string $sku, string $areaCode): Collection
    {
        $skuEscaped = str_replace("'", "''", $sku);
        $areaEscaped = str_replace("'", "''", $areaCode);
        
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    rack_code,
                    bisnis_code,
                    stock,
                    exp_date_in,
                    last_updated,
                    (
                        SELECT TOP 1 p.SKU_description 
                        FROM tgu_ms_product_Business p 
                        WHERE p.SKU_Business = '{$skuEscaped}'
                    ) as product_name
                FROM (
                    SELECT
                        rack.ms_rack_code as rack_code,
                        rack.unit_bisnis as bisnis_code,
                        rack.Stock_akhir as stock,
                        rack.exp_date_in as exp_date_in,
                        rack.rec_dateupdate as last_updated,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_product_code, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    INNER JOIN tgu_ms_rack_internal ri 
                        ON rack.ms_rack_code = ri.rack_internal_code
                        AND ri.rack_active != 0
                        AND ri.rack_branch = '{$areaEscaped}'
                    WHERE rack.ms_product_business_order_code = '{$skuEscaped}'
                      AND rack.rec_areacode = '{$areaEscaped}'
                      AND rack.ms_rack_code != 'Transit'
                ) sub
                WHERE sub.RN = 1
                  AND sub.stock != 0
                ORDER BY bisnis_code, rack_code
            "));
    }
    
    /**
     * Get summary of stock grouped by unit bisnis (business code)
     * 
     * @param string $sku SKU code
     * @param string $areaCode Area code
     * @return Collection
     */
    public function getStockSummaryByBisnis(string $sku, string $areaCode): Collection
    {
        $skuEscaped = str_replace("'", "''", $sku);
        $areaEscaped = str_replace("'", "''", $areaCode);
        
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    bisnis_code,
                    (
                        SELECT TOP 1 p.SKU_description 
                        FROM tgu_ms_product_Business p 
                        WHERE p.SKU_Business = '{$skuEscaped}'
                    ) as product_name,
                    SUM(stock) as total_stock,
                    COUNT(*) as rack_count,
                    MAX(last_updated) as last_updated
                FROM (
                    SELECT
                        rack.ms_rack_code as rack_code,
                        rack.unit_bisnis as bisnis_code,
                        rack.Stock_akhir as stock,
                        rack.rec_dateupdate as last_updated,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_product_code, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    INNER JOIN tgu_ms_rack_internal ri 
                        ON rack.ms_rack_code = ri.rack_internal_code
                        AND ri.rack_active != 0
                        AND ri.rack_branch = '{$areaEscaped}'
                    WHERE rack.ms_product_business_order_code = '{$skuEscaped}'
                      AND rack.rec_areacode = '{$areaEscaped}'
                      AND rack.ms_rack_code != 'Transit'
                ) sub
                WHERE sub.RN = 1
                  AND sub.stock != 0
                GROUP BY bisnis_code
                ORDER BY bisnis_code
            "));
    }
    
    /**
     * Get SKU movement tracking summary per day/period
     * Shows total in, out, and net change per date
     * 
     * @param string $sku SKU code
     * @param string|null $areaCode Area code filter
     * @param string|null $startDate Start date (Y-m-d)
     * @param string|null $endDate End date (Y-m-d)
     * @return Collection
     */
    public function getSkuMovementTracking(string $sku, ?string $areaCode = null, ?string $startDate = null, ?string $endDate = null): Collection
    {
        $skuEscaped = str_replace("'", "''", $sku);
        
        $filters = ["rack.rec_status = '1'", "rack.ms_product_business_order_code = '{$skuEscaped}'"];
        
        if ($areaCode) {
            $areaEscaped = str_replace("'", "''", $areaCode);
            $filters[] = "rack.rec_areacode = '{$areaEscaped}'";
        }
        
        if ($startDate) {
            $filters[] = "CAST(rack.rec_datecreated AS DATE) >= '{$startDate}'";
        }
        
        if ($endDate) {
            $filters[] = "CAST(rack.rec_datecreated AS DATE) <= '{$endDate}'";
        }
        
        $whereClause = implode(' AND ', $filters);
        
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    CAST(rack.rec_datecreated AS DATE) as movement_date,
                    SUM(ISNULL(rack.Qty_in, 0)) as total_in,
                    SUM(ISNULL(rack.Qty_out, 0)) as total_out,
                    SUM(ISNULL(rack.Qty_in, 0)) - SUM(ISNULL(rack.Qty_out, 0)) as net_change,
                    COUNT(*) as transaction_count
                FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                WHERE {$whereClause}
                GROUP BY CAST(rack.rec_datecreated AS DATE)
                ORDER BY movement_date DESC
            "));
    }
    
    /**
     * Get SKU movement detail transactions
     * 
     * @param string $sku SKU code
     * @param string|null $areaCode Area code filter
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int $limit
     * @return Collection
     */
    public function getSkuMovementDetail(string $sku, ?string $areaCode = null, ?string $startDate = null, ?string $endDate = null, int $limit = 500): Collection
    {
        $skuEscaped = str_replace("'", "''", $sku);
        
        $filters = ["rack.rec_status = '1'", "rack.ms_product_business_order_code = '{$skuEscaped}'"];
        
        if ($areaCode) {
            $areaEscaped = str_replace("'", "''", $areaCode);
            $filters[] = "rack.rec_areacode = '{$areaEscaped}'";
        }
        
        if ($startDate) {
            $filters[] = "CAST(rack.rec_datecreated AS DATE) >= '{$startDate}'";
        }
        
        if ($endDate) {
            $filters[] = "CAST(rack.rec_datecreated AS DATE) <= '{$endDate}'";
        }
        
        $whereClause = implode(' AND ', $filters);
        
        return collect(DB::connection('sqlsrv_tgu')
            ->select("
                SELECT TOP {$limit}
                    rack.rec_datecreated as transaction_date,
                    rack.rec_areacode as area_code,
                    rack.ms_rack_code as rack_code,
                    rack.unit_bisnis as bisnis_code,
                    ISNULL(rack.Qty_in, 0) as qty_in,
                    ISNULL(rack.Qty_out, 0) as qty_out,
                    rack.Stock_akhir as stock_after,
                    rack.main_type_transaksi as trans_type,
                    rack.rec_trans_id as ref_code,
                    CASE 
                        WHEN rack.main_type_transaksi IN ('From Supplier', 'INV_IN_SUPP', 'INV_IN_SUPP_INTO_RACK') 
                            THEN 'STOCK_IN'
                        WHEN rack.main_type_transaksi IN ('PICKING_LIST', 'Inventory Out', 'To Toko') 
                            THEN 'STOCK_OUT'
                        WHEN rack.main_type_transaksi LIKE '%RETURN%' OR rack.main_type_transaksi LIKE '%Retur%'
                            THEN 'RETURN'
                        WHEN rack.main_type_transaksi LIKE 'ADJ%' 
                            THEN 'ADJUSTMENT'
                        WHEN rack.main_type_transaksi LIKE '%MUTASI%' AND rack.main_type_transaksi LIKE '%GUDANG%'
                            THEN 'TRANSIT'
                        WHEN rack.main_type_transaksi LIKE '%Transit%' OR rack.main_type_transaksi LIKE '%TRANSIT%'
                            THEN 'TRANSIT'
                        ELSE 'OTHER'
                    END as movement_type
                FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                WHERE {$whereClause}
                ORDER BY rack.rec_datecreated DESC
            "));
    }
    
    /**
     * Get SKU movement summary totals
     * 
     * @param string $sku SKU code
     * @param string|null $areaCode Area code filter
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @return object|null
     */
    public function getSkuMovementSummary(string $sku, ?string $areaCode = null, ?string $startDate = null, ?string $endDate = null): ?object
    {
        $skuEscaped = str_replace("'", "''", $sku);
        
        $filters = ["rack.rec_status = '1'", "rack.ms_product_business_order_code = '{$skuEscaped}'"];
        
        if ($areaCode) {
            $areaEscaped = str_replace("'", "''", $areaCode);
            $filters[] = "rack.rec_areacode = '{$areaEscaped}'";
        }
        
        if ($startDate) {
            $filters[] = "CAST(rack.rec_datecreated AS DATE) >= '{$startDate}'";
        }
        
        if ($endDate) {
            $filters[] = "CAST(rack.rec_datecreated AS DATE) <= '{$endDate}'";
        }
        
        $whereClause = implode(' AND ', $filters);
        
        return DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT 
                    SUM(ISNULL(rack.Qty_in, 0)) as total_in,
                    SUM(ISNULL(rack.Qty_out, 0)) as total_out,
                    SUM(ISNULL(rack.Qty_in, 0)) - SUM(ISNULL(rack.Qty_out, 0)) as net_change,
                    COUNT(*) as transaction_count,
                    COUNT(DISTINCT CAST(rack.rec_datecreated AS DATE)) as active_days,
                    MIN(rack.rec_datecreated) as first_transaction,
                    MAX(rack.rec_datecreated) as last_transaction
                FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                WHERE {$whereClause}
            ");
    }
    
    /**
     * Get product name from RCM database
     * 
     * @param string $sku SKU code
     * @return string|null
     */
    public function getProductName(string $sku): ?string
    {
        $skuEscaped = str_replace("'", "''", $sku);
        
        $result = DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT TOP 1 SKU_description as product_name 
                FROM tgu_ms_product_Business 
                WHERE SKU_Business = '{$skuEscaped}'
            ");
            
        return $result?->product_name;
    }
}
