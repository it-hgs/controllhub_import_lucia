<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Sales by Salesperson
        </x-slot>

        @if (count($this->salespersons) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Salesperson</th>
                            <th class="text-center py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Cust</th>
                            <th class="text-center py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Orders</th>
                            <th class="text-right py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Total Sales</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($this->salespersons as $sales)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="py-2 px-1">
                                    <button 
                                        type="button"
                                        wire:click="showSalesDetail('{{ $sales->sales_code }}', '{{ addslashes($sales->sales_name) }}')"
                                        class="text-left hover:text-primary-600 dark:hover:text-primary-400 cursor-pointer transition-colors"
                                        title="Klik untuk lihat detail SO - {{ $sales->sales_name }}"
                                    >
                                        <span class="truncate block max-w-[120px] font-medium underline decoration-dotted underline-offset-2">
                                            {{ Str::limit($sales->sales_name, 18) }}
                                        </span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $sales->sales_code }}</span>
                                    </button>
                                </td>
                                <td class="py-2 px-1 text-center">
                                    {{ number_format($sales->customer_count) }}
                                </td>
                                <td class="py-2 px-1 text-center">
                                    <x-filament::badge color="info">
                                        {{ number_format($sales->order_count) }}
                                    </x-filament::badge>
                                </td>
                                <td class="py-2 px-1 text-right font-medium">
                                    Rp {{ number_format($sales->total_sales, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-6 text-gray-500 dark:text-gray-400">
                <x-heroicon-o-user-group class="w-12 h-12 mx-auto mb-2 opacity-50" />
                <p>Tidak ada data salesperson</p>
            </div>
        @endif
    </x-filament::section>

    {{-- Modal Detail Sales --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                {{-- Background overlay --}}
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 dark:bg-gray-900 dark:bg-opacity-75 transition-opacity" 
                     wire:click="closeModal"></div>

                {{-- Modal panel --}}
                <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-6xl sm:w-full mx-4">
                    <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        {{-- Header --}}
                        <div class="flex items-center justify-between mb-4 pb-4 border-b border-gray-200 dark:border-gray-700">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                                    <x-heroicon-o-user-circle class="w-6 h-6 text-primary-500" />
                                    Detail Sales Order
                                </h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                    <span class="font-semibold">{{ $selectedSalesName }}</span> 
                                    <span class="font-mono text-xs bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded">{{ $selectedSalesCode }}</span>
                                </p>
                            </div>
                            <button type="button" wire:click="closeModal" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                                <x-heroicon-o-x-mark class="w-6 h-6" />
                            </button>
                        </div>

                        {{-- Content --}}
                        <div class="max-h-96 overflow-y-auto">
                            @if(count($salesDetail) > 0)
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50 dark:bg-gray-900/50 sticky top-0">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">No. SO</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tanggal</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Retailer</th>
                                            <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Produk</th>
                                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach($salesDetail as $order)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                <td class="px-3 py-2 font-mono font-semibold text-gray-900 dark:text-gray-100">
                                                    {{ $order->so_number ?? '-' }}
                                                </td>
                                                <td class="px-3 py-2 text-gray-600 dark:text-gray-300">
                                                    {{ $order->so_date ? \Carbon\Carbon::parse($order->so_date)->format('d/m/Y') : '-' }}
                                                </td>
                                                <td class="px-3 py-2">
                                                    <div class="font-medium text-gray-900 dark:text-gray-100">
                                                        {{ Str::limit($order->retailer_name ?? '-', 25) }}
                                                    </div>
                                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                                        {{ $order->retailer_code ?? '-' }}
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    <x-filament::badge color="gray">
                                                        {{ number_format($order->product_count ?? 0) }}
                                                    </x-filament::badge>
                                                </td>
                                                <td class="px-3 py-2 text-right font-semibold text-gray-900 dark:text-gray-100">
                                                    @php
                                                        $value = $order->total_value ?? 0;
                                                        if ($value >= 1000000000) {
                                                            $formatted = 'Rp ' . number_format($value / 1000000000, 1, ',', '.') . ' M';
                                                        } elseif ($value >= 1000000) {
                                                            $formatted = 'Rp ' . number_format($value / 1000000, 1, ',', '.') . ' Jt';
                                                        } else {
                                                            $formatted = 'Rp ' . number_format($value, 0, ',', '.');
                                                        }
                                                    @endphp
                                                    {{ $formatted }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                
                                {{-- Summary --}}
                                <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                    <span class="text-sm text-gray-500 dark:text-gray-400">
                                        Menampilkan {{ count($salesDetail) }} SO (90 hari terakhir)
                                    </span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-100">
                                        @php
                                            $totalAll = collect($salesDetail)->sum('total_value');
                                            if ($totalAll >= 1000000000) {
                                                $formattedTotal = 'Total: Rp ' . number_format($totalAll / 1000000000, 1, ',', '.') . ' M';
                                            } elseif ($totalAll >= 1000000) {
                                                $formattedTotal = 'Total: Rp ' . number_format($totalAll / 1000000, 1, ',', '.') . ' Jt';
                                            } else {
                                                $formattedTotal = 'Total: Rp ' . number_format($totalAll, 0, ',', '.');
                                            }
                                        @endphp
                                        {{ $formattedTotal }}
                                    </span>
                                </div>
                            @else
                                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                                    <x-heroicon-o-document-text class="w-12 h-12 mx-auto mb-2 opacity-50" />
                                    <p>Tidak ada data SO untuk salesperson ini</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="bg-gray-50 dark:bg-gray-900/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="button" 
                                wire:click="closeModal"
                                class="w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
