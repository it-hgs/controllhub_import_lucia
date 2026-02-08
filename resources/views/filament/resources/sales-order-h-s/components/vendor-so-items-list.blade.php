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
                <p class="text-sm mt-1">Silakan import file detail CSV untuk menambahkan items.</p>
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
                            PPN (11%)
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Total+PPN
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Diskon (Rp)
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Discount %
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Net Value
                        </th>
                        <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Status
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
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-gray-900 dark:text-gray-100">{{ $detail->stock_keeping_unit }}</span>
                                    @if ($detail->is_sku_valid === true)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                            ✓
                                        </span>
                                    @elseif ($detail->is_sku_valid === false)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                            ✗
                                        </span>
                                    @endif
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
                            @php
                                $breakdown = $detail->calculateDiscountBreakdown();
                            @endphp
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-blue-600 dark:text-blue-400">
                                Rp {{ number_format($breakdown['ppn_value'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($breakdown['total_with_ppn'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-orange-600 dark:text-orange-400">
                                Rp {{ number_format($breakdown['discount_value'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right text-orange-500 dark:text-orange-400 font-medium">
                                {{ number_format($breakdown['discount_percentage'], 2) }}%
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-green-600 dark:text-green-400">
                                Rp {{ number_format($detail->line_net_value, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                @if ($detail->is_sku_valid === true)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                        </svg>
                                        Valid
                                    </span>
                                @elseif ($detail->is_sku_valid === false)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                        </svg>
                                        Invalid
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                        </svg>
                                        Pending
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <td colspan="6" class="px-4 py-3 text-right text-sm font-semibold text-gray-700 dark:text-gray-300">
                            Totals:
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-gray-900 dark:text-gray-100">
                            Rp {{ number_format($details->sum('gross_value'), 0, ',', '.') }}
                        </td>
                        @php
                            $totalPPN = 0;
                            $totalWithPPN = 0;
                            $totalDiscount = 0;
                            foreach ($details as $d) {
                                $b = $d->calculateDiscountBreakdown();
                                $totalPPN += $b['ppn_value'];
                                $totalWithPPN += $b['total_with_ppn'];
                                $totalDiscount += $b['discount_value'];
                            }
                        @endphp
                        <td class="px-4 py-3 text-right text-sm font-bold text-blue-600 dark:text-blue-400">
                            Rp {{ number_format($totalPPN, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-gray-900 dark:text-gray-100">
                            Rp {{ number_format($totalWithPPN, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-orange-600 dark:text-orange-400">
                            Rp {{ number_format($totalDiscount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-400">
                            {{ $totalWithPPN > 0 ? number_format(($totalDiscount / $totalWithPPN) * 100, 2) : 0 }}%
                        </td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-green-600 dark:text-green-400">
                            Rp {{ number_format($details->sum('line_net_value'), 0, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @php
            $validCount = $details->where('is_sku_valid', true)->count();
            $invalidCount = $details->where('is_sku_valid', false)->count();
            $pendingCount = $details->where('is_sku_valid', null)->count();
        @endphp

        @if ($invalidCount > 0 || $pendingCount > 0)
            <div class="mt-4 grid grid-cols-3 gap-3">
                <div class="p-3 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
                    <div class="text-xs text-green-600 dark:text-green-400 font-medium">Valid SKU</div>
                    <div class="text-2xl font-bold text-green-700 dark:text-green-300">{{ $validCount }}</div>
                </div>
                <div class="p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                    <div class="text-xs text-red-600 dark:text-red-400 font-medium">Invalid SKU</div>
                    <div class="text-2xl font-bold text-red-700 dark:text-red-300">{{ $invalidCount }}</div>
                </div>
                <div class="p-3 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg">
                    <div class="text-xs text-gray-600 dark:text-gray-400 font-medium">Pending</div>
                    <div class="text-2xl font-bold text-gray-700 dark:text-gray-300">{{ $pendingCount }}</div>
                </div>
            </div>
        @endif

        {{-- Breakdown Summary Cards --}}
        @php
            $totalGross = $details->sum('gross_value');
            $totalPPNCalc = 0;
            $totalWithPPNCalc = 0;
            $totalDiscountCalc = 0;
            foreach ($details as $d) {
                $b = $d->calculateDiscountBreakdown();
                $totalPPNCalc += $b['ppn_value'];
                $totalWithPPNCalc += $b['total_with_ppn'];
                $totalDiscountCalc += $b['discount_value'];
            }
            $totalNet = $details->sum('line_net_value');
            $avgDiscountPct = $totalWithPPNCalc > 0 ? ($totalDiscountCalc / $totalWithPPNCalc) * 100 : 0;
        @endphp

        <div class="mt-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
            <div class="mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Breakdown Perhitungan (PPN 11%)</h3>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg">
                    <div class="text-xs text-gray-600 dark:text-gray-400 font-medium mb-1">Gross Value</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-gray-100">Rp {{ number_format($totalGross, 0, ',', '.') }}</div>
                </div>
                
                <div class="p-3 bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-700 rounded-lg">
                    <div class="text-xs text-blue-600 dark:text-blue-400 font-medium mb-1">PPN (11%)</div>
                    <div class="text-lg font-bold text-blue-700 dark:text-blue-300">Rp {{ number_format($totalPPNCalc, 0, ',', '.') }}</div>
                </div>
                
                <div class="p-3 bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 rounded-lg">
                    <div class="text-xs text-indigo-600 dark:text-indigo-400 font-medium mb-1">Total + PPN</div>
                    <div class="text-lg font-bold text-indigo-700 dark:text-indigo-300">Rp {{ number_format($totalWithPPNCalc, 0, ',', '.') }}</div>
                </div>
                
                <div class="p-3 bg-orange-50 dark:bg-orange-900/30 border border-orange-200 dark:border-orange-700 rounded-lg">
                    <div class="text-xs text-orange-600 dark:text-orange-400 font-medium mb-1">Diskon ({{ number_format($avgDiscountPct, 2) }}%)</div>
                    <div class="text-lg font-bold text-orange-700 dark:text-orange-300">Rp {{ number_format($totalDiscountCalc, 0, ',', '.') }}</div>
                </div>
                
                <div class="p-3 bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-700 rounded-lg">
                    <div class="text-xs text-green-600 dark:text-green-400 font-medium mb-1">Net Value</div>
                    <div class="text-lg font-bold text-green-700 dark:text-green-300">Rp {{ number_format($totalNet, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="mt-3 p-2 bg-white/50 dark:bg-gray-800/50 rounded border border-gray-200 dark:border-gray-700">
                <p class="text-xs text-gray-600 dark:text-gray-400 text-center">
                    <strong>Formula:</strong> Gross = unit_quantity × unit_price → Subtotal = line_net_value ÷ 1.11 → Diskon = Gross - Subtotal → Diskon% = (Diskon ÷ Gross) × 100 → Net Value = Subtotal × 1.11<br>
                    <span class="text-gray-500 dark:text-gray-500 italic">* Diskon dipotong SEBELUM PPN. Net Value = (Gross - Diskon) × 1.11</span>
                </p>
            </div>
        </div>
    @endif
</div>
