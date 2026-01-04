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