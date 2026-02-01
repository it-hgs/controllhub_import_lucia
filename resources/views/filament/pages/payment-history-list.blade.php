<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ($this->paymentSummary as $summary)
                <x-filament::section>
                    <div class="flex items-center justify-between mb-2">
                        <x-filament::badge :color="match($summary->source ?? '') {
                            'Driver' => 'success',
                            'Sales' => 'info',
                            default => 'warning',
                        }">
                            {{ $summary->source ?? 'Direct' }}
                        </x-filament::badge>
                        <span class="text-sm text-gray-500">{{ number_format($summary->payment_count) }} payments</span>
                    </div>
                    <div class="space-y-1">
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-500">Cash:</span>
                            <span class="font-medium text-success-600">Rp {{ number_format($summary->total_cash ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-500">Giro:</span>
                            <span class="font-medium text-info-600">Rp {{ number_format($summary->total_giro ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t dark:border-gray-700">
                            <span class="text-sm font-medium">Total:</span>
                            <span class="font-bold">Rp {{ number_format($summary->total_payment ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </x-filament::section>
            @endforeach
        </div>

        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2">
            <x-filament::button 
                :color="$activeTab === 'all' ? 'primary' : 'gray'"
                wire:click="setTab('all')"
                size="sm"
            >
                Semua
                <x-slot name="badge">{{ number_format($this->tabCounts['all']) }}</x-slot>
            </x-filament::button>
            
            <x-filament::button 
                :color="$activeTab === 'driver' ? 'success' : 'gray'"
                wire:click="setTab('driver')"
                size="sm"
            >
                Driver
                <x-slot name="badge">{{ number_format($this->tabCounts['driver']) }}</x-slot>
            </x-filament::button>
            
            <x-filament::button 
                :color="$activeTab === 'sales' ? 'info' : 'gray'"
                wire:click="setTab('sales')"
                size="sm"
            >
                Sales
                <x-slot name="badge">{{ number_format($this->tabCounts['sales']) }}</x-slot>
            </x-filament::button>
            
            <x-filament::button 
                :color="$activeTab === 'direct' ? 'warning' : 'gray'"
                wire:click="setTab('direct')"
                size="sm"
            >
                Direct/Legacy
                <x-slot name="badge">{{ number_format($this->tabCounts['direct']) }}</x-slot>
            </x-filament::button>
        </div>

        {{-- Search --}}
        <div class="flex items-center gap-4">
            <div class="flex-1 max-w-md">
                <x-filament::input.wrapper>
                    <x-filament::input 
                        type="text" 
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search invoice, retailer code, or name..."
                    />
                </x-filament::input.wrapper>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-sm text-gray-500">Per page:</span>
                <select wire:model.live="perPage" class="text-sm rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        {{-- Table --}}
        <x-filament::section>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">Invoice</th>
                            <th class="px-4 py-3 font-medium">Retailer</th>
                            <th class="px-4 py-3 font-medium">Nama Toko</th>
                            <th class="px-4 py-3 font-medium text-center">Date</th>
                            <th class="px-4 py-3 font-medium text-center">Source</th>
                            <th class="px-4 py-3 font-medium text-center">Type</th>
                            <th class="px-4 py-3 font-medium text-right">Cash</th>
                            <th class="px-4 py-3 font-medium text-right">Giro</th>
                            <th class="px-4 py-3 font-medium text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->payments as $payment)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 font-medium">{{ $payment->inv_invoice_number }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ url('/admin/ar-customer-detail/' . $payment->inv_retailer_code) }}"
                                       class="text-primary-600 hover:underline">
                                        {{ $payment->inv_retailer_code }}
                                    </a>
                                </td>
                                <td class="px-4 py-3" title="{{ $payment->business_name }}">
                                    {{ \Illuminate\Support\Str::limit($payment->business_name, 25) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    {{ $payment->inv_invoice_date ? \Carbon\Carbon::parse($payment->inv_invoice_date)->format('d M Y') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-filament::badge :color="match($payment->invsales_from ?? '') {
                                        'Driver' => 'success',
                                        'Sales' => 'info',
                                        default => 'warning',
                                    }">
                                        {{ $payment->invsales_from ?? 'Direct' }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-filament::badge color="gray">
                                        {{ $payment->inv_type ?? '-' }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-3 text-right text-success-600">
                                    Rp {{ number_format($payment->value_faktur_cash ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right text-info-600">
                                    Rp {{ number_format($payment->inv_value_giro ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold">
                                    Rp {{ number_format($payment->total_payment ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                    No payments found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-4">
                {{ $this->payments->links() }}
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
