<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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