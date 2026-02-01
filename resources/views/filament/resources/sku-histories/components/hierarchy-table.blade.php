@php
    $hierarchy = $getState();
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-sm border-collapse" x-data="{ expanded: {} }">
        <thead class="bg-gray-100 dark:bg-gray-800">
            <tr>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-left">Inv Out Code</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-left">Dispatch</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-left">Invoice</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-left">SKU</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-left">Description</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-center">Qty</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right">Harga Jual Invoice</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right">Harga Beli Master</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right">Total Jual (Invoice)</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right">Total Beli (Master)</th>
                <th class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right">Margin %</th>
            </tr>
        </thead>
        <tbody>
            @foreach($hierarchy as $invOutCode => $invData)
                @foreach($invData['dispatches'] as $dispatchCode => $dispatchData)
                    @php
                        $dispatchId = 'dispatch_' . str_replace(['-', ' '], '_', $dispatchCode);
                        $hasInvoices = !empty($dispatchData['invoices']);
                    @endphp
                    
                    {{-- Dispatch Row --}}
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 font-mono">
                            {{ $invOutCode }}
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2">
                            @if($hasInvoices)
                                <button 
                                    type="button"
                                    @click="expanded['{{ $dispatchId }}'] = !expanded['{{ $dispatchId }}']; $event.stopPropagation()"
                                    class="flex items-center gap-2 font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300"
                                >
                                    <span x-show="!expanded['{{ $dispatchId }}']">▶</span>
                                    <span x-show="expanded['{{ $dispatchId }}']">▼</span>
                                    <span class="font-mono">{{ $dispatchCode }}</span>
                                </button>
                            @else
                                <div class="flex items-center gap-2">
                                    <span class="font-mono">{{ $dispatchCode }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 italic">(No invoice assigned yet)</span>
                                </div>
                            @endif
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                    </tr>
                    
                    {{-- Invoice & SKU Rows --}}
                    @if($hasInvoices)
                        @foreach($dispatchData['invoices'] as $invoiceNumber => $invoiceData)
                            @php
                                $invoiceId = 'invoice_' . str_replace(['-', '/', ' '], '_', $invoiceNumber);
                                $hasSkus = !empty($invoiceData['skus']);
                            @endphp
                            
                            {{-- Invoice Row --}}
                            <tr 
                                x-show="expanded['{{ $dispatchId }}']"
                                x-transition
                                class="hover:bg-gray-50 dark:hover:bg-gray-800"
                            >
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2">
                                    @if($hasSkus)
                                        <button 
                                            type="button"
                                            @click="expanded['{{ $invoiceId }}'] = !expanded['{{ $invoiceId }}']; $event.stopPropagation()"
                                            class="flex items-center gap-2 font-medium text-green-600 dark:text-green-400 hover:text-green-800 dark:hover:text-green-300 ml-4"
                                        >
                                            <span x-show="!expanded['{{ $invoiceId }}']">▶</span>
                                            <span x-show="expanded['{{ $invoiceId }}']">▼</span>
                                            <span class="font-mono">{{ $invoiceNumber }}</span>
                                        </button>
                                    @else
                                        <span class="font-mono ml-4">{{ $invoiceNumber }}</span>
                                    @endif
                                </td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                            </tr>
                            
                            {{-- SKU Rows --}}
                            @if($hasSkus)
                                @foreach($invoiceData['skus'] as $sku)
                                    @php
                                        // Tentukan warna berdasarkan margin
                                        $marginColor = 'text-gray-700 dark:text-gray-300';
                                        if ($sku['margin'] !== null) {
                                            if ($sku['margin'] < 0) {
                                                $marginColor = 'text-red-600 dark:text-red-400 font-semibold';
                                            } elseif ($sku['margin'] < 10) {
                                                $marginColor = 'text-yellow-600 dark:text-yellow-400 font-medium';
                                            } else {
                                                $marginColor = 'text-green-600 dark:text-green-400 font-medium';
                                            }
                                        }
                                        

                                    @endphp
                                    <tr 
                                        x-show="expanded['{{ $dispatchId }}'] && expanded['{{ $invoiceId }}']"
                                        x-transition
                                        class="hover:bg-gray-50 dark:hover:bg-gray-800"
                                    >
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2"></td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 font-mono ml-8">
                                            <span class="ml-8">{{ $sku['sku'] }}</span>
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2">
                                            {{ $sku['description'] }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-center">
                                            {{ number_format($sku['qty'], 0) }} {{ $sku['unit'] }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right">
                                            Rp {{ number_format($sku['unit_price_invoice'], 0, ',', '.') }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right">
                                            Rp {{ number_format($sku['harga_beli_pcs'], 0, ',', '.') }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right font-medium text-blue-600 dark:text-blue-400">
                                            Rp {{ number_format($sku['net_value'], 0, ',', '.') }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right font-medium text-orange-600 dark:text-orange-400">
                                            Rp {{ number_format($sku['total_harga_beli'], 0, ',', '.') }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-4 py-2 text-right {{ $marginColor }}">
                                            @if($sku['margin'] !== null)
                                                {{ number_format($sku['margin'], 2) }}%
                                            @else
                                                <span class="text-gray-400 dark:text-gray-500">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>

@if(empty($hierarchy))
    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
        No hierarchy data found
    </div>
@endif
