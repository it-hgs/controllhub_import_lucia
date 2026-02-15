<div class="p-4">
    @php
        $record = $getRecord();
        $rejectedItems = \App\Models\VendorSalesOrderDRejected::where('sales_order_number', $record->sales_order_number)
            ->orderBy('line_number')
            ->get();
        $totalItems = $rejectedItems->count();
        $currentId = $record->id;
    @endphp

    @if ($totalItems === 0)
        <div class="text-center p-6 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/20">
            <div class="text-gray-500 dark:text-gray-400">
                <svg class="w-16 h-16 mx-auto mb-3 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                </svg>
                <p class="text-lg font-semibold">Tidak ada SKU rejected</p>
                <p class="text-sm mt-1">SO ini tidak memiliki SKU yang di-reject.</p>
            </div>
        </div>
    @else
        <div class="mb-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <span class="text-sm font-semibold text-red-700 dark:text-red-300">
                    Total {{ $totalItems }} SKU yang di-reject dari SO ini
                </span>
            </div>
        </div>

        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            #
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Line
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            SKU
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Nama Produk
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Tipe Rejection
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Qty
                        </th>
                        <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Unit
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Net Value
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Rejected At
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($rejectedItems as $index => $item)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors {{ $item->id === $currentId ? 'bg-blue-50 dark:bg-blue-900/20 border-l-4 border-blue-500' : '' }}">
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $index + 1 }}
                                @if ($item->id === $currentId)
                                    <span class="ml-1 text-xs text-blue-600 dark:text-blue-400 font-semibold">← yang sedang dibuka</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $item->line_number ?? '-' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm">
                                <div class="flex flex-col gap-1">
                                    <span class="font-mono text-red-600 dark:text-red-400 font-semibold">{{ $item->stock_keeping_unit }}</span>
                                    @if ($item->suggested_correct_sku)
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            → {{ $item->suggested_correct_sku }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                <div class="max-w-xs truncate" title="{{ $item->product_name_from_master }}">
                                    {{ $item->product_name_from_master ?? '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm">
                                @php
                                    $typeLabel = match ($item->rejection_type) {
                                        'sku_invalid' => 'SKU Tidak Valid',
                                        'sku_deprecated' => 'SKU Deprecated',
                                        'sku_duplicate' => 'SKU Duplicate',
                                        'stock_insufficient' => 'Stock Kurang',
                                        'manual_reject' => 'Manual Reject',
                                        default => $item->rejection_type,
                                    };
                                    $typeColor = match ($item->rejection_type) {
                                        'sku_invalid' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                        'sku_deprecated' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400',
                                        'sku_duplicate' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                        'stock_insufficient' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                        'manual_reject' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                        default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium {{ $typeColor }}">
                                    {{ $typeLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-gray-900 dark:text-gray-100">
                                {{ number_format($item->unit_quantity, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-center">
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                    {{ $item->unit }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-medium text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($item->line_net_value, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $item->rejected_at?->format('d M Y H:i') ?? '-' }}
                            </td>
                        </tr>
                        @if ($item->rejection_reason)
                            <tr class="{{ $item->id === $currentId ? 'bg-blue-50 dark:bg-blue-900/20' : 'bg-gray-50 dark:bg-gray-800/50' }}">
                                <td colspan="9" class="px-4 py-2 text-sm text-gray-600 dark:text-gray-400">
                                    <span class="font-semibold">Alasan:</span> {{ $item->rejection_reason }}
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <td colspan="5" class="px-4 py-3 text-right text-sm font-semibold text-gray-700 dark:text-gray-300">
                            Total Nilai Rejected:
                        </td>
                        <td colspan="2" class="px-4 py-3 text-center text-sm font-medium text-gray-600 dark:text-gray-400">
                            {{ number_format($rejectedItems->sum('unit_quantity'), 0, ',', '.') }} items
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-red-600 dark:text-red-400">
                            Rp {{ number_format($rejectedItems->sum('line_net_value'), 0, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($totalItems > 1)
            <div class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                <div class="flex items-start gap-2">
                    <svg class="w-5 h-5 text-yellow-600 dark:text-yellow-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="text-sm text-yellow-800 dark:text-yellow-300">
                        <p class="font-semibold">Catatan:</p>
                        <p>SO ini memiliki {{ $totalItems }} SKU yang di-reject. Silakan review satu per satu untuk memutuskan tindakan selanjutnya.</p>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
