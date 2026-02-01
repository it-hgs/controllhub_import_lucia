<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Customer Info --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-user class="w-5 h-5" />
                    Customer Information
                </div>
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Retailer Code</p>
                    <p class="font-semibold">{{ $record }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Business Name</p>
                    <p class="font-semibold">{{ $this->customerInfo?->business_name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Store Type</p>
                    <x-filament::badge :color="match($this->customerInfo?->sales_attribute ?? '') {
                        'Credit' => 'danger',
                        'Cash' => 'success',
                        default => 'gray',
                    }">
                        {{ $this->customerInfo?->sales_attribute ?? 'Unknown' }}
                    </x-filament::badge>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Credit Limit</p>
                    <p class="font-semibold">Rp {{ number_format($this->customerInfo?->credit_limit ?? 0, 0, ',', '.') }}</p>
                </div>
            </div>
        </x-filament::section>

        {{-- AR Summary --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-banknotes class="w-5 h-5" />
                    Outstanding Summary
                </div>
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Unpaid Invoices</p>
                    <p class="text-2xl font-bold text-primary-600">{{ number_format($this->arSummary?->invoice_count ?? 0) }}</p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Invoice</p>
                    <p class="text-2xl font-bold">Rp {{ number_format($this->arSummary?->total_invoice ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Partial Paid</p>
                    <p class="text-2xl font-bold text-success-600">Rp {{ number_format($this->arSummary?->total_paid ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="bg-danger-50 dark:bg-danger-900/20 rounded-lg p-4">
                    <p class="text-sm text-danger-600 dark:text-danger-400">Outstanding</p>
                    <p class="text-2xl font-bold text-danger-600">Rp {{ number_format($this->arSummary?->outstanding ?? 0, 0, ',', '.') }}</p>
                </div>
            </div>
        </x-filament::section>

        {{-- Payment Summary by Source --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-chart-pie class="w-5 h-5" />
                    Payment Collection Summary
                </div>
            </x-slot>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @forelse ($this->paymentSummary as $payment)
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                        <div class="flex items-center justify-between mb-2">
                            <x-filament::badge :color="match($payment->source) {
                                'Driver' => 'success',
                                'Sales' => 'info',
                                'Other' => 'warning',
                                default => 'gray',
                            }">
                                {{ $payment->source ?: 'Other' }}
                            </x-filament::badge>
                            <span class="text-sm text-gray-500">{{ number_format($payment->payment_count) }} payments</span>
                        </div>
                        <p class="text-xl font-bold">Rp {{ number_format($payment->total_paid ?? 0, 0, ',', '.') }}</p>
                    </div>
                @empty
                    <p class="text-gray-500 col-span-3 text-center py-4">No payment history</p>
                @endforelse
            </div>
        </x-filament::section>

        {{-- Outstanding Invoices --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-document-text class="w-5 h-5" />
                    Outstanding Invoices ({{ count($this->outstandingInvoices) }})
                </div>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left">Invoice Number</th>
                            <th class="px-4 py-2 text-left">Date</th>
                            <th class="px-4 py-2 text-right">Invoice Value</th>
                            <th class="px-4 py-2 text-right">Paid</th>
                            <th class="px-4 py-2 text-right">Outstanding</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->outstandingInvoices as $invoice)
                            <tr class="border-b dark:border-gray-700">
                                <td class="px-4 py-2 font-medium">{{ $invoice->inv_invoice_number }}</td>
                                <td class="px-4 py-2">{{ \Carbon\Carbon::parse($invoice->inv_invoice_date)->format('d M Y') }}</td>
                                <td class="px-4 py-2 text-right">Rp {{ number_format($invoice->inv_value, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-success-600">Rp {{ number_format($invoice->inv_valuepay, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-danger-600 font-bold">Rp {{ number_format($invoice->sisa, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">No outstanding invoices</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        {{-- Payment History --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-clock class="w-5 h-5" />
                    Payment History (Last 50)
                </div>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left">Invoice</th>
                            <th class="px-4 py-2 text-left">Date</th>
                            <th class="px-4 py-2 text-center">Source</th>
                            <th class="px-4 py-2 text-center">Method</th>
                            <th class="px-4 py-2 text-right">Cash</th>
                            <th class="px-4 py-2 text-right">Giro</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->paymentHistory as $payment)
                            <tr class="border-b dark:border-gray-700">
                                <td class="px-4 py-2 font-medium">{{ $payment->inv_invoice_number }}</td>
                                <td class="px-4 py-2">{{ $payment->inv_invoice_date ? \Carbon\Carbon::parse($payment->inv_invoice_date)->format('d M Y') : '-' }}</td>
                                <td class="px-4 py-2 text-center">
                                    <x-filament::badge :color="match($payment->invsales_from ?? '') {
                                        'Driver' => 'success',
                                        'Sales' => 'info',
                                        default => 'gray',
                                    }">
                                        {{ $payment->invsales_from ?? 'NONE' }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-2 text-center">
                                    <x-filament::badge color="gray">
                                        {{ $payment->inv_type ?? '-' }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-2 text-right text-success-600">Rp {{ number_format($payment->value_faktur_cash ?? 0, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-info-600">Rp {{ number_format($payment->inv_value_giro ?? 0, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">No payment history</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
