<x-filament-widgets::widget>
    @php
        $data = $this->getExtraCallData();
        $extraCalls = $data['extraCalls'];
        $summary = $data['summary'];
        $period = $data['period'];
    @endphp

    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-phone-arrow-up-right class="w-5 h-5 text-warning-500" />
                <span>Extra Call Performance - {{ $period }}</span>
            </div>
        </x-slot>

        <x-slot name="description">
            <span class="text-sm text-gray-500 dark:text-gray-400">
                Kunjungan di luar jadwal PJP yang menghasilkan order
            </span>
        </x-slot>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-warning-50 dark:bg-warning-900/20 rounded-lg p-4">
                <div class="text-sm text-warning-600 dark:text-warning-400">Total EC Invoices</div>
                <div class="text-2xl font-bold text-warning-700 dark:text-warning-300">
                    {{ number_format($summary['total_invoices']) }}
                </div>
            </div>
            <div class="bg-info-50 dark:bg-info-900/20 rounded-lg p-4">
                <div class="text-sm text-info-600 dark:text-info-400">EC Customers</div>
                <div class="text-2xl font-bold text-info-700 dark:text-info-300">
                    {{ number_format($summary['unique_customers']) }}
                </div>
            </div>
            <div class="bg-success-50 dark:bg-success-900/20 rounded-lg p-4">
                <div class="text-sm text-success-600 dark:text-success-400">EC Value</div>
                <div class="text-2xl font-bold text-success-700 dark:text-success-300">
                    Rp {{ number_format($summary['total_value'] / 1000000, 1) }} JT
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-2 font-medium text-gray-600 dark:text-gray-400">Customer</th>
                        <th class="text-left py-3 px-2 font-medium text-gray-600 dark:text-gray-400">City</th>
                        <th class="text-center py-3 px-2 font-medium text-gray-600 dark:text-gray-400">Invoice</th>
                        <th class="text-right py-3 px-2 font-medium text-gray-600 dark:text-gray-400">Total Value</th>
                        <th class="text-center py-3 px-2 font-medium text-gray-600 dark:text-gray-400">Last Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($extraCalls as $call)
                        <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-3 px-2">
                                <div class="font-medium text-gray-900 dark:text-gray-100">
                                    {{ $call->customer_name }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $call->customer_code }}</div>
                            </td>
                            <td class="py-3 px-2 text-gray-600 dark:text-gray-400">
                                {{ $call->city ?? '-' }}
                            </td>
                            <td class="py-3 px-2 text-center">
                                <span class="inline-flex items-center justify-center px-2 py-1 text-xs font-medium rounded-full bg-warning-100 text-warning-700 dark:bg-warning-900/30 dark:text-warning-400">
                                    {{ $call->invoice_count }}x
                                </span>
                            </td>
                            <td class="py-3 px-2 text-right font-medium text-gray-900 dark:text-gray-100">
                                Rp {{ number_format($call->total_value / 1000000, 1) }} JT
                            </td>
                            <td class="py-3 px-2 text-center text-gray-500 dark:text-gray-400">
                                {{ \Carbon\Carbon::parse($call->last_date)->format('d M') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-phone-x-mark class="w-8 h-8 mx-auto mb-2 opacity-50" />
                                <p>Belum ada extra call bulan ini</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(count($extraCalls) >= 15)
            <div class="mt-4 text-center text-sm text-gray-500 dark:text-gray-400">
                Menampilkan 15 extra call dengan value tertinggi
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
