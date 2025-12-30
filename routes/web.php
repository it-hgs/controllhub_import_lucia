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