@php
    $record = $getRecord();
    $retailerCode = trim($record->retailer_code ?? '');
    
    $invoices = collect();
    $driverMap = [];
    $productMap = [];
    $error = null;
    
    if (!empty($retailerCode)) {
        try {
            // 1. Fetch Invoices from H_IMPORT (Invoice Header Import)
            $invoices = \Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import as h')
                ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                ->where('h.retailer_code', 'like', $retailerCode . '%')
                ->where('h.invoice_date', '>=', '2022-01-01')
                ->select([
                    'h.invoice_number',
                    'h.invoice_date',
                    'h.net_value',
                    'd.inv_remarks',
                    'd.inv_status_pengiriman',
                    'd.inv_code as driver_inv_code'
                ])
                ->orderBy('h.invoice_date', 'desc')
                ->limit(500)
                ->get();
            
            $invoiceNumbers = $invoices->pluck('invoice_number')->toArray();
            
            // 2. Build driver map for checking "Lunas" status
            foreach ($invoices as $inv) {
                if ($inv->driver_inv_code) {
                    $driverMap[$inv->invoice_number] = [
                        'exists' => true,
                        'remarks' => $inv->inv_remarks,
                        'status' => $inv->inv_status_pengiriman
                    ];
                }
            }
            
            // 3. Fetch Product Details from D_IMPORT (Invoice Detail Import)
            if (!empty($invoiceNumbers)) {
                $invProducts = \Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_d_import')
                    ->whereIn('invoice_number', $invoiceNumbers)
                    ->select([
                        'invoice_number',
                        'distributor_stock_keeping_unit as sku',
                        'unit_quantity as qty_unit',
                        'eaches_quantity as qty_pcs',
                        'unit',
                        'net_value as amount'
                    ])
                    ->get();
                
                $skuCodes = $invProducts->pluck('sku')->unique()->filter()->toArray();
                
                $skuDetails = [];
                if (!empty($skuCodes)) {
                    $skuRecords = \Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                        ->table('tgu_ms_product_Business')
                        ->whereIn('SKU_Business', $skuCodes)
                        ->select(['SKU_Business', 'SKU_description'])
                        ->get();
                    
                    foreach ($skuRecords as $sr) {
                        $skuDetails[$sr->SKU_Business] = $sr;
                    }
                }
                
                foreach ($invProducts as $p) {
                    $skuInfo = $skuDetails[$p->sku] ?? null;
                    $productMap[$p->invoice_number][] = (object)[
                        'sku' => $p->sku,
                        'sku_name' => $skuInfo->SKU_description ?? $p->sku,
                        'qty_unit' => $p->qty_unit,
                        'qty_pcs' => $p->qty_pcs,
                        'unit' => $p->unit,
                        'amount' => $p->amount,
                    ];
                }
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
    }
    
    // Calculate totals
    $totalInvoice = $invoices->count();
    $totalNilai = $invoices->sum('net_value');
    $countGantungan = $invoices->filter(fn($i) => !isset($driverMap[$i->invoice_number]))->count();
@endphp

@if($error)
    <div class="p-4 bg-red-100 dark:bg-red-900/30 rounded-lg border border-red-300 dark:border-red-600">
        <span class="font-semibold text-red-700 dark:text-red-400">Error:</span>
        <span class="text-red-600 dark:text-red-300">{{ $error }}</span>
    </div>
@elseif($invoices->isEmpty())
    <div class="p-6 bg-gray-100 dark:bg-gray-800 rounded-lg text-center">
        <span class="text-gray-500 dark:text-gray-400">Tidak ada invoice untuk retailer <strong>{{ $retailerCode }}</strong></span>
    </div>
@else
    <div class="rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden">
        {{-- Summary Header --}}
        <div class="bg-blue-50 dark:bg-blue-900/30 px-4 py-3 border-b border-gray-300 dark:border-gray-600">
            <div class="flex flex-wrap justify-between items-center gap-4">
                <div>
                    <span class="font-semibold text-gray-700 dark:text-gray-300">Total Invoice:</span>
                    <span class="font-bold text-blue-700 dark:text-blue-400 ml-2">{{ $totalInvoice }}</span>
                </div>
                <div class="flex gap-6 flex-wrap">
                    <div>
                        <span class="text-sm text-gray-600 dark:text-gray-400">Total Nilai:</span>
                        <span class="font-bold text-gray-800 dark:text-gray-200 ml-2">Rp {{ number_format($totalNilai, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-sm text-gray-600 dark:text-gray-400">Gantungan:</span>
                        <span class="font-bold {{ $countGantungan > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }} ml-2">{{ $countGantungan }} Invoice</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Invoice List --}}
        <div class="max-h-96 overflow-y-auto">
            @foreach($invoices as $index => $inv)
                @php
                    $driverInfo = $driverMap[$inv->invoice_number] ?? null;
                    $isInDriver = isset($driverInfo['exists']);
                    $remarks = $driverInfo['remarks'] ?? null;
                    $statusPengiriman = $driverInfo['status'] ?? null;
                    
                    // Determine status
                    if ($isInDriver) {
                        if ($remarks && stripos($remarks, 'lunas') !== false) {
                            $status = 'LUNAS DRIVER';
                            $statusColor = 'green';
                            $statusIcon = '✅';
                        } else {
                            $status = 'DI DRIVER';
                            $statusColor = 'blue';
                            $statusIcon = '🚚';
                        }
                    } else {
                        $status = 'GANTUNGAN';
                        $statusColor = 'red';
                        $statusIcon = '⚠️';
                    }
                    
                    $products = $productMap[$inv->invoice_number] ?? [];
                @endphp
                
                {{-- Clickable Invoice Card with Alpine.js --}}
                <div x-data="{ expanded: false }" 
                     class="border-b border-gray-200 dark:border-gray-700 {{ $statusColor === 'red' ? 'bg-red-50 dark:bg-red-900/20' : ($statusColor === 'green' ? 'bg-green-50 dark:bg-green-900/20' : 'bg-blue-50 dark:bg-blue-900/20') }}">
                    
                    {{-- Invoice Header (Clickable) --}}
                    <div @click="expanded = !expanded" 
                         class="p-3 cursor-pointer hover:bg-opacity-80 transition-colors flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <span class="text-lg">{{ $statusIcon }}</span>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $statusColor === 'red' ? 'bg-red-100 dark:bg-red-800 text-red-700 dark:text-red-300' : ($statusColor === 'green' ? 'bg-green-100 dark:bg-green-800 text-green-700 dark:text-green-300' : 'bg-blue-100 dark:bg-blue-800 text-blue-700 dark:text-blue-300') }}">
                                {{ $status }}
                            </span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $inv->invoice_number }}</span>
                            @if($statusPengiriman)
                                <span class="text-xs px-2 py-0.5 rounded bg-gray-200 dark:bg-gray-600">{{ $statusPengiriman }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-sm text-gray-500 dark:text-gray-400">{{ \Carbon\Carbon::parse($inv->invoice_date)->format('d/m/Y') }}</span>
                            {{-- Expand/Collapse Icon --}}
                            <svg :class="{ 'rotate-180': expanded }" class="w-5 h-5 text-gray-500 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>
                    
                    {{-- Expandable Detail Section --}}
                    <div x-show="expanded" x-collapse class="px-3 pb-3 border-t border-gray-200 dark:border-gray-600">
                        {{-- Invoice Amount --}}
                        <div class="flex gap-4 text-sm py-2">
                            <span class="text-gray-600 dark:text-gray-400">Nilai Invoice: <strong class="text-gray-800 dark:text-gray-200">Rp {{ number_format($inv->net_value, 0, ',', '.') }}</strong></span>
                            @if($remarks)
                                <span class="text-gray-600 dark:text-gray-400">Remarks: <strong class="text-gray-800 dark:text-gray-200">{{ $remarks }}</strong></span>
                            @endif
                        </div>
                    
                    {{-- Product Table --}}
                    @if(!empty($products))
                        <div class="mt-2 overflow-x-auto">
                            <table class="w-full text-xs border border-gray-300 dark:border-gray-600">
                                <thead class="bg-gray-100 dark:bg-gray-700">
                                    <tr>
                                        <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-left font-medium text-gray-700 dark:text-gray-300">#</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-left font-medium text-gray-700 dark:text-gray-300">SKU</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-left font-medium text-gray-700 dark:text-gray-300">Produk</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-center font-medium text-gray-700 dark:text-gray-300">Qty</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-right font-medium text-gray-700 dark:text-gray-300">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($products as $pIdx => $p)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                            <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-center text-gray-600 dark:text-gray-400">{{ $pIdx + 1 }}</td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 font-mono text-gray-800 dark:text-gray-200">{{ $p->sku }}</td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-gray-700 dark:text-gray-300">{{ $p->sku_name }}</td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-center font-semibold text-gray-800 dark:text-gray-200">
                                                {{ $p->qty_unit > 0 ? number_format($p->qty_unit, 0) . ' ' . ($p->unit ?? 'Unit') : number_format($p->qty_pcs, 0) . ' Pcs' }}
                                            </td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-2 py-1 text-right font-semibold text-gray-800 dark:text-gray-200">
                                                Rp {{ number_format($p->amount, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        {{-- No product detail available message --}}
                        <div class="mt-2 p-3 bg-gray-100 dark:bg-gray-700 rounded text-center text-sm text-gray-500 dark:text-gray-400">
                            <em>Detail produk tidak tersedia</em>
                        </div>
                    @endif
                    </div> {{-- Close x-show expanded section --}}
                </div> {{-- Close invoice card x-data --}}
            @endforeach
        </div>
    </div>
@endif
