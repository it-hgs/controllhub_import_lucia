<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-users class="w-5 h-5 text-danger-500" />
                Top 10 Customers - Highest Outstanding
            </div>
        </x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800 text-left">
                    <tr>
                        <th class="px-4 py-3 font-medium">Retailer Code</th>
                        <th class="px-4 py-3 font-medium">Nama Toko</th>
                        <th class="px-4 py-3 font-medium text-center">Tipe</th>
                        <th class="px-4 py-3 font-medium text-center">Invoices</th>
                        <th class="px-4 py-3 font-medium text-right">Total Invoice</th>
                        <th class="px-4 py-3 font-medium text-right">Sudah Bayar</th>
                        <th class="px-4 py-3 font-medium text-right">Outstanding</th>
                        <th class="px-4 py-3 font-medium text-right">Credit Limit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($this->topCustomers as $customer)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ url('/admin/ar-customer-detail/' . $customer->inv_retailer_code) }}" 
                                   class="text-primary-600 hover:underline">
                                    {{ $customer->inv_retailer_code }}
                                </a>
                            </td>
                            <td class="px-4 py-3" title="{{ $customer->business_name }}">
                                {{ \Illuminate\Support\Str::limit($customer->business_name, 30) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-filament::badge :color="match($customer->tipe_toko) {
                                    'Credit' => 'danger',
                                    'Cash' => 'success',
                                    'CASH/ TRANSFER' => 'info',
                                    default => 'gray',
                                }">
                                    {{ $customer->tipe_toko }}
                                </x-filament::badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-filament::badge color="gray">
                                    {{ number_format($customer->invoice_count) }}
                                </x-filament::badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                Rp {{ number_format($customer->total_invoice, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right text-success-600">
                                Rp {{ number_format($customer->total_paid, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-danger-600">
                                Rp {{ number_format($customer->outstanding, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                Rp {{ number_format($customer->credit_limit ?? 0, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                No data available
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
