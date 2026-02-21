<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center justify-between">
                <span>Top 10 Salesperson</span>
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
                        <th class="px-2 py-2 text-center font-medium text-gray-600 dark:text-gray-400 w-8">#</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400">Salesperson</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-600 dark:text-gray-400">Invoice</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-600 dark:text-gray-400">Customers</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-400">Sales</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->salespersons as $index => $sales)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-2 py-2 text-center">
                                @if($index < 3)
                                    <span class="inline-flex items-center justify-center w-6 h-6 text-xs font-bold rounded-full 
                                        {{ $index === 0 ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/20 dark:text-yellow-400' : '' }}
                                        {{ $index === 1 ? 'bg-gray-200 text-gray-700 dark:bg-gray-500/20 dark:text-gray-300' : '' }}
                                        {{ $index === 2 ? 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400' : '' }}">
                                        {{ $index + 1 }}
                                    </span>
                                @else
                                    <span class="text-gray-500">{{ $index + 1 }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <div class="font-medium text-gray-900 dark:text-gray-100 truncate max-w-[150px]" title="{{ $sales->sales_name }}">
                                    {{ Str::limit($sales->sales_name, 20) }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $sales->sales_code }}</div>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400">
                                    {{ number_format($sales->invoice_count) }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400">
                                    {{ number_format($sales->customer_count) }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right font-medium text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($sales->total_sales / 1000000, 1) }} Jt
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-user-group class="w-8 h-8 mx-auto mb-2 text-gray-400" />
                                Tidak ada data salesperson
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>{{-- End relative wrapper --}}
    </x-filament::section>
</x-filament-widgets::widget>
