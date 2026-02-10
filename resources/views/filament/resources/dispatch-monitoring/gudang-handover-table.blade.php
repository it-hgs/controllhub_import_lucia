@php
    use App\Models\SqlServer\DispatchH;
    use App\Models\SqlServer\InvoiceDriverD;
    
    $dispatchCode = $getState();
    
    // Get invoices that were cancelled or rescheduled (barang harus dikembalikan ke gudang)
    $returItems = InvoiceDriverD::where('inv_Dpcthcodeh', $dispatchCode)
        ->where(function($query) {
            $query->where('inv_status_pengiriman', 'LIKE', '%Cancel%')
                  ->orWhere('inv_status_pengiriman', 'LIKE', '%Reschedule%')
                  ->orWhere('inv_status_pengiriman', 'LIKE', '%Retur%')
                  ->orWhere('inv_status_pengiriman', 'LIKE', '%Batal%')
                  ->orWhere('inv_status_pengiriman', 'LIKE', '%Tolak%');
        })
        ->orderBy('inv_invoice_number')
        ->get();
    
    // Also get from dispatch_h for more detail
    $dispatchItems = DispatchH::where('Dpcth_code_h', $dispatchCode)
        ->where(function($query) {
            $query->where('Dpch_status', 'Cancel')
                  ->orWhere('Dpch_status', 'LIKE', '%Reschedule%')
                  ->orWhere('Dpch_status', 'LIKE', '%Retur%')
                  ->orWhere('Dpch_status', 'LIKE', '%Batal%')
                  ->orWhere('Dpch_status', 'LIKE', '%Tolak%');
        })
        ->orderBy('Dpcth_SO')
        ->get();
    
    // Combine both sources
    $allReturItems = collect();
    
    foreach ($dispatchItems as $item) {
        $allReturItems->push([
            'source' => 'dispatch',
            'invoice_number' => $item->Dpcth_SO,
            'retailer' => $item->Dpch_retail,
            'value' => $item->Dpch_value,
            'status' => $item->Dpch_status,
            'reason' => $item->Dpch_Resaon,
        ]);
    }
    
    // Add from driver if not already exists
    foreach ($returItems as $item) {
        $exists = $allReturItems->where('invoice_number', $item->inv_invoice_number)->first();
        if (!$exists) {
            $allReturItems->push([
                'source' => 'driver',
                'invoice_number' => $item->inv_invoice_number,
                'retailer' => $item->inv_retailer_code,
                'value' => $item->inv_value,
                'status' => $item->inv_status_pengiriman,
                'reason' => $item->inv_remarks ?? '-',
            ]);
        }
    }
    
    // Group by status
    $statusSummary = $allReturItems->groupBy('status')
        ->map(fn($items) => [
            'count' => $items->count(),
            'total' => $items->sum('value'),
        ]);
    
    $totalValue = $allReturItems->sum('value');
@endphp

<div class="space-y-4">
    {{-- Summary Cards --}}
    <div class="grid grid-cols-3 gap-4 mb-4">
        <div class="bg-red-50 dark:bg-red-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-red-600 dark:text-red-400">{{ $allReturItems->count() }}</div>
            <div class="text-sm text-red-500 dark:text-red-300">Invoice Tidak Terkirim</div>
        </div>
        <div class="bg-orange-50 dark:bg-orange-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-orange-600 dark:text-orange-400">
                Rp {{ number_format($totalValue, 0, ',', '.') }}
            </div>
            <div class="text-sm text-orange-500 dark:text-orange-300">Nilai Barang Kembali</div>
        </div>
        <div class="bg-blue-50 dark:bg-blue-900/30 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">
                @if($allReturItems->count() > 0)
                    📦 Perlu Serah Terima
                @else
                    ✅ Tidak Ada Retur
                @endif
            </div>
            <div class="text-sm text-blue-500 dark:text-blue-300">Status Gudang</div>
        </div>
    </div>

    {{-- Status Summary Badges --}}
    @if($statusSummary->count() > 0)
    <div class="flex gap-2 flex-wrap mb-4">
        @foreach($statusSummary as $status => $data)
            @php
                $statusLower = strtolower($status ?? '');
                $badgeColor = match(true) {
                    str_contains($statusLower, 'cancel') || str_contains($statusLower, 'batal') => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                    str_contains($statusLower, 'reschedule') => 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100',
                    str_contains($statusLower, 'retur') => 'bg-purple-100 text-purple-800 dark:bg-purple-800 dark:text-purple-100',
                    str_contains($statusLower, 'tolak') => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100',
                };
                $icon = match(true) {
                    str_contains($statusLower, 'cancel') || str_contains($statusLower, 'batal') => '❌',
                    str_contains($statusLower, 'reschedule') => '🔄',
                    str_contains($statusLower, 'retur') => '↩️',
                    str_contains($statusLower, 'tolak') => '🚫',
                    default => '📦',
                };
            @endphp
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $badgeColor }}">
                {{ $icon }} {{ $status ?: 'Unknown' }}: {{ $data['count'] }} (Rp {{ number_format($data['total'], 0, ',', '.') }})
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
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Retailer</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Nilai Barang</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Status</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($allReturItems as $index => $item)
                    @php
                        $statusLower = strtolower($item['status'] ?? '');
                        $statusColor = match(true) {
                            str_contains($statusLower, 'cancel') || str_contains($statusLower, 'batal') => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                            str_contains($statusLower, 'reschedule') => 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100',
                            str_contains($statusLower, 'retur') => 'bg-purple-100 text-purple-800 dark:bg-purple-800 dark:text-purple-100',
                            str_contains($statusLower, 'tolak') => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100',
                        };
                        $statusIcon = match(true) {
                            str_contains($statusLower, 'cancel') || str_contains($statusLower, 'batal') => '❌',
                            str_contains($statusLower, 'reschedule') => '🔄',
                            str_contains($statusLower, 'retur') => '↩️',
                            str_contains($statusLower, 'tolak') => '🚫',
                            default => '📦',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-4 py-3 text-gray-500">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                            {{ $item['invoice_number'] ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            {{ $item['retailer'] ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">
                            Rp {{ number_format($item['value'] ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusColor }}">
                                {{ $statusIcon }} {{ $item['status'] ?: 'Unknown' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                            {{ $item['reason'] ?: '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-green-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="text-green-600 font-medium">Semua barang terkirim dengan baik!</span>
                                <span class="text-xs text-gray-400 mt-1">Tidak ada barang yang perlu dikembalikan ke gudang.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($allReturItems->count() > 0)
            <div class="px-4 py-3 bg-red-50 dark:bg-red-900/30 border-t border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center text-sm">
                    <span class="text-red-600 dark:text-red-400">
                        ⚠️ <strong>{{ $allReturItems->count() }}</strong> invoice perlu serah terima ke gudang
                    </span>
                    <span class="text-red-700 dark:text-red-300 font-medium">
                        Total Nilai Barang: <strong>Rp {{ number_format($totalValue, 0, ',', '.') }}</strong>
                    </span>
                </div>
            </div>
        @endif
    </div>
</div>
