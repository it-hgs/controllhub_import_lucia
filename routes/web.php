<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// PJP Assignment Print Page - Using /print/ prefix to avoid Filament route conflict
Route::get('/print/pjp-assignments', function (\Illuminate\Http\Request $request) {
    $query = \App\Models\PjpAssignment::query();
    
    $filters = [];
    $title = 'Semua';
    $displayDate = now()->format('d F Y');
    
    // Apply filters from query string
    if ($request->filled('pjp_code')) {
        $pjpCode = $request->input('pjp_code');
        $query->where('pjp_code', $pjpCode);
        $pjpModel = \App\Models\PjpCode::where('code', $pjpCode)->first();
        $filters['Kode PJP'] = $pjpCode;
        $title = $pjpModel ? $pjpModel->description : $pjpCode;
    }
    
    if ($request->filled('sr_code')) {
        $srCode = $request->input('sr_code');
        $query->where('sr_code', $srCode);
        $filters['Sales'] = $srCode;
    }
    
    if ($request->filled('date')) {
        $date = $request->input('date');
        $carbonDate = \Carbon\Carbon::parse($date);
        $activeCodes = \App\Models\PjpCode::getActiveForDate($carbonDate)->pluck('code');
        $query->whereIn('pjp_code', $activeCodes);
        $displayDate = $carbonDate->format('d F Y');
        $filters['Tanggal'] = $displayDate;
        $title = "Jadwal " . $carbonDate->translatedFormat('l, d F Y');
    }
    
    if ($request->filled('today') && $request->input('today') == '1') {
        $activeCodes = \App\Models\PjpCode::getActiveForToday()->pluck('code');
        $query->whereIn('pjp_code', $activeCodes);
        $title = "Hari Ini - " . now()->translatedFormat('l, d F Y');
        $filters['Filter'] = 'Aktif Hari Ini';
    }
    
    if ($request->filled('has_change')) {
        $hasChange = $request->input('has_change') === '1' || $request->input('has_change') === 'true';
        $query->where('has_change', $hasChange);
        $filters['Status'] = $hasChange ? 'Ada Perubahan' : 'Tidak Ada Perubahan';
    }
    
    if ($request->filled('is_synced')) {
        $isSynced = $request->input('is_synced') === '1' || $request->input('is_synced') === 'true';
        $query->where('is_synced', $isSynced);
        $filters['Sync'] = $isSynced ? 'Sudah Sync' : 'Belum Sync';
    }
    
    $assignments = $query->orderBy('sr_code')->orderBy('retailer_code')->get();
    $salesCount = $assignments->whereNotNull('sr_code')->pluck('sr_code')->unique()->count();
    $changesCount = $assignments->where('has_change', true)->count();
    
    return view('filament.resources.pjp-assignments.print', [
        'assignments' => $assignments,
        'title' => $title,
        'displayDate' => $displayDate,
        'filters' => $filters,
        'salesCount' => $salesCount,
        'changesCount' => $changesCount,
    ]);
})->middleware(['web', 'auth'])->name('pjp-assignments.print');

Route::get('/', function () {
    return redirect('/admin');
});


Route::get('/test-sqlserver', function () {
    try {
        // test query
        $result = DB::connection('sqlsrv_tgu')->select("SELECT TOP 1 name FROM sys.databases");

        return response()->json([
            'success' => true,
            'message' => 'Koneksi SQL Server berhasil!',
            'databases' => $result,
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal koneksi ke SQL Server',
            'error' => $e->getMessage(),
        ], 500);
    }
});



Route::get('/test-mysql', function () {
    try {
        // test query
        $result = DB::connection('mysql_hr');

        return response()->json([
            'success' => true,
            'message' => 'Koneksi MySQL berhasil!',
            'databases' => $result,
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal koneksi ke MySQL',
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Debug route untuk cek stock per SKU
Route::get('/debug-stock', function () {
    $sku = request('sku', '150373');
    $rackPrefix = request('rack', 'JGL');
    $areaCode = request('area', 'TGU0011'); // rec_areacode
    
    try {
        // Query detail per rack dengan filter rec_areacode sesuai SP
        $detail = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                rack.ms_product_business_code,
                rack.ms_product_business_order_code,
                rack.ms_rack_code,
                rack.Stock_akhir,
                rack.rec_dateupdate,
                rack.rec_areacode,
                ri.rack_active,
                ri.rack_branch,
                ROW_NUMBER() OVER (
                    PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_rack_code
                    ORDER BY rack.rec_dateupdate DESC
                ) AS RN
            FROM TGU_tr_inv_main_mutasi_rack rack
            INNER JOIN tgu_ms_rack_internal ri 
                ON rack.ms_rack_code = ri.rack_internal_code
            WHERE rack.ms_rack_code != 'Transit'
              AND rack.ms_rack_code LIKE '{$rackPrefix}%'
              AND rack.ms_product_business_order_code = '{$sku}'
              AND rack.rec_areacode = '{$areaCode}'
              AND ri.rack_active != 0
              AND ri.rack_branch = '{$areaCode}'
            ORDER BY rack.rec_dateupdate DESC
        ");
        
        // Filter hanya RN = 1 (data terbaru per rack)
        $latest = collect($detail)->filter(fn($row) => $row->RN == 1);
        
        // Filter stok > 0
        $withStock = $latest->filter(fn($row) => $row->Stock_akhir > 0);
        
        // Total
        $totalStock = $withStock->sum('Stock_akhir');
        
        return response()->json([
            'sku' => $sku,
            'rack_prefix' => $rackPrefix,
            'area_code' => $areaCode,
            'total_stock' => $totalStock,
            'rack_count_with_stock' => $withStock->count(),
            'rack_count_all' => $latest->count(),
            'detail_with_stock' => $withStock->values(),
            'detail_all' => $latest->values(),
        ]);
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Debug route untuk cek stock tanpa filter area (raw data)
Route::get('/debug-stock-raw', function () {
    $sku = request('sku', '150373');
    $rack = request('rack', 'JGL0001-01-07-02-02'); // Specific rack to check
    
    try {
        // Query SEMUA record untuk rack tertentu (tanpa filter apapun)
        $allRecords = DB::connection('sqlsrv_tgu')->select("
            SELECT TOP 20
                ms_product_business_code,
                ms_product_business_order_code,
                ms_rack_code,
                Stock_akhir,
                rec_dateupdate,
                rec_areacode,
                unit_bisnis
            FROM TGU_tr_inv_main_mutasi_rack
            WHERE ms_product_business_order_code = '{$sku}'
              AND ms_rack_code = '{$rack}'
            ORDER BY rec_dateupdate DESC
        ");
        
        return response()->json([
            'sku' => $sku,
            'rack' => $rack,
            'total_records' => count($allRecords),
            'records' => $allRecords,
            'note' => 'This shows ALL records without any filter to compare rec_areacode values'
        ]);
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Debug - list unique rack codes with LATEST Stock per rack
Route::get('/debug-rack-list', function () {
    $sku = request('sku', '150373');
    $rackPrefix = request('rack', 'STR');
    $areaCode = request('area', 'TGU0008');
    
    try {
        // Get LATEST record per rack
        $result = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                sub.ms_rack_code,
                sub.Stock_akhir,
                sub.rec_dateupdate
            FROM (
                SELECT
                    ms_rack_code,
                    Stock_akhir,
                    rec_dateupdate,
                    ROW_NUMBER() OVER (
                        PARTITION BY ms_product_business_code, ms_product_business_order_code, ms_rack_code
                        ORDER BY rec_dateupdate DESC
                    ) AS RN
                FROM TGU_tr_inv_main_mutasi_rack
                WHERE ms_rack_code != 'Transit'
                  AND ms_rack_code LIKE '{$rackPrefix}%'
                  AND ms_product_business_order_code = '{$sku}'
                  AND rec_areacode = '{$areaCode}'
            ) sub
            WHERE sub.RN = 1
            ORDER BY sub.ms_rack_code
        ");
        
        $collection = collect($result);
        $withStock = $collection->filter(fn($r) => $r->Stock_akhir > 0);
        $totalStock = $withStock->sum('Stock_akhir');
        
        return response()->json([
            'sku' => $sku,
            'rack_prefix' => $rackPrefix,
            'area_code' => $areaCode,
            'total_racks' => $collection->count(),
            'racks_with_stock' => $withStock->count(),
            'total_stock' => $totalStock,
            'detail_all_racks' => $collection->values(),
        ]);
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Debug - bandingkan SUM ALL vs SUM LATEST
Route::get('/debug-stock-compare', function () {
    $sku = request('sku', '150373');
    $rackPrefix = request('rack', 'JGL');
    $areaCode = request('area', 'TGU0011');
    $rackList = request('racks'); // Optional: comma-separated rack codes
    
    try {
        // Build rack filter
        $rackFilter = "ms_rack_code LIKE '{$rackPrefix}%'";
        if ($rackList) {
            $racks = collect(explode(',', $rackList))
                ->map(fn($r) => "'" . trim($r) . "'")
                ->implode(',');
            $rackFilter = "ms_rack_code IN ({$racks})";
        }
        
        // CARA SALAH: SUM semua tanpa ROW_NUMBER
        $sumAll = DB::connection('sqlsrv_tgu')->select("
            SELECT SUM(Stock_akhir) as total_wrong
            FROM TGU_tr_inv_main_mutasi_rack
            WHERE ms_rack_code != 'Transit'
              AND {$rackFilter}
              AND ms_product_business_order_code = '{$sku}'
              AND rec_areacode = '{$areaCode}'
        ");
        
        // CARA BENAR: SUM hanya record terbaru per rack
        $sumLatest = DB::connection('sqlsrv_tgu')->select("
            SELECT SUM(Stock_akhir) as total_correct
            FROM (
                SELECT
                    ms_rack_code,
                    Stock_akhir,
                    ROW_NUMBER() OVER (
                        PARTITION BY ms_product_business_code, ms_product_business_order_code, ms_rack_code
                        ORDER BY rec_dateupdate DESC
                    ) AS RN
                FROM TGU_tr_inv_main_mutasi_rack
                WHERE ms_rack_code != 'Transit'
                  AND {$rackFilter}
                  AND ms_product_business_order_code = '{$sku}'
                  AND rec_areacode = '{$areaCode}'
            ) sub
            WHERE RN = 1 AND Stock_akhir > 0
        ");
        
        return response()->json([
            'sku' => $sku,
            'rack_filter' => $rackFilter,
            'area_code' => $areaCode,
            'sum_all_records' => $sumAll[0]->total_wrong ?? 0,
            'sum_latest_only' => $sumLatest[0]->total_correct ?? 0,
            'note' => 'sum_all_records = SALAH. sum_latest_only = BENAR (record terakhir per rack)'
        ]);
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Debug route - ambil RECORD TERAKHIR per setiap rack untuk 1 SKU (sama persis dengan query utama)
Route::get('/debug-stock-latest', function () {
    $sku = request('sku', '150373');
    $rackPrefix = request('rack', 'JGL');
    $areaCode = request('area', 'TGU0011');
    
    try {
        // Query SAMA PERSIS dengan SoHeadsTable.php
        $result = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                sub.ms_product_business_order_code,
                sub.ms_rack_code,
                sub.Stock_akhir,
                sub.rec_dateupdate
            FROM (
                SELECT
                    rack.ms_product_business_code,
                    rack.ms_product_business_order_code,
                    rack.ms_rack_code,
                    rack.Stock_akhir,
                    rack.rec_dateupdate,
                    ROW_NUMBER() OVER (
                        PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_rack_code
                        ORDER BY rack.rec_dateupdate DESC
                    ) AS RN
                FROM TGU_tr_inv_main_mutasi_rack rack
                INNER JOIN tgu_ms_rack_internal ri 
                    ON rack.ms_rack_code = ri.rack_internal_code
                WHERE rack.ms_rack_code != 'Transit'
                  AND rack.ms_rack_code LIKE '{$rackPrefix}%'
                  AND rack.ms_product_business_order_code = '{$sku}'
                  AND rack.rec_areacode = '{$areaCode}'
                  AND ri.rack_active != 0
                  AND ri.rack_branch = '{$areaCode}'
            ) sub
            WHERE sub.RN = 1
            ORDER BY sub.rec_dateupdate DESC
        ");
        
        $collection = collect($result);
        $withStock = $collection->filter(fn($r) => $r->Stock_akhir > 0);
        $totalStock = $withStock->sum('Stock_akhir');
        
        return response()->json([
            'sku' => $sku,
            'rack_prefix' => $rackPrefix,
            'area_code' => $areaCode,
            'total_racks' => $collection->count(),
            'racks_with_stock' => $withStock->count(),
            'total_stock' => $totalStock,
            'racks_with_stock_detail' => $withStock->values(),
            'all_racks' => $result,
        ]);
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Debug route - FULL detail dengan unit bisnis per rack
// Route::get('/debug-stock-full', function () {
//     $sku = request('sku', '612043');
//     $areaCode = request('area', 'TGU0008');
    
//     try {
//         // Get rack mapping for this area
//         $areaRackMapping = config('warehouse.area_rack_prefix', []);
//         $rackPrefixes = $areaRackMapping[$areaCode] ?? [];
        
//         // Build rack condition
//         $rackConditions = '';
//         if (!empty($rackPrefixes)) {
//             $rackConditions = collect($rackPrefixes)
//                 ->map(fn($prefix) => "rack.ms_rack_code LIKE '" . str_replace("'", "''", $prefix) . "%'")
//                 ->implode(' OR ');
//         }
        
//         // Query dengan unit_bisnis per rack
//         $sql = "
//             SELECT 
//                 sub.ms_rack_code,
//                 sub.Stock_akhir,
//                 sub.unit_bisnis,
//                 sub.rec_dateupdate
//             FROM (
//                 SELECT
//                     rack.ms_rack_code,
//                     rack.Stock_akhir,
//                     rack.unit_bisnis,
//                     rack.rec_dateupdate,
//                     ROW_NUMBER() OVER (
//                         PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_rack_code, rack.unit_bisnis
//                         ORDER BY rack.rec_dateupdate DESC
//                     ) AS RN
//                 FROM TGU_tr_inv_main_mutasi_rack rack
//                 INNER JOIN tgu_ms_rack_internal ri 
//                     ON rack.ms_rack_code = ri.rack_internal_code
//                 WHERE rack.ms_rack_code != 'Transit'
//                   " . ($rackConditions ? "AND ({$rackConditions})" : "") . "
//                   AND rack.ms_product_business_order_code = '{$sku}'
//                   AND rack.rec_areacode = '{$areaCode}'
//                   AND ri.rack_active != 0
//                   AND ri.rack_branch = '{$areaCode}'
//             ) sub
//             WHERE sub.RN = 1
//             ORDER BY sub.unit_bisnis, sub.ms_rack_code
//         ";
        
//         $result = DB::connection('sqlsrv_tgu')->select($sql);
//         $collection = collect($result);
        
//         // Group by unit bisnis
//         $byUnitBisnis = $collection->groupBy('unit_bisnis')->map(function ($items, $unit) {
//             return [
//                 'unit_bisnis' => $unit,
//                 'total_stock' => $items->sum('Stock_akhir'),
//                 'rack_count' => $items->count(),
//                 'racks' => $items->map(fn($r) => [
//                     'rack' => $r->ms_rack_code,
//                     'stock' => $r->Stock_akhir,
//                     'updated' => $r->rec_dateupdate,
//                 ])->values(),
//             ];
//         });
        
//         // Summary Heinz & Heinz Project
//         $heinzTotal = $byUnitBisnis->get('Heinz')['total_stock'] ?? 0;
//         $heinzProjectTotal = $byUnitBisnis->get('Heinz Project')['total_stock'] ?? 0;
        
//         return response()->json([
//             'sku' => $sku,
//             'area_code' => $areaCode,
//             'rack_prefixes' => $rackPrefixes,
//             'summary' => [
//                 'heinz' => $heinzTotal,
//                 'heinz_project' => $heinzProjectTotal,
//                 'other_units' => $byUnitBisnis->except(['Heinz', 'Heinz Project'])->keys()->values(),
//             ],
//             'by_unit_bisnis' => $byUnitBisnis->values(),
//             'raw_count' => $collection->count(),
//         ]);
        
//     } catch (\Throwable $e) {
//         return response()->json([
//             'error' => $e->getMessage(),
//         ], 500);
//     }
// });

Route::get('/debug-stock-full', function () {
    $sku = request('sku', '612043');
    $areaCode = request('area', 'TGU0008');

    try {
        // Get rack mapping for this area
        $areaRackMapping = config('warehouse.area_rack_prefix', []);
        $rackPrefixes = $areaRackMapping[$areaCode] ?? [];

        // Build rack condition
        $rackConditions = '';
        if (!empty($rackPrefixes)) {
            $rackConditions = collect($rackPrefixes)
                ->map(fn ($prefix) =>
                    "rack.ms_rack_code LIKE '" . str_replace("'", "''", $prefix) . "%'"
                )
                ->implode(' OR ');
        }

        // Query TANPA unit_bisnis
        $sql = "
            SELECT 
                sub.ms_rack_code,
                sub.Stock_akhir,
                sub.rec_dateupdate
            FROM (
                SELECT
                    rack.ms_rack_code,
                    rack.Stock_akhir,
                    rack.rec_dateupdate,
                    ROW_NUMBER() OVER (
                        PARTITION BY 
                            rack.ms_product_business_code,
                            rack.ms_product_business_order_code,
                            rack.ms_rack_code
                        ORDER BY rack.rec_dateupdate DESC
                    ) AS RN
                FROM TGU_tr_inv_main_mutasi_rack rack
                INNER JOIN tgu_ms_rack_internal ri 
                    ON rack.ms_rack_code = ri.rack_internal_code
                WHERE rack.ms_rack_code != 'Transit'
                  " . ($rackConditions ? "AND ({$rackConditions})" : "") . "
                  AND rack.ms_product_business_order_code = '{$sku}'
                  AND rack.rec_areacode = '{$areaCode}'
                  AND ri.rack_active != 0
                  AND ri.rack_branch = '{$areaCode}'
            ) sub
            WHERE sub.RN = 1
            ORDER BY sub.ms_rack_code
        ";

        $result = DB::connection('sqlsrv_tgu')->select($sql);
        $collection = collect($result);

        return response()->json([
            'sku' => $sku,
            'area_code' => $areaCode,
            'rack_prefixes' => $rackPrefixes,
            'total_stock' => $collection->sum('Stock_akhir'),
            'rack_count' => $collection->count(),
            'racks' => $collection->map(fn ($r) => [
                'rack' => $r->ms_rack_code,
                'stock' => $r->Stock_akhir,
                'updated' => $r->rec_dateupdate,
            ])->values(),
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

// Debug route untuk test DirectStockQueryService (sesuai SP RCM)
Route::get('/debug-stock-sp', function () {
    $sku = request('sku', '120010');
    $branch = request('branch', 'TGU0008');
    $unitBisnis = request('unit', null);
    
    try {
        $service = new \App\Services\DirectStockQueryService();
        
        // Test single SKU
        $stock = $service->getStockRealtime($sku, $branch, $unitBisnis);
        
        // Test multiple SKUs
        $multipleStock = $service->getMultipleStockRealtime([$sku], $branch, $unitBisnis);
        
        // Get rack-level detail (query yang sama dengan SP, tapi tampilkan per rack)
        $branchEscaped = str_replace("'", "''", $branch);
        $skuEscaped = str_replace("'", "''", $sku);
        $unitFilter = $unitBisnis ? "AND rack.unit_bisnis = '" . str_replace("'", "''", $unitBisnis) . "'" : "";
        
        $rackDetail = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                racksku.ms_rack_code,
                racksku.Stock_akhir,
                racksku.rec_dateupdate,
                racksku.RN,
                orackinternal.rack_active,
                orackinternal.rack_branch,
                oproduct.SKU_description,
                'Normal' as rack_type
            FROM (
                SELECT
                    rack.ms_rack_code,
                    rack.ms_product_business_code,
                    rack.ms_product_business_order_code,
                    rack.Stock_akhir,
                    rack.rec_dateupdate,
                    ROW_NUMBER() OVER (
                        PARTITION BY rack.ms_product_business_code, rack.ms_product_code, rack.ms_rack_code
                        ORDER BY rack.rec_dateupdate DESC
                    ) AS RN
                FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                WHERE rack.ms_product_business_order_code = '{$skuEscaped}'
                  AND rack.rec_areacode = '{$branchEscaped}'
                  {$unitFilter}
            ) racksku
            LEFT JOIN tgu_ms_rack_internal orackinternal 
                ON racksku.ms_rack_code = orackinternal.rack_internal_code
            LEFT JOIN tgu_ms_product_Business oproduct 
                ON racksku.ms_product_business_code = oproduct.SKU_default
                AND racksku.ms_product_business_order_code = oproduct.SKU_Business
            WHERE racksku.RN = 1
              AND racksku.Stock_akhir != 0
              AND orackinternal.rack_branch = '{$branchEscaped}'
              AND orackinternal.rack_active != 0
              AND oproduct.SKU_description IS NOT NULL
            
            UNION ALL
            
            -- Transit racks
            SELECT 
                racksku.ms_rack_code,
                racksku.Stock_akhir,
                racksku.rec_dateupdate,
                racksku.RN,
                NULL as rack_active,
                NULL as rack_branch,
                oproduct.SKU_description,
                'Transit' as rack_type
            FROM (
                SELECT
                    rack.ms_rack_code,
                    rack.ms_product_business_code,
                    rack.ms_product_business_order_code,
                    rack.Stock_akhir,
                    rack.rec_dateupdate,
                    ROW_NUMBER() OVER (
                        PARTITION BY rack.ms_product_business_code, rack.ms_product_code, rack.ms_rack_code
                        ORDER BY rack.rec_dateupdate DESC
                    ) AS RN
                FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                WHERE rack.ms_product_business_order_code = '{$skuEscaped}'
                  AND rack.rec_areacode = '{$branchEscaped}'
                  {$unitFilter}
                  AND rack.ms_rack_code = 'Transit'
            ) racksku
            LEFT JOIN tgu_ms_product_Business oproduct 
                ON racksku.ms_product_business_code = oproduct.SKU_default
                AND racksku.ms_product_business_order_code = oproduct.SKU_Business
            WHERE racksku.RN = 1
              AND racksku.Stock_akhir != 0
              AND oproduct.SKU_description IS NOT NULL
            ORDER BY ms_rack_code
        ");
        
        $rackCollection = collect($rackDetail);
        
        return response()->json([
            'method' => 'DirectStockQueryService (SP-compatible)',
            'sku' => $sku,
            'branch' => $branch,
            'unit_bisnis' => $unitBisnis,
            'total_stock' => $stock,
            'rack_count' => $rackCollection->count(),
            'rack_details' => $rackCollection->map(fn($r) => [
                'ms_rack_code' => $r->ms_rack_code,
                'Stock_akhir' => $r->Stock_akhir,
                'rec_dateupdate' => $r->rec_dateupdate,
                'RN' => $r->RN,
                'rack_type' => $r->rack_type,
                'rack_active' => $r->rack_active,
                'rack_branch' => $r->rack_branch,
            ])->values(),
            'note' => 'RN=1 means latest record per rack. Query uses SP logic with tgu_ms_rack_internal JOIN, rack_active filter, UNION ALL for Transit',
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ], 500);
    }
});


// Debug route untuk cek main_type_transaksi
Route::get('/debug-stock-transaksi', function () {
    $sku = request('sku', '1102170');
    $branch = request('branch', 'TGU0008');
    
    try {
        $branchEscaped = str_replace("'", "''", $branch);
        $skuEscaped = str_replace("'", "''", $sku);
        
        // Query untuk melihat data dengan main_type_transaksi
        $result = DB::connection('sqlsrv_tgu')->select("
            SELECT TOP 50
                rack.ms_rack_code,
                rack.Stock_akhir,
                rack.main_type_transaksi,
                rack.rec_dateupdate,
                rack.Qty_in,
                rack.Qty_out,
                rack.unit_bisnis,
                ROW_NUMBER() OVER (
                    PARTITION BY rack.ms_product_business_code, rack.ms_product_code, rack.ms_rack_code
                    ORDER BY rack.rec_dateupdate DESC
                ) AS RN
            FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
            WHERE rack.ms_product_business_order_code = '{$skuEscaped}'
              AND rack.rec_areacode = '{$branchEscaped}'
            ORDER BY rack.rec_dateupdate DESC
        ");
        
        $collection = collect($result);
        
        // Statistik per tipe transaksi
        $transaksiTypes = $collection->groupBy('main_type_transaksi')->map(fn($items) => [
            'count' => $items->count(),
            'total_qty_in' => $items->sum('Qty_in'),
            'total_qty_out' => $items->sum('Qty_out'),
        ]);
        
        return response()->json([
            'sku' => $sku,
            'branch' => $branch,
            'total_records' => $collection->count(),
            'transaksi_types' => $transaksiTypes,
            'records' => $collection->map(fn($r) => [
                'ms_rack_code' => $r->ms_rack_code,
                'Stock_akhir' => $r->Stock_akhir,
                'main_type_transaksi' => $r->main_type_transaksi,
                'rec_dateupdate' => $r->rec_dateupdate,
                'Qty_in' => $r->Qty_in,
                'Qty_out' => $r->Qty_out,
                'unit_bisnis' => $r->unit_bisnis,
                'RN' => $r->RN,
            ])->values(),
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

Route::get('/test-insert', function () {
    try {
        // Test INSERT permission
        DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_h_import')->insert([
            'invoice_number' => 'TEST-PERM-' . time(),
            'rec_usercreated' => 'TEST',
            // Minimal fields to trigger permission check
        ]);

        return response()->json([
            'success' => true,
            'message' => 'INSERT berhasil! User punya permission.',
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'INSERT Gagal! Kemungkinan permission denied.',
            'error' => $e->getMessage(),
        ], 500);
    }
});

Route::get('/debug-retailer', function () {
    $code = request('code', 'TB-76');
    $retailer = \App\Models\SqlServer\Retailer::where('code', $code)->first();
    
    if (!$retailer) return 'Retailer not found';
    
    return [
        'code' => $retailer->code,
        'sales_attribute' => $retailer->sales_attribute,
        'sales_attribute_type' => gettype($retailer->sales_attribute),
        'sales_attribute_length' => strlen($retailer->sales_attribute),
        'raw_sales_attribute' => bin2hex($retailer->sales_attribute),
    ];
});

Route::get('/test-broadcast', function () {
    try {
        $config = config('broadcasting.default');
        $connection = config("broadcasting.connections.{$config}");
        
        // Create dummy message if none exists
        $user = \App\Models\User::first();
        if (!$user) return 'No user found';
        
        $group = \App\Models\ChatGroup::first();
        if (!$group) {
             $group = \App\Models\ChatGroup::create(['name' => 'Test Group', 'created_by' => $user->id]);
        }
        
        $msg = \App\Models\ChatMessage::create([
            'chat_group_id' => $group->id,
            'user_id' => $user->id,
            'message' => 'Test Broadcast ' . now(),
            'type' => 'text'
        ]);
        
        // Trigger Event
        broadcast(new \App\Events\MessageSent($msg));
        
        return [
            'status' => 'Event Dispatched',
            'config_default' => $config,
            'connection_driver' => $connection['driver'] ?? 'unknown',
            'reverb_host' => env('REVERB_HOST'),
            'reverb_port' => env('REVERB_PORT'),
            'vite_reverb_host' => env('VITE_REVERB_HOST'),
            'message_id' => $msg->id,
            'should_broadcast_now' => is_subclass_of(\App\Events\MessageSent::class, \Illuminate\Contracts\Broadcasting\ShouldBroadcastNow::class),
        ];
    } catch (\Throwable $e) {
        return [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ];
    }
});

// Debug route - test temp_stock_sku query
Route::get('/debug-temp-stock', function () {
    $sku = request('sku', '150373');
    $areaCode = request('area', 'TGU0008');
    $bisnis = request('bisnis', 'Heinz');
    $bisnisUpper = strtoupper(trim($bisnis));
    
    try {
        // 1. Query SEMUA record untuk SKU+area ini (tanpa filter bisnis)
        $allRecords = DB::connection('sqlsrv_tgu')->select("
            SELECT TOP 20
                created_at,
                created_by,
                areacode,
                bisnis,
                UPPER(LTRIM(RTRIM(bisnis))) as bisnis_upper,
                comcode,
                sku_order,
                sku_internal,
                sku_default,
                stock_akhir,
                qty_in,
                qty_out
            FROM temp_stock_sku WITH (NOLOCK)
            WHERE sku_order = '{$sku}'
              AND areacode = '{$areaCode}'
            ORDER BY created_at DESC
        ");
        
        // 2. Query dengan filter bisnis (sama seperti SoHeadsTable)
        $latestByBisnis = DB::connection('sqlsrv_tgu')->selectOne("
            SELECT 
                sku_order,
                stock_akhir as total_stock
            FROM (
                SELECT 
                    sku_order,
                    stock_akhir,
                    ROW_NUMBER() OVER (
                        PARTITION BY sku_order, areacode
                        ORDER BY created_at DESC
                    ) AS RN
                FROM temp_stock_sku WITH (NOLOCK)
                WHERE sku_order = '{$sku}'
                  AND areacode = '{$areaCode}'
                  AND UPPER(LTRIM(RTRIM(bisnis))) = '{$bisnisUpper}'
            ) sub
            WHERE sub.RN = 1
        ");
        
        // 3. Daftar semua bisnis yang ada untuk SKU+area ini
        $distinctBisnis = DB::connection('sqlsrv_tgu')->select("
            SELECT DISTINCT 
                bisnis,
                UPPER(LTRIM(RTRIM(bisnis))) as bisnis_upper
            FROM temp_stock_sku WITH (NOLOCK)
            WHERE sku_order = '{$sku}'
              AND areacode = '{$areaCode}'
        ");
        
        return response()->json([
            'sku' => $sku,
            'area_code' => $areaCode,
            'bisnis_filter' => $bisnis,
            'bisnis_filter_upper' => $bisnisUpper,
            'query_result' => [
                'latest_stock_akhir' => $latestByBisnis->total_stock ?? 0,
            ],
            'distinct_bisnis_in_db' => $distinctBisnis,
            'all_records' => $allRecords,
            'note' => 'Compare bisnis_filter_upper with distinct_bisnis_in_db to ensure matching'
        ]);
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

// SKU History Print Page
Route::get('/admin/sku-histories/{inv_out_code}/print', function (string $inv_out_code) {
    $record = DB::connection('sqlsrv_tgu')
        ->table('TGU_tr_inv_out_h')
        ->where('inv_out_code', $inv_out_code)
        ->first();
    
    if (!$record) {
        abort(404, 'Record not found');
    }

    $data = \App\Filament\Resources\SkuHistories\Schemas\SkuHistoryInfolist::getHierarchyData($record);
    
    return view('filament.resources.sku-histories.print', [
        'record' => $record,
        'hierarchy' => $data['hierarchy'] ?? [],
        'totals' => $data['totals'] ?? [],
    ]);
})->middleware(['web', 'auth'])->name('sku-history.print');