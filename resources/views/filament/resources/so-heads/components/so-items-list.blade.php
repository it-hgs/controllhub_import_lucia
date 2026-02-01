@php
    $record = $getRecord();
    $soItems = \App\Models\SoHead::where('so_number', $record->so_number)
        ->where('user_id', $record->user_id)
        ->orderBy('principal_stock_keeping_unit')
        ->get();
    
    $totalSku = $soItems->count();
    $totalQty = $soItems->sum('order_quantity');
    $totalAmount = $soItems->sum('order_amt');
@endphp

<div class="rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden">
    {{-- Summary Header --}}
    <div class="bg-blue-50 dark:bg-blue-900/30 px-4 py-3 border-b border-gray-300 dark:border-gray-600">
        <div class="flex justify-between items-center">
            <div>
                <span class="font-semibold text-gray-700 dark:text-gray-300">Total Item:</span>
                <span class="font-bold text-blue-700 dark:text-blue-400 ml-2">{{ $totalSku }} SKU</span>
            </div>
            <div class="flex gap-6">
                <div>
                    <span class="text-sm text-gray-600 dark:text-gray-400">Total Quantity:</span>
                    <span class="font-bold text-gray-800 dark:text-gray-200 ml-2">{{ number_format($totalQty, 0, ',', '.') }}</span>
                </div>
                <div>
                    <span class="text-sm text-gray-600 dark:text-gray-400">Total Amount:</span>
                    <span class="font-bold text-green-700 dark:text-green-400 ml-2">Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-100 dark:bg-gray-700">
                <tr>
                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">#</th>
                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">SKU</th>
                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Deskripsi Produk</th>
                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Qty Order</th>
                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">UOM</th>
                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Order Amount</th>
                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($soItems as $index => $item)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center text-gray-600 dark:text-gray-400">
                            {{ $index + 1 }}
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2">
                            <span class="font-mono font-semibold text-gray-800 dark:text-gray-200">
                                {{ $item->principal_stock_keeping_unit ?? '-' }}
                            </span>
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-700 dark:text-gray-300">
                            {{ $item->product_description ?? $item->description ?? '-' }}
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-semibold text-gray-800 dark:text-gray-200">
                            {{ number_format($item->order_quantity ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center">
                            <span class="px-2 py-1 rounded bg-gray-200 dark:bg-gray-600 text-xs font-medium">
                                {{ $item->uom ?? '-' }}
                            </span>
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-semibold text-gray-800 dark:text-gray-200">
                            Rp {{ number_format($item->order_amt ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center">
                            @if($item->is_sku_valid)
                                <span class="inline-flex items-center px-2 py-1 rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 text-xs font-medium">
                                    <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    Valid
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-1 rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-medium">
                                    <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                    </svg>
                                    Invalid
                                </span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 dark:bg-gray-800">
                <tr class="font-bold">
                    <td colspan="3" class="border border-gray-300 dark:border-gray-600 px-3 py-3 text-right text-gray-700 dark:text-gray-300">
                        TOTAL:
                    </td>
                    <td class="border border-gray-300 dark:border-gray-600 px-3 py-3 text-center text-gray-800 dark:text-gray-200">
                        {{ number_format($totalQty, 0, ',', '.') }}
                    </td>
                    <td class="border border-gray-300 dark:border-gray-600 px-3 py-3"></td>
                    <td class="border border-gray-300 dark:border-gray-600 px-3 py-3 text-right text-green-700 dark:text-green-400">
                        Rp {{ number_format($totalAmount, 0, ',', '.') }}
                    </td>
                    <td class="border border-gray-300 dark:border-gray-600 px-3 py-3 text-center text-blue-600 dark:text-blue-400">
                        {{ $totalSku }} Items
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
