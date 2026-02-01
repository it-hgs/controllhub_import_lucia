@php
    use Illuminate\Support\Facades\DB;
    
    // Input: BKB code untuk pencarian
    $bkbCode = $getState(); // Dari field yang diinput user
    
    $hierarchy = [];
    $error = null;
    
    if (!empty($bkbCode)) {
        try {
            // 1. Cari BKB
            $bkb = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_inv_out_h')
                ->where('BKB_code', $bkbCode)
                ->orWhere('inv_out_code', $bkbCode)
                ->first();
            
            if (!$bkb) {
                $error = "BKB tidak ditemukan: $bkbCode";
            } else {
                $hierarchy['bkb'] = $bkb;
                
                // 2. Cari Dispatch terkait BKB
                $dispatches = DB::connection('sqlsrv_tgu')
                    ->table('TGU_dispatch_h')
                    ->where('inv_id_transaction', $bkb->inv_out_code)
                    ->orWhere('inv_id_transaction', $bkb->BKB_code)
                    ->get();
                
                $hierarchy['dispatches'] = [];
                
                foreach ($dispatches as $dispatch) {
                    $dispatchData = [
                        'info' => $dispatch,
                        'pickings' => []
                    ];
                    
                    // 3. Cari Picking List terkait Dispatch
                    $pickings = DB::connection('sqlsrv_tgu')
                        ->table('tgu_pickinglist_rack_h')
                        ->where('pl_dispaching_h', $dispatch->Dpcth_code_h)
                        ->get();
                    
                    foreach ($pickings as $picking) {
                        $pickingData = [
                            'info' => $picking,
                            'invoices' => []
                        ];
                        
                        // 4. Parse invoice (bisa multiple, separated by comma)
                        if (!empty($picking->pl_invoice) && $picking->pl_invoice !== 'NONE') {
                            $invoiceNumbers = explode(',', $picking->pl_invoice);
                            
                            foreach ($invoiceNumbers as $invoiceNum) {
                                $invoiceNum = trim($invoiceNum);
                                if (empty($invoiceNum) || $invoiceNum === 'NONE') continue;
                                
                                // 5. Ambil invoice header
                                $invoice = DB::connection('sqlsrv_tgu')
                                    ->table('tgu_tr_invoice_h_import')
                                    ->where('invoice_number', $invoiceNum)
                                    ->first();
                                
                                if ($invoice) {
                                    // 6. Ambil SKU details
                                    $skus = DB::connection('sqlsrv_tgu')
                                        ->table('tgu_tr_invoice_d_import as d')
                                        ->leftJoin('tgu_ms_product_Business as p', 'd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
                                        ->where('d.invoice_number', $invoiceNum)
                                        ->select([
                                            'd.distributor_stock_keeping_unit as sku',
                                            'p.SKU_description as description',
                                            'd.unit_quantity as qty',
                                            'd.unit',
                                            'd.net_value as amount'
                                        ])
                                        ->get();
                                    
                                    $pickingData['invoices'][] = [
                                        'info' => $invoice,
                                        'skus' => $skus
                                    ];
                                }
                            }
                        }
                        
                        $dispatchData['pickings'][] = $pickingData;
                    }
                    
                    $hierarchy['dispatches'][] = $dispatchData;
                }
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
    }
@endphp

<div class="space-y-4">
    @if($error)
        <div class="p-4 bg-red-100 dark:bg-red-900/30 rounded-lg border border-red-300 dark:border-red-600">
            <span class="font-semibold text-red-700 dark:text-red-400">Error:</span>
            <span class="text-red-600 dark:text-red-300">{{ $error }}</span>
        </div>
    @elseif(empty($bkbCode))
        <div class="p-6 bg-gray-100 dark:bg-gray-800 rounded-lg text-center">
            <span class="text-gray-500 dark:text-gray-400">Masukkan BKB code untuk melihat hierarchy</span>
        </div>
    @elseif(isset($hierarchy['bkb']))
        {{-- BKB Level --}}
        <div class="border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
            <div class="bg-blue-50 dark:bg-blue-900/30 px-4 py-3 border-b border-gray-300 dark:border-gray-600">
                <div class="flex items-center gap-2">
                    <span class="text-xl">📦</span>
                    <span class="font-bold text-gray-800 dark:text-gray-200">BKB:</span>
                    <span class="font-mono text-blue-700 dark:text-blue-400">{{ $hierarchy['bkb']->BKB_code ?? $hierarchy['bkb']->inv_out_code }}</span>
                </div>
                <div class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    <span>Date: {{ \Carbon\Carbon::parse($hierarchy['bkb']->inv_out_date)->format('d/m/Y') }}</span>
                    <span class="ml-4">Type: {{ $hierarchy['bkb']->inv_out_type }}</span>
                </div>
            </div>
            
            {{-- Dispatches --}}
            @if(!empty($hierarchy['dispatches']))
                @foreach($hierarchy['dispatches'] as $dispatchData)
                    <div class="ml-8 mt-3 border-l-4 border-green-400 dark:border-green-600 pl-4">
                        <div class="bg-green-50 dark:bg-green-900/20 px-3 py-2 rounded-lg">
                            <div class="flex items-center gap-2">
                                <span class="text-lg">🚚</span>
                                <span class="font-semibold text-gray-700 dark:text-gray-300">Dispatch:</span>
                                <span class="font-mono text-green-700 dark:text-green-400">{{ $dispatchData['info']->Dpcth_code_h }}</span>
                            </div>
                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                <span>Vehicle: {{ $dispatchData['info']->Dpcth_Vhcl_code ?? '-' }}</span>
                                <span class="ml-3">Driver: {{ $dispatchData['info']->Dpcth_Drv_code ?? '-' }}</span>
                            </div>
                        </div>
                        
                        {{-- Picking Lists --}}
                        @if(!empty($dispatchData['pickings']))
                            @foreach($dispatchData['pickings'] as $pickingData)
                                <div class="ml-8 mt-2 border-l-4 border-purple-400 dark:border-purple-600 pl-4">
                                    <div class="bg-purple-50 dark:bg-purple-900/20 px-3 py-2 rounded-lg">
                                        <div class="flex items-center gap-2">
                                            <span>📋</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-300">Picking List:</span>
                                            <span class="font-mono text-purple-700 dark:text-purple-400">{{ $pickingData['info']->pl_rack_code }}</span>
                                        </div>
                                        
                                        {{-- Invoices --}}
                                        @if(!empty($pickingData['invoices']))
                                            @foreach($pickingData['invoices'] as $invoiceData)
                                                <div class="ml-6 mt-2 border-l-4 border-orange-400 dark:border-orange-600 pl-3">
                                                    <div class="bg-orange-50 dark:bg-orange-900/20 px-3 py-2 rounded-lg">
                                                        <div class="flex items-center gap-2">
                                                            <span>📄</span>
                                                            <span class="font-semibold text-gray-700 dark:text-gray-300">Invoice:</span>
                                                            <span class="font-mono text-orange-700 dark:text-orange-400">{{ $invoiceData['info']->invoice_number }}</span>
                                                        </div>
                                                        <div class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                                                            <span>Retailer: {{ $invoiceData['info']->retailer_name }}</span>
                                                            <span class="ml-3">Value: Rp {{ number_format($invoiceData['info']->net_value, 0, ',', '.') }}</span>
                                                        </div>
                                                        
                                                        {{-- SKU Details --}}
                                                        @if($invoiceData['skus']->isNotEmpty())
                                                            <div class="mt-2">
                                                                <table class="w-full text-xs border border-gray-300 dark:border-gray-600">
                                                                    <thead class="bg-gray-100 dark:bg-gray-700">
                                                                        <tr>
                                                                            <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-left">SKU</th>
                                                                            <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-left">Description</th>
                                                                            <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-center">Qty</th>
                                                                            <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-right">Amount</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach($invoiceData['skus'] as $sku)
                                                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                                                                <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 font-mono">{{ $sku->sku }}</td>
                                                                                <td class="border border-gray-300 dark:border-gray-600 px-2 py-1">{{ $sku->description ?? '-' }}</td>
                                                                                <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-center">{{ $sku->qty }} {{ $sku->unit }}</td>
                                                                                <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-right">Rp {{ number_format($sku->amount, 0, ',', '.') }}</td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        @else
                                            <div class="mt-2 ml-6 text-xs text-gray-500 dark:text-gray-400 italic">No invoices linked</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="mt-2 ml-8 text-xs text-gray-500 dark:text-gray-400 italic">No picking lists</div>
                        @endif
                    </div>
                @endforeach
            @else
                <div class="p-4 text-center text-gray-500 dark:text-gray-400">
                    No dispatch records found for this BKB
                </div>
            @endif
        </div>
    @endif
</div>
