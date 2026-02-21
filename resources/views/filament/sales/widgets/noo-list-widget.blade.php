<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            New Outlets (3 Bulan Terakhir)
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400">Customer</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-600 dark:text-gray-400">Tgl Pertama</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-400">First Order</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->newOutlets as $outlet)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-3 py-2">
                                <div class="font-medium text-gray-900 dark:text-gray-100 truncate max-w-[180px]" title="{{ $outlet->customer_name }}">
                                    {{ Str::limit($outlet->customer_name, 25) }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $outlet->city ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2 text-center text-xs text-gray-600 dark:text-gray-400">
                                {{ \Carbon\Carbon::parse($outlet->first_date)->format('d M Y') }}
                            </td>
                            <td class="px-3 py-2 text-right font-medium text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format(($outlet->first_value ?? 0) / 1000, 0) }}K
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-building-storefront class="w-8 h-8 mx-auto mb-2 text-gray-400" />
                                Tidak ada outlet baru
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
