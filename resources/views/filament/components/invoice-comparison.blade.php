<div class="p-6">
    {{-- Header Comparison --}}
    <div class="grid grid-cols-2 gap-8 mb-6">
        <!-- Staging Header -->
        <div class="space-y-4">
            <div class="flex items-center gap-2 border-b-2 border-blue-500 pb-2">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3 class="text-lg font-bold text-blue-700 dark:text-blue-400">
                    Invoice Staging (Data Awal)
                </h3>
            </div>
            
            <div class="space-y-3 bg-blue-50 dark:bg-blue-900/10 p-4 rounded-lg border border-blue-200 dark:border-blue-800">
                <div class="flex justify-between py-1">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Invoice Number:</span>
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $staging->invoice_number ?: '-' }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Sales Order:</span>
                    <span class="text-sm text-gray-900 dark:text-white">{{ $staging->sales_order_number }}</span>
                </div>
                <div class="flex justify-between py-1 {{ $staging->retailer_code !== $compare->retailer_code ? 'bg-red-100 dark:bg-red-900/30 -mx-2 px-2 rounded' : '' }}">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Retailer Code:</span>
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $staging->retailer_code }}</span>
                </div>
                <div class="border-t border-blue-200 dark:border-blue-700 my-2"></div>
                <div class="flex justify-between py-1 {{ abs(($staging->net_value ?? 0) - ($compare->net_value ?? 0)) > 1 ? 'bg-red-100 dark:bg-red-900/30 -mx-2 px-2 rounded' : '' }}">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Net Value:</span>
                    <span class="text-base font-bold text-blue-700 dark:text-blue-400">Rp {{ number_format($staging->net_value ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Compare Header -->
        <div class="space-y-4">
            <div class="flex items-center gap-2 border-b-2 border-green-500 pb-2">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h3 class="text-lg font-bold text-green-700 dark:text-green-400">
                    Compare CSV (Data Final) ✓
                </h3>
            </div>
            
            <div class="space-y-3 bg-green-50 dark:bg-green-900/10 p-4 rounded-lg border border-green-200 dark:border-green-800">
                <div class="flex justify-between py-1">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Invoice Number:</span>
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $compare->invoice_number }}</span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Sales Order:</span>
                    <span class="text-sm text-gray-900 dark:text-white">{{ $compare->sales_order_number }}</span>
                </div>
                <div class="flex justify-between py-1 {{ $staging->retailer_code !== $compare->retailer_code ? 'bg-green-200 dark:bg-green-800/50 -mx-2 px-2 rounded' : '' }}">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Retailer Code:</span>
                    <span class="text-sm font-semibold {{ $staging->retailer_code !== $compare->retailer_code ? 'text-green-700 dark:text-green-400' : 'text-gray-900 dark:text-white' }}">
                        {{ $compare->retailer_code }}
                        @if($staging->retailer_code !== $compare->retailer_code)
                            <span class="ml-1">✓ FINAL</span>
                        @endif
                    </span>
                </div>
                <div class="border-t border-green-200 dark:border-green-700 my-2"></div>
                <div class="flex justify-between py-1 {{ abs(($staging->net_value ?? 0) - ($compare->net_value ?? 0)) > 1 ? 'bg-green-200 dark:bg-green-800/50 -mx-2 px-2 rounded' : '' }}">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Net Value:</span>
                    <span class="text-base font-bold {{ abs(($staging->net_value ?? 0) - ($compare->net_value ?? 0)) > 1 ? 'text-green-700 dark:text-green-400' : 'text-green-700 dark:text-green-400' }}">
                        Rp {{ number_format($compare->net_value ?? 0, 0, ',', '.') }}
                        @if(abs(($staging->net_value ?? 0) - ($compare->net_value ?? 0)) > 1)
                            <span class="ml-1">✓ FINAL</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- SKU Summary Alert --}}
    @php
        // Get staging SKUs - use distributor first, then principal as fallback
        $stagingSkuList = $stagingDetails->map(function($item) {
            return $item->distributor_stock_keeping_unit ?: $item->principal_stock_keeping_unit;
        })->filter()->unique()->values()->toArray();
        
        // Get compare SKUs
        $compareSkuList = $compareDetails->pluck('distributor_stock_keeping_unit')->filter()->unique()->values()->toArray();
        
        // Calculate differences
        $matchedSkus = array_values(array_intersect($stagingSkuList, $compareSkuList));
        $removedSkus = array_values(array_diff($stagingSkuList, $compareSkuList));
        $addedSkus = array_values(array_diff($compareSkuList, $stagingSkuList));
    @endphp

    <div class="mb-6 p-4 bg-gray-100 dark:bg-gray-800 rounded-lg border border-gray-300 dark:border-gray-600">
        <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-3">📊 Summary Item Comparison</h4>
        <div class="grid grid-cols-4 gap-4 text-center">
            <div class="bg-blue-100 dark:bg-blue-900/30 p-3 rounded-lg">
                <div class="text-2xl font-bold text-blue-700 dark:text-blue-400">{{ $stagingDetails->count() }}</div>
                <div class="text-xs text-blue-600 dark:text-blue-300">Staging Items</div>
            </div>
            <div class="bg-green-100 dark:bg-green-900/30 p-3 rounded-lg">
                <div class="text-2xl font-bold text-green-700 dark:text-green-400">{{ $compareDetails->count() }}</div>
                <div class="text-xs text-green-600 dark:text-green-300">Compare Items (Final)</div>
            </div>
            <div class="bg-red-100 dark:bg-red-900/30 p-3 rounded-lg">
                <div class="text-2xl font-bold text-red-700 dark:text-red-400">{{ count($removedSkus) }}</div>
                <div class="text-xs text-red-600 dark:text-red-300">Removed/Cancelled</div>
            </div>
            <div class="bg-purple-100 dark:bg-purple-900/30 p-3 rounded-lg">
                <div class="text-2xl font-bold text-purple-700 dark:text-purple-400">{{ count($addedSkus) }}</div>
                <div class="text-xs text-purple-600 dark:text-purple-300">Newly Added</div>
            </div>
        </div>
    </div>

    {{-- Alert jika ada perbedaan jumlah item --}}
    @if(count($removedSkus) > 0 || count($addedSkus) > 0)
    <div class="mb-6 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-700 rounded-lg">
        <h4 class="text-sm font-bold text-amber-800 dark:text-amber-200 mb-2">⚠️ Perbedaan Jumlah Item Terdeteksi</h4>
        @if(count($removedSkus) > 0)
        <div class="text-sm text-amber-700 dark:text-amber-300 mb-2">
            <strong class="text-red-600">{{ count($removedSkus) }} item CANCELLED/REMOVED:</strong>
            <span class="font-mono text-xs">{{ implode(', ', $removedSkus) }}</span>
        </div>
        @endif
        @if(count($addedSkus) > 0)
        <div class="text-sm text-amber-700 dark:text-amber-300">
            <strong class="text-purple-600">{{ count($addedSkus) }} item NEWLY ADDED:</strong>
            <span class="font-mono text-xs">{{ implode(', ', $addedSkus) }}</span>
        </div>
        @endif
    </div>
    @endif

    {{-- Side by Side Detail Comparison --}}
    <div class="mb-6">
        <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-3 flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
            </svg>
            Detail Items Side-by-Side
        </h4>

        <div class="border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
            {{-- Table Header --}}
            <div class="grid grid-cols-12 gap-0 bg-gray-200 dark:bg-gray-700 text-xs font-semibold text-gray-700 dark:text-gray-300">
                <div class="col-span-1 p-2 text-center border-r border-gray-300 dark:border-gray-600">Status</div>
                <div class="col-span-2 p-2 border-r border-gray-300 dark:border-gray-600">SKU</div>
                <div class="col-span-4 p-2 border-r border-gray-300 dark:border-gray-600 text-center bg-blue-100 dark:bg-blue-900/30">
                    📦 Staging (Qty / Net)
                </div>
                <div class="col-span-4 p-2 text-center bg-green-100 dark:bg-green-900/30">
                    ✓ Compare FINAL (Qty / Net)
                </div>
                <div class="col-span-1 p-2 text-center border-l border-gray-300 dark:border-gray-600">Diff</div>
            </div>

            {{-- Table Body --}}
            <div class="max-h-96 overflow-y-auto">
                @php
                    // Combine all SKUs from both staging and compare
                    $allSkuList = collect($stagingSkuList)->merge($compareSkuList)->unique()->sort()->values();
                    
                    // Create lookup maps by SKU
                    $stagingMap = $stagingDetails->keyBy(function($item) {
                        return $item->distributor_stock_keeping_unit ?: $item->principal_stock_keeping_unit;
                    });
                    $compareMap = $compareDetails->keyBy('distributor_stock_keeping_unit');
                @endphp

                @foreach($allSkuList as $sku)
                    @php
                        $stagingItem = $stagingMap->get($sku);
                        $compareItem = $compareMap->get($sku);
                        
                        $inStaging = $stagingItem !== null;
                        $inCompare = $compareItem !== null;
                        
                        // Determine status
                        if ($inStaging && $inCompare) {
                            $status = 'match';
                            $statusColor = 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400';
                            $statusIcon = '✓';
                            $statusText = 'OK';
                            $rowBg = '';
                        } elseif ($inStaging && !$inCompare) {
                            $status = 'removed';
                            $statusColor = 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400';
                            $statusIcon = '✗';
                            $statusText = 'CANCELLED';
                            $rowBg = 'bg-red-50 dark:bg-red-900/10';
                        } else {
                            $status = 'added';
                            $statusColor = 'bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400';
                            $statusIcon = '+';
                            $statusText = 'NEW';
                            $rowBg = 'bg-purple-50 dark:bg-purple-900/10';
                        }
                        
                        // Calculate differences
                        $qtyDiff = 0;
                        $netDiff = 0;
                        if ($inStaging && $inCompare) {
                            $stagingQty = $stagingItem->unit_quantity ?? 0;
                            $compareQty = $compareItem->quantity ?? 0;
                            $qtyDiff = $compareQty - $stagingQty;
                            
                            $stagingNet = $stagingItem->net_value ?? 0;
                            $compareNet = $compareItem->net_value ?? 0;
                            $netDiff = $compareNet - $stagingNet;
                        }
                    @endphp

                    <div class="grid grid-cols-12 gap-0 text-xs border-b border-gray-200 dark:border-gray-700 {{ $rowBg }}">
                        {{-- Status --}}
                        <div class="col-span-1 p-2 text-center border-r border-gray-200 dark:border-gray-700 flex items-center justify-center">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full {{ $statusColor }} font-bold">
                                {{ $statusIcon }}
                            </span>
                        </div>
                        
                        {{-- SKU --}}
                        <div class="col-span-2 p-2 border-r border-gray-200 dark:border-gray-700 font-mono font-semibold text-gray-800 dark:text-gray-200 flex items-center">
                            {{ $sku }}
                        </div>
                        
                        {{-- Staging Data --}}
                        <div class="col-span-4 p-2 border-r border-gray-200 dark:border-gray-700 {{ $inStaging ? 'bg-blue-50/50 dark:bg-blue-900/5' : 'bg-gray-100 dark:bg-gray-800' }}">
                            @if($inStaging)
                                <div class="flex justify-between">
                                    <span>Qty: <strong>{{ $stagingItem->unit_quantity ?? 0 }}</strong></span>
                                    <span>Net: <strong>Rp {{ number_format($stagingItem->net_value ?? 0, 0, ',', '.') }}</strong></span>
                                </div>
                            @else
                                <div class="text-gray-400 dark:text-gray-500 text-center italic">
                                    - tidak ada -
                                </div>
                            @endif
                        </div>
                        
                        {{-- Compare Data (FINAL) --}}
                        <div class="col-span-4 p-2 {{ $inCompare ? 'bg-green-50/50 dark:bg-green-900/5' : 'bg-gray-100 dark:bg-gray-800' }}">
                            @if($inCompare)
                                <div class="flex justify-between">
                                    <span>Qty: <strong class="text-green-700 dark:text-green-400">{{ $compareItem->quantity ?? 0 }}</strong></span>
                                    <span>Net: <strong class="text-green-700 dark:text-green-400">Rp {{ number_format($compareItem->net_value ?? 0, 0, ',', '.') }}</strong></span>
                                </div>
                            @else
                                <div class="text-red-400 dark:text-red-500 text-center font-semibold">
                                    ❌ CANCELLED
                                </div>
                            @endif
                        </div>
                        
                        {{-- Difference --}}
                        <div class="col-span-1 p-2 text-center border-l border-gray-200 dark:border-gray-700 flex flex-col items-center justify-center">
                            @if($status === 'match')
                                @if($qtyDiff != 0 || abs($netDiff) > 1)
                                    <span class="text-amber-600 dark:text-amber-400 font-semibold">
                                        @if($qtyDiff != 0)
                                            {{ $qtyDiff > 0 ? '+' : '' }}{{ $qtyDiff }}
                                        @endif
                                    </span>
                                @else
                                    <span class="text-green-500">✓</span>
                                @endif
                            @elseif($status === 'removed')
                                <span class="text-red-600 font-bold text-[10px]">DEL</span>
                            @else
                                <span class="text-purple-600 font-bold text-[10px]">ADD</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Discrepancy Summary --}}
    @if($compare->has_discrepancy)
    <div class="mb-6 p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
        <h4 class="text-sm font-bold text-yellow-800 dark:text-yellow-200 mb-2">⚠️ Discrepancies Found</h4>
        <p class="text-sm text-yellow-700 dark:text-yellow-300">{{ $compare->discrepancy_notes }}</p>
    </div>
    @else
    <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
        <h4 class="text-sm font-bold text-green-800 dark:text-green-200">✓ Data Matched</h4>
        <p class="text-sm text-green-700 dark:text-green-300">No discrepancies found between staging and compare data.</p>
    </div>
    @endif

    {{-- Legend --}}
    <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
        <div class="flex flex-wrap gap-4 text-xs">
            <div class="flex items-center gap-1">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 font-bold">✓</span>
                <span class="text-gray-600 dark:text-gray-400">Ada di keduanya</span>
            </div>
            <div class="flex items-center gap-1">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 font-bold">✗</span>
                <span class="text-gray-600 dark:text-gray-400">Cancelled (hanya di Staging)</span>
            </div>
            <div class="flex items-center gap-1">
                <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 font-bold">+</span>
                <span class="text-gray-600 dark:text-gray-400">New (hanya di Compare)</span>
            </div>
            <div class="flex items-center gap-2 ml-auto text-gray-500 dark:text-gray-400">
                <span class="font-medium">📌 Data Compare = DATA FINAL yang dipercaya</span>
            </div>
        </div>
    </div>

    {{-- Action Status --}}
    <div class="flex items-center justify-between pt-4 border-t dark:border-gray-700">
        <div class="flex items-center gap-2">
            @if($compare->has_discrepancy && !($staging->synced_with_compare ?? false))
                <span class="text-xs text-amber-600 dark:text-amber-400">
                    💡 Klik "Sync from Compare" untuk menyamakan data staging dengan data final.
                </span>
            @endif
        </div>
        
        <div class="flex items-center gap-2">
            @if($staging->synced_with_compare ?? false)
                <span class="inline-flex items-center gap-1 px-3 py-1 text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300 rounded-full">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Synced
                </span>
            @endif
            
            @if($staging->approved_for_sending ?? false)
                <span class="inline-flex items-center gap-1 px-3 py-1 text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300 rounded-full">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                    Approved & Locked
                </span>
            @endif
            
            @if($staging->status === 'sent')
                <span class="inline-flex items-center gap-1 px-3 py-1 text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300 rounded-full">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Sent to RCM
                </span>
            @endif
        </div>
    </div>
</div>
