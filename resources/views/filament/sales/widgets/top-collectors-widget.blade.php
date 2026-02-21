<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Top 10 Collector (MTD)
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-2 py-2 text-center font-medium text-gray-600 dark:text-gray-400 w-8">#</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-600 dark:text-gray-400">Salesperson</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-600 dark:text-gray-400">Invoice</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-600 dark:text-gray-400">Collected</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->collectors as $index => $collector)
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
                                <div class="font-medium text-gray-900 dark:text-gray-100 truncate max-w-[150px]" title="{{ $collector['sales_name'] }}">
                                    {{ Str::limit($collector['sales_name'], 20) }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $collector['sales_code'] }}</div>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400">
                                    {{ number_format($collector['invoice_count']) }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right font-medium text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($collector['total_collected'] / 1000000, 1) }} Jt
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-banknotes class="w-8 h-8 mx-auto mb-2 text-gray-400" />
                                Tidak ada data collection
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
