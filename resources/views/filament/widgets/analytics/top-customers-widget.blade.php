<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Top 10 Customer by Sales
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400">Customer</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-600 dark:text-gray-400">Orders</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-400">Total Sales</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->customers as $customer)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-3 py-2">
                                <div class="font-medium text-gray-900 dark:text-gray-100 truncate max-w-[180px]" title="{{ $customer->business_name }}">
                                    {{ Str::limit($customer->business_name, 25) }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $customer->city ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-info-100 text-info-700 dark:bg-info-500/20 dark:text-info-400">
                                    {{ number_format($customer->order_count) }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right font-medium text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($customer->total_sales, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-chart-bar class="w-8 h-8 mx-auto mb-2 text-gray-400" />
                                Tidak ada data customer
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
