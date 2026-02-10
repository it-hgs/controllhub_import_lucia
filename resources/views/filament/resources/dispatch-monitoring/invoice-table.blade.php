@php
    use App\Models\SqlServer\DispatchH;
    
    $dispatchCode = $getState();
    $invoices = DispatchH::where('Dpcth_code_h', $dispatchCode)
        ->orderBy('Dpcth_SO')
        ->get();
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-sm divide-y divide-gray-200 dark:divide-gray-700">
        <thead class="bg-gray-50 dark:bg-gray-800">
            <tr>
                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">#</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Invoice No</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Retailer</th>
                <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Value</th>
                <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Status</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Reason</th>
                <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Delivery Time</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
            @forelse($invoices as $index => $invoice)
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                    <td class="px-4 py-3 text-gray-500">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                        {{ $invoice->Dpcth_SO }}
                    </td>
                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                        {{ $invoice->Dpch_retail }}
                    </td>
                    <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">
                        Rp {{ number_format($invoice->Dpch_value ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        @php
                            $status = strtolower(trim($invoice->Dpch_status ?? ''));
                            $statusColor = match(true) {
                                str_contains($status, 'deliver') => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                                $status === 'close' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                                $status === 'open' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                                $status === 'cancel' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                                $status === 'reschedule' => 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100',
                                default => 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-100',
                            };
                            $statusIcon = match(true) {
                                str_contains($status, 'deliver') => '✅',
                                $status === 'close' => '✅',
                                $status === 'open' => '🟡',
                                $status === 'cancel' => '❌',
                                $status === 'reschedule' => '🔄',
                                default => '❓',
                            };
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusColor }}">
                            {{ $statusIcon }} {{ $invoice->Dpch_status ?? 'Unknown' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                        {{ $invoice->Dpch_Resaon ?: '-' }}
                    </td>
                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                        @if($invoice->driver_delivery_time)
                            {{ \Carbon\Carbon::parse($invoice->driver_delivery_time)->format('d M Y H:i') }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        No invoices found for this dispatch.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($invoices->count() > 0)
        <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700">
            <div class="flex justify-between items-center text-sm">
                <span class="text-gray-500">
                    Total: <strong>{{ $invoices->count() }}</strong> invoices
                </span>
                <span class="text-gray-900 dark:text-gray-100 font-medium">
                    Total Value: <strong>Rp {{ number_format($invoices->sum('Dpch_value'), 0, ',', '.') }}</strong>
                </span>
            </div>
        </div>
    @endif
</div>
