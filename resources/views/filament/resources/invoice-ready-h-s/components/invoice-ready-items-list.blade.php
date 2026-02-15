<div class="p-4">
    @php
        $details = $getRecord()->details ?? collect();
        $totalItems = $details->count();
    @endphp

    @if ($totalItems === 0)
        <div class="text-center p-6 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/20">
            <div class="text-gray-500 dark:text-gray-400">
                <svg class="w-16 h-16 mx-auto mb-3 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                </svg>
                <p class="text-lg font-semibold">Tidak ada detail items</p>
                <p class="text-sm mt-1">Invoice ini tidak memiliki item detail.</p>
            </div>
        </div>
    @else
        <div class="mb-4 p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span class="text-sm font-semibold text-blue-700 dark:text-blue-300">
                    Total {{ $totalItems }} item{{ $totalItems > 1 ? 's' : '' }}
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
                            Product Name
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Qty
                        </th>
                        <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Unit
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Unit Price
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Gross Value
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Discount %
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Discount (Rp)
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            PPN (11%)
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Net Value
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($details as $index => $detail)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $detail->line_number }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm">
                                <div class="flex flex-col gap-1">
                                    <span class="font-mono text-primary-600 dark:text-primary-400">{{ $detail->distributor_stock_keeping_unit }}</span>
                                    @if ($detail->sku_change_note)
                                        <span class="text-xs text-orange-600 dark:text-orange-400">
                                            ⚠️ {{ $detail->sku_change_note }}
                                        </span>
                                    @endif
                                    @if ($detail->original_sku && $detail->original_sku !== $detail->distributor_stock_keeping_unit)
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            Was: {{ $detail->original_sku }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                <div class="max-w-xs truncate" title="{{ $detail->product_name }}">
                                    {{ $detail->product_name }}
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-gray-900 dark:text-gray-100">
                                {{ number_format($detail->unit_quantity, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-center">
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                    {{ $detail->unit }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($detail->unit_price, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($detail->gross_value, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right">
                                @if ($detail->discount_percentage > 0)
                                    <span class="text-orange-600 dark:text-orange-400 font-medium">
                                        {{ number_format($detail->discount_percentage, 2) }}%
                                    </span>
                                @else
                                    <span class="text-gray-400">0%</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right">
                                @if ($detail->discount_value > 0)
                                    <span class="text-orange-600 dark:text-orange-400">
                                        Rp {{ number_format($detail->discount_value, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-gray-400">Rp 0</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-blue-600 dark:text-blue-400">
                                Rp {{ number_format($detail->ppn_value, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-green-600 dark:text-green-400">
                                Rp {{ number_format($detail->net_value, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <td colspan="7" class="px-4 py-3 text-right text-sm font-semibold text-gray-700 dark:text-gray-300">
                            Totals:
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-gray-900 dark:text-gray-100">
                            Rp {{ number_format($details->sum('gross_value'), 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-400">
                            @php
                                $totalGross = $details->sum('gross_value');
                                $totalDiscount = $details->sum('discount_value');
                                $avgDiscountPct = $totalGross > 0 ? ($totalDiscount / $totalGross) * 100 : 0;
                            @endphp
                            {{ number_format($avgDiscountPct, 2) }}%
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-orange-600 dark:text-orange-400">
                            Rp {{ number_format($details->sum('discount_value'), 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-blue-600 dark:text-blue-400">
                            Rp {{ number_format($details->sum('ppn_value'), 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-green-600 dark:text-green-400">
                            Rp {{ number_format($details->sum('net_value'), 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Summary cards --}}
        <div class="mt-4 grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">Gross Value</div>
                <div class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    Rp {{ number_format($details->sum('gross_value'), 0, ',', '.') }}
                </div>
            </div>
            <div class="p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg border border-orange-200 dark:border-orange-800">
                <div class="text-xs text-orange-600 dark:text-orange-400 mb-1">Total Discount</div>
                <div class="text-lg font-bold text-orange-600 dark:text-orange-400">
                    Rp {{ number_format($details->sum('discount_value'), 0, ',', '.') }}
                </div>
            </div>
            <div class="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                <div class="text-xs text-blue-600 dark:text-blue-400 mb-1">Total PPN (11%)</div>
                <div class="text-lg font-bold text-blue-600 dark:text-blue-400">
                    Rp {{ number_format($details->sum('ppn_value'), 0, ',', '.') }}
                </div>
            </div>
            <div class="p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                <div class="text-xs text-green-600 dark:text-green-400 mb-1">Net Value (Total)</div>
                <div class="text-lg font-bold text-green-600 dark:text-green-400">
                    Rp {{ number_format($details->sum('net_value'), 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- SKU Changes Summary --}}
        @php
            $changedSkus = $details->filter(fn($d) => !empty($d->sku_change_note));
        @endphp
        @if ($changedSkus->count() > 0)
            <div class="mt-4 p-4 bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-lg">
                <div class="flex items-start gap-2">
                    <svg class="w-5 h-5 text-orange-600 dark:text-orange-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-orange-700 dark:text-orange-300">
                            {{ $changedSkus->count() }} SKU Changed
                        </p>
                        <p class="text-xs text-orange-600 dark:text-orange-400 mt-1">
                            Beberapa SKU telah diubah dari SKU asli (deprecated atau duplicate). Detail perubahan ada di kolom SKU di tabel.
                        </p>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
