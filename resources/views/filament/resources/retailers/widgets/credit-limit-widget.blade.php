<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-credit-card class="w-5 h-5 text-primary-500" />
                Credit Limit per Principal
            </div>
        </x-slot>

        @php
            $creditData = $this->getCreditData();
            $summary = $this->getTotalSummary();
        @endphp

        @if(count($creditData) > 0)
            {{-- Summary Cards --}}
            <div class="grid grid-cols-4 gap-4 mb-6">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Limit</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white">
                        Rp {{ number_format($summary['total_limit'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Outstanding</div>
                    <div class="text-lg font-bold text-warning-600 dark:text-warning-400">
                        Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Sisa Limit</div>
                    <div class="text-lg font-bold {{ $summary['total_remaining'] >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }}">
                        Rp {{ number_format($summary['total_remaining'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Avg Utilization</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ $summary['avg_utilization'] }}%
                    </div>
                </div>
            </div>

            {{-- Credit Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Principal</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Credit Limit</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Outstanding</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Sisa</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Utilization</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($creditData as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="py-3 px-4">
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $row['principal'] }}</span>
                                </td>
                                <td class="py-3 px-4 text-right text-gray-600 dark:text-gray-300">
                                    Rp {{ number_format($row['credit_limit'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right text-warning-600 dark:text-warning-400">
                                    Rp {{ number_format($row['outstanding'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right {{ $row['remaining'] >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }}">
                                    Rp {{ number_format($row['remaining'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <div class="w-20 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                            <div class="h-2 rounded-full {{ match(true) {
                                                $row['utilization'] >= 90 => 'bg-danger-500',
                                                $row['utilization'] >= 75 => 'bg-warning-500',
                                                $row['utilization'] >= 50 => 'bg-info-500',
                                                default => 'bg-success-500'
                                            } }}" style="width: {{ min($row['utilization'], 100) }}%"></div>
                                        </div>
                                        <span class="text-xs text-gray-500 dark:text-gray-400 w-10">{{ $row['utilization'] }}%</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <x-filament::badge :color="$row['status']['color']" size="sm">
                                        {{ $row['status']['label'] }}
                                    </x-filament::badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-8">
                <x-heroicon-o-credit-card class="w-12 h-12 mx-auto text-gray-400" />
                <p class="mt-2 text-gray-500 dark:text-gray-400">
                    Customer ini tidak memiliki data credit limit dari principal manapun.
                </p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
