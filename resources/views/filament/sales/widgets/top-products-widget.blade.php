<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center justify-between">
                <span>Top 10 Produk</span>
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

            @if (count($this->products) > 0)
                <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="text-left py-2 px-3 font-medium text-gray-600 dark:text-gray-400">Produk</th>
                            <th class="text-center py-2 px-3 font-medium text-gray-600 dark:text-gray-400">Qty</th>
                            <th class="text-right py-2 px-3 font-medium text-gray-600 dark:text-gray-400">Sales</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($this->products as $product)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="py-2 px-3">
                                    <div class="font-medium text-gray-900 dark:text-gray-100 truncate max-w-[180px]" title="{{ $product->product_name }}">
                                        {{ Str::limit($product->product_name, 25) }}
                                    </div>
                                    <div class="text-xs text-gray-500">{{ $product->product_code }}</div>
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400">
                                        {{ number_format($product->total_qty) }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-right font-medium text-emerald-600 dark:text-emerald-400">
                                    Rp {{ number_format($product->total_sales / 1000000, 1) }} Jt
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-6 text-gray-500 dark:text-gray-400">
                <x-heroicon-o-cube class="w-12 h-12 mx-auto mb-2 opacity-50" />
                <p>Tidak ada data produk</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
