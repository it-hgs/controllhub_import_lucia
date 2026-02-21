<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center justify-between">
                <span>Top 10 Customer</span>
                <span class="text-xs font-normal text-gray-500 dark:text-gray-400">
                    {{ $this->getFilterLabel() }}
                </span>
            </div>
        </x-slot>

        <div class="relative">
            {{-- Loading Overlay --}}
            <div wire:loading class="absolute inset-0 bg-white/50 dark:bg-gray-900/50 z-10 flex items-center justify-center">
                <div class="flex items-center gap-2 bg-white dark:bg-gray-800 px-4 py-2 rounded-lg shadow-lg">
                    <svg class="w-5 h-5 text-primary-500 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Loading...</span>
                </div>
            </div>

            <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400">Customer</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400">Top Products</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-600 dark:text-gray-400">Inv</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-400">Total Sales</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-600 dark:text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->customers as $customer)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-3 py-2">
                                <div class="font-medium text-gray-900 dark:text-gray-100 truncate max-w-40" title="{{ $customer->business_name }}">
                                    {{ Str::limit($customer->business_name, 20) }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $customer->city ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2">
                                @if(!empty($customer->top_products))
                                    <div class="space-y-0.5">
                                        @foreach($customer->top_products as $product)
                                            <div class="text-xs text-gray-600 dark:text-gray-400 truncate max-w-[180px]" title="{{ $product->product_name }}">
                                                {{ Str::limit($product->product_name, 28) }}
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-info-100 text-info-700 dark:bg-info-500/20 dark:text-info-400">
                                    {{ number_format($customer->invoice_count) }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right font-medium text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($customer->total_sales, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-2 text-center">
                                <button 
                                    type="button"
                                    wire:click="viewCustomerProducts('{{ $customer->code }}', '{{ addslashes($customer->business_name) }}')"
                                    wire:loading.attr="disabled"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium rounded-md border transition-colors disabled:opacity-50
                                        text-gray-700 bg-white border-gray-300 hover:bg-gray-50
                                        dark:text-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:hover:bg-gray-600"
                                >
                                    <x-heroicon-o-eye class="w-3.5 h-3.5" />
                                    View
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-building-storefront class="w-8 h-8 mx-auto mb-2 text-gray-400" />
                                Tidak ada data customer
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>{{-- End relative wrapper --}}
    </x-filament::section>

    {{-- Modal for Customer Products using Alpine.js --}}
    @teleport('body')
        <div
            x-data="{ open: @entangle('showModal') }"
            x-show="open"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
                {{-- Background overlay --}}
                <div 
                    x-show="open"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/75 transition-opacity" 
                    @click="$wire.set('showModal', false)"
                    aria-hidden="true"
                ></div>

                {{-- Modal panel --}}
                <div 
                    x-show="open"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative inline-block overflow-hidden text-left align-bottom transition-all transform bg-white rounded-xl shadow-xl dark:bg-gray-800 sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full"
                >
                    {{-- Header --}}
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100" id="modal-title">
                                    Detail Produk - {{ $selectedCustomer['name'] ?? '' }}
                                </h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Periode: {{ $this->getFilterLabel() }}
                                </p>
                            </div>
                            <button 
                                @click="$wire.set('showModal', false)"
                                class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700"
                            >
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Body --}}
                    <div class="px-6 py-4 max-h-[60vh] overflow-y-auto">
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-gray-900 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-300">No</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-300">SKU</th>
                                        <th class="px-4 py-3 text-left font-medium text-gray-700 dark:text-gray-300">Nama Produk</th>
                                        <th class="px-4 py-3 text-right font-medium text-gray-700 dark:text-gray-300">Total Qty</th>
                                        <th class="px-4 py-3 text-center font-medium text-gray-700 dark:text-gray-300">Inv</th>
                                        <th class="px-4 py-3 text-right font-medium text-gray-700 dark:text-gray-300">Total Value</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @forelse($selectedCustomerProducts as $index => $product)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                            <td class="px-4 py-3 text-gray-900 dark:text-gray-100">
                                                {{ $index + 1 }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="font-mono text-xs text-gray-600 dark:text-gray-400">
                                                    {{ $product['sku'] }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900 dark:text-gray-100">
                                                    {{ $product['product_name'] }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">
                                                {{ number_format($product['total_qty'], 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400">
                                                    {{ number_format($product['invoice_count']) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right font-medium text-emerald-600 dark:text-emerald-400">
                                                Rp {{ number_format($product['total_value'], 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                                Tidak ada data produk
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if(count($selectedCustomerProducts) > 0)
                                    <tfoot class="bg-gray-50 dark:bg-gray-900">
                                        <tr class="font-semibold">
                                            <td colspan="3" class="px-4 py-3 text-gray-900 dark:text-gray-100">
                                                Total ({{ count($selectedCustomerProducts) }} produk)
                                            </td>
                                            <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">
                                                {{ number_format(array_sum(array_column($selectedCustomerProducts, 'total_qty')), 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3"></td>
                                            <td class="px-4 py-3 text-right font-bold text-emerald-600 dark:text-emerald-400">
                                                Rp {{ number_format(array_sum(array_column($selectedCustomerProducts, 'total_value')), 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-900 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex justify-end">
                            <button 
                                @click="$wire.set('showModal', false)"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700 transition-colors"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
</x-filament-widgets::widget>
