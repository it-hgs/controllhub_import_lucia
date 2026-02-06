<div class="p-4">
    @php
        use App\Models\VendorSalesOrderH;
        use Illuminate\Support\Facades\Auth;
        
        $currentRecord = $getRecord();
        $retailerCode = $currentRecord->retailer_code;
        
        // Get all orders from this retailer (except current one)
        $orders = VendorSalesOrderH::where('user_id', Auth::id())
            ->where('retailer_code', $retailerCode)
            ->where('id', '!=', $currentRecord->id)
            ->with('details')
            ->orderBy('order_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();
        
        $totalOrders = $orders->count();
        $currentOrderIndex = VendorSalesOrderH::where('user_id', Auth::id())
            ->where('retailer_code', $retailerCode)
            ->where('order_date', '<=', $currentRecord->order_date)
            ->where('id', '<=', $currentRecord->id)
            ->count();
    @endphp

    <div class="mb-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-blue-100 dark:bg-blue-800 rounded-lg">
                    <svg class="w-6 h-6 text-blue-600 dark:text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Retailer: {{ $retailerCode }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Ini adalah order ke-<span class="font-semibold text-blue-600 dark:text-blue-400">{{ $currentOrderIndex }}</span> dari total <span class="font-semibold">{{ $totalOrders + 1 }}</span> order
                    </p>
                </div>
            </div>
            <div class="text-right">
                <div class="text-sm text-gray-500 dark:text-gray-400">Total History</div>
                <div class="text-3xl font-bold text-blue-600 dark:text-blue-400">{{ $totalOrders }}</div>
            </div>
        </div>
    </div>

    @if ($totalOrders === 0)
        <div class="text-center p-8 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-900/20">
            <svg class="w-16 h-16 mx-auto mb-3 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <p class="text-lg font-semibold text-gray-700 dark:text-gray-300">Belum ada history pemesanan lain</p>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Ini adalah order pertama dari retailer <span class="font-mono">{{ $retailerCode }}</span></p>
        </div>
    @else
        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            #
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            SO Number
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Tanggal
                        </th>
                        <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Payment
                        </th>
                        <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Items
                        </th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Net Value
                        </th>
                        <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Status
                        </th>
                        <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Validasi
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($orders as $index => $order)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-mono font-medium text-gray-900 dark:text-gray-100">
                                        {{ $order->sales_order_number }}
                                    </span>
                                    <button 
                                        onclick="navigator.clipboard.writeText('{{ $order->sales_order_number }}')"
                                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                                        title="Copy SO Number"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                        </svg>
                                    </button>
                                </div>
                                @if ($order->invoice_number)
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                        Invoice: {{ $order->invoice_number }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                {{ \Carbon\Carbon::parse($order->order_date)->format('d/m/Y') }}
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ \Carbon\Carbon::parse($order->order_date)->diffForHumans() }}
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                @if ($order->terms == 0)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        💵 CASH
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        💳 {{ $order->terms }}d
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                    {{ $order->details->count() }} items
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-right font-semibold text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($order->net_value, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <div class="flex flex-col gap-1">
                                    @if ($order->invoice_status === 'GENERATED')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                            Invoice: {{ $order->invoice_status }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                            Invoice: {{ $order->invoice_status }}
                                        </span>
                                    @endif
                                    
                                    @if ($order->approval_status === 'APPROVED')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                            ✓ Approved
                                        </span>
                                    @elseif ($order->approval_status === 'REJECTED')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                            ✗ Rejected
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                            ⏳ Pending
                                        </span>
                                    @endif
                                    
                                    @if ($order->sync_status === 'SYNCED')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                            ↻ Synced
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <div class="flex justify-center gap-1">
                                    @if ($order->is_retailer_valid === true)
                                        <span class="text-green-600 dark:text-green-400" title="Retailer Valid">✓</span>
                                    @elseif ($order->is_retailer_valid === false)
                                        <span class="text-red-600 dark:text-red-400" title="Retailer Invalid">✗</span>
                                    @else
                                        <span class="text-gray-400" title="Belum divalidasi">?</span>
                                    @endif
                                    
                                    @if ($order->is_sku_valid === true)
                                        <span class="text-green-600 dark:text-green-400" title="SKU Valid">✓</span>
                                    @elseif ($order->is_sku_valid === false)
                                        <span class="text-red-600 dark:text-red-400" title="SKU Invalid">✗</span>
                                    @else
                                        <span class="text-gray-400" title="SKU belum divalidasi">?</span>
                                    @endif
                                    
                                    @if ($order->is_duplicate === true)
                                        <span class="text-orange-600 dark:text-orange-400" title="SO Duplikat">⚠</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Summary Statistics --}}
        @php
            $totalValue = $orders->sum('net_value');
            $cashOrders = $orders->where('terms', 0)->count();
            $creditOrders = $orders->where('terms', '>', 0)->count();
            $approvedOrders = $orders->where('approval_status', 'APPROVED')->count();
            $syncedOrders = $orders->where('sync_status', 'SYNCED')->count();
        @endphp

        <div class="mt-4 grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                <div class="text-xs text-blue-600 dark:text-blue-400 font-medium">Total Value</div>
                <div class="text-lg font-bold text-blue-700 dark:text-blue-300">Rp {{ number_format($totalValue, 0, ',', '.') }}</div>
            </div>
            <div class="p-3 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
                <div class="text-xs text-green-600 dark:text-green-400 font-medium">Cash Orders</div>
                <div class="text-lg font-bold text-green-700 dark:text-green-300">{{ $cashOrders }}</div>
            </div>
            <div class="p-3 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-lg">
                <div class="text-xs text-indigo-600 dark:text-indigo-400 font-medium">Credit Orders</div>
                <div class="text-lg font-bold text-indigo-700 dark:text-indigo-300">{{ $creditOrders }}</div>
            </div>
            <div class="p-3 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-lg">
                <div class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">Approved</div>
                <div class="text-lg font-bold text-emerald-700 dark:text-emerald-300">{{ $approvedOrders }}</div>
            </div>
            <div class="p-3 bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 rounded-lg">
                <div class="text-xs text-purple-600 dark:text-purple-400 font-medium">Synced</div>
                <div class="text-lg font-bold text-purple-700 dark:text-purple-300">{{ $syncedOrders }}</div>
            </div>
        </div>

        @if ($totalOrders > 20)
            <div class="mt-4 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg text-center">
                <p class="text-sm text-amber-700 dark:text-amber-300">
                    ℹ️ Menampilkan 20 order terbaru dari total <strong>{{ $totalOrders }}</strong> order
                </p>
            </div>
        @endif
    @endif
</div>
