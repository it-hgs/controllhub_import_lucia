<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-shopping-cart class="w-5 h-5 text-primary-500" />
                Riwayat Sales Order
            </div>
        </x-slot>

        @php
            $history = $this->salesHistory;
        @endphp

        @if ($history->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">No. SO</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tanggal</th>
                            <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Items</th>
                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($history as $order)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-3 py-2">
                                    <span class="font-mono font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $order->so_number ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-gray-600 dark:text-gray-300">
                                    {{ $order->so_date ? \Carbon\Carbon::parse($order->so_date)->format('d M Y') : '-' }}
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <x-filament::badge color="info">
                                        {{ number_format($order->item_count ?? 0) }}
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
            </div>

            <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700 text-sm text-gray-500 dark:text-gray-400">
                Menampilkan {{ $history->count() }} SO terakhir
            </div>
        @else
            <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                <x-heroicon-o-shopping-cart class="w-12 h-12 mx-auto mb-2 opacity-50" />
                <p class="font-medium">Belum ada Sales Order</p>
                <p class="text-sm">Customer ini belum memiliki riwayat sales order.</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
