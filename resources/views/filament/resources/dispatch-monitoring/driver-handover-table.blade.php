@php
    use App\Models\SqlServer\InvoiceDriverH;
    use App\Models\SqlServer\InvoiceDriverD;
    
    $dispatchCode = $getState();
    
    // Get driver handover details for this dispatch
    $handovers = InvoiceDriverD::where('inv_Dpcthcodeh', $dispatchCode)
        ->orderBy('inv_invoice_number')
        ->get();
    
    // Get summary from header
    $header = InvoiceDriverH::where('inv_Dpcthcodeh', $dispatchCode)->first();
    
    // Calculate status summary
    $statusSummary = $handovers->groupBy('inv_status_pengiriman')
        ->map(fn($items) => $items->count());
@endphp

<div class="space-y-4">
    {{-- Summary Cards --}}
    @if($header)
    <div class="grid grid-cols-4 gap-4 mb-4">
        <div class="bg-blue-50 dark:bg-blue-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $handovers->count() }}</div>
            <div class="text-sm text-blue-500 dark:text-blue-300">Total Invoice</div>
        </div>
        <div class="bg-green-50 dark:bg-green-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-green-600 dark:text-green-400">
                Rp {{ number_format($header->inv_totalbayar ?? 0, 0, ',', '.') }}
            </div>
            <div class="text-sm text-green-500 dark:text-green-300">Total Dibayar</div>
        </div>
        <div class="bg-orange-50 dark:bg-orange-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-orange-600 dark:text-orange-400">
                Rp {{ number_format($header->inv_totalsisa ?? 0, 0, ',', '.') }}
            </div>
            <div class="text-sm text-orange-500 dark:text-orange-300">Sisa Bayar</div>
        </div>
        <div class="bg-purple-50 dark:bg-purple-900/30 rounded-lg p-4 text-center">
            @php
                $payStatus = match($header->inv_statuspay) {
                    '02' => ['label' => 'Lunas', 'color' => 'green'],
                    '01' => ['label' => 'Partial', 'color' => 'orange'],
                    default => ['label' => 'Belum Bayar', 'color' => 'red'],
                };
            @endphp
            <div class="text-2xl font-bold text-{{ $payStatus['color'] }}-600 dark:text-{{ $payStatus['color'] }}-400">
                {{ $payStatus['label'] }}
            </div>
            <div class="text-sm text-purple-500 dark:text-purple-300">Status Bayar</div>
        </div>
    </div>
    @endif

    {{-- Status Summary --}}
    @if($statusSummary->count() > 0)
    <div class="flex gap-2 flex-wrap mb-4">
        @foreach($statusSummary as $status => $count)
            @php
                $statusLower = strtolower(trim($status ?? ''));
                $badgeColor = match(true) {
                    str_contains($statusLower, 'deliver') => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                    $statusLower === 'cancel' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                    $statusLower === 'reschedule' => 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100',
                    $statusLower === 'partial' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100',
                };
                $icon = match(true) {
                    str_contains($statusLower, 'deliver') => '✅',
                    $statusLower === 'cancel' => '❌',
                    $statusLower === 'reschedule' => '🔄',
                    $statusLower === 'partial' => '🟡',
                    default => '📦',
                };
            @endphp
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $badgeColor }}">
                {{ $icon }} {{ $status ?: 'Unknown' }}: {{ $count }}
            </span>
        @endforeach
    </div>
    @endif

    {{-- Detail Table --}}
    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-sm divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">#</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Invoice No</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">SO Number</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Retailer</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Nilai Invoice</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Dibayar</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Sisa</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Status Kirim</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Status Bayar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($handovers as $index => $item)
                    @php
                        $deliveryStatus = strtolower(trim($item->inv_status_pengiriman ?? ''));
                        $deliveryColor = match(true) {
                            str_contains($deliveryStatus, 'deliver') => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                            $deliveryStatus === 'cancel' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                            $deliveryStatus === 'reschedule' => 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100',
                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100',
                        };
                        $deliveryIcon = match(true) {
                            str_contains($deliveryStatus, 'deliver') => '✅',
                            $deliveryStatus === 'cancel' => '❌',
                            $deliveryStatus === 'reschedule' => '🔄',
                            default => '📦',
                        };

                        $payStatus = match($item->inv_statuspay) {
                            '02' => ['label' => 'Lunas', 'color' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100', 'icon' => '💰'],
                            '01' => ['label' => 'Partial', 'color' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100', 'icon' => '💵'],
                            default => ['label' => 'Belum', 'color' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100', 'icon' => '⏳'],
                        };
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-4 py-3 text-gray-500">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                            {{ $item->inv_invoice_number ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            {{ $item->inv_sales_order_number ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            {{ $item->inv_retailer_code ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">
                            Rp {{ number_format($item->inv_value ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-green-600 dark:text-green-400">
                            Rp {{ number_format($item->inv_valuepay ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right text-orange-600 dark:text-orange-400">
                            Rp {{ number_format($item->inv_value_sisa ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $deliveryColor }}">
                                {{ $deliveryIcon }} {{ $item->inv_status_pengiriman ?: 'Unknown' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $payStatus['color'] }}">
                                {{ $payStatus['icon'] }} {{ $payStatus['label'] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <span>Belum ada data serah terima driver untuk dispatch ini.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($handovers->count() > 0)
            <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center text-sm">
                    <span class="text-gray-500">
                        Total: <strong>{{ $handovers->count() }}</strong> invoice
                    </span>
                    <div class="flex gap-6">
                        <span class="text-gray-700 dark:text-gray-300">
                            Nilai: <strong>Rp {{ number_format($handovers->sum('inv_value'), 0, ',', '.') }}</strong>
                        </span>
                        <span class="text-green-600 dark:text-green-400">
                            Dibayar: <strong>Rp {{ number_format($handovers->sum('inv_valuepay'), 0, ',', '.') }}</strong>
                        </span>
                        <span class="text-orange-600 dark:text-orange-400">
                            Sisa: <strong>Rp {{ number_format($handovers->sum('inv_value_sisa'), 0, ',', '.') }}</strong>
                        </span>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
