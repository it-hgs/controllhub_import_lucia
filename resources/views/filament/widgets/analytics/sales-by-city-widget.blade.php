<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Sales by Kota
        </x-slot>

        @if (count($this->cities) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Kota</th>
                            <th class="text-center py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Cust</th>
                            <th class="text-center py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Orders</th>
                            <th class="text-right py-2 px-1 font-medium text-gray-600 dark:text-gray-400">Total Sales</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($this->cities as $city)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="py-2 px-1">
                                    {{ $city->city }}
                                </td>
                                <td class="py-2 px-1 text-center">
                                    {{ number_format($city->customer_count) }}
                                </td>
                                <td class="py-2 px-1 text-center">
                                    <x-filament::badge color="info">
                                        {{ number_format($city->order_count) }}
                                    </x-filament::badge>
                                </td>
                                <td class="py-2 px-1 text-right font-medium">
                                    Rp {{ number_format($city->total_sales, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-6 text-gray-500 dark:text-gray-400">
                <x-heroicon-o-map-pin class="w-12 h-12 mx-auto mb-2 opacity-50" />
                <p>Tidak ada data kota</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
