<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Tutorial Link --}}
        <div class="flex justify-end">
            <a href="{{ route('filament.admin.pages.tutorial-import') }}" 
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-info-600 bg-info-50 rounded-lg hover:bg-info-100 dark:bg-info-900/20 dark:text-info-400 dark:hover:bg-info-900/40 transition">
                <x-heroicon-o-academic-cap class="w-5 h-5" />
                Panduan Penggunaan
            </a>
        </div>

        {{-- Filter Section --}}
        <x-filament::section>
            <x-slot name="heading">
                Filter Data
            </x-slot>

            <form wire:submit="filter" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Tanggal Terkirim Dari
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="date"
                                wire:model="date_from"
                            />
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Tanggal Terkirim Sampai
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="date"
                                wire:model="date_to"
                            />
                        </x-filament::input.wrapper>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Status
                        </label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select wire:model="status">
                                <option value="all">Semua Status</option>
                                <option value="draft">Draft</option>
                                <option value="ready">Ready</option>
                                <option value="approved">Approved</option>
                                <option value="sent">Sent</option>
                                <option value="error">Error</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <div class="flex gap-3">
                    <x-filament::button type="submit" icon="heroicon-o-funnel">
                        Filter
                    </x-filament::button>

                    <x-filament::button 
                        type="button" 
                        color="gray" 
                        wire:click="resetFilter"
                        icon="heroicon-o-arrow-path"
                    >
                        Reset
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Summary Section --}}
        @if($hasFiltered)
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-primary-600">{{ $summary['total_so'] }}</div>
                    <div class="text-sm text-gray-500">Total SO</div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-success-600">{{ $summary['total_items'] }}</div>
                    <div class="text-sm text-gray-500">Total Items (SKU)</div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-warning-600">Rp {{ number_format($summary['total_value'], 0, ',', '.') }}</div>
                    <div class="text-sm text-gray-500">Total Value</div>
                </div>
            </x-filament::section>

            @if($stagings->isNotEmpty())
            <x-filament::section>
                <div class="text-center">
                    <x-filament::button 
                        wire:click="exportAll" 
                        icon="heroicon-o-archive-box-arrow-down"
                        color="success"
                        class="w-full"
                    >
                        📦 Download ZIP (H + D)
                    </x-filament::button>
                </div>
            </x-filament::section>
            @endif
        </div>
        @endif

        {{-- Preview Header --}}
        @if($stagings->isNotEmpty())
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex justify-between items-center">
                    <span>Preview Header (H) - {{ $stagings->count() }} records</span>
                    <x-filament::button 
                        wire:click="exportHeader" 
                        icon="heroicon-o-arrow-down-tray"
                        size="sm"
                    >
                        Export Header CSV
                    </x-filament::button>
                </div>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 text-left">Site Code</th>
                            <th class="px-3 py-2 text-left">SO Number</th>
                            <th class="px-3 py-2 text-left">Retailer</th>
                            <th class="px-3 py-2 text-left">Date</th>
                            <th class="px-3 py-2 text-right">Line Count</th>
                            <th class="px-3 py-2 text-right">Net Value</th>
                            <th class="px-3 py-2 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($stagings as $staging)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                            <td class="px-3 py-2">{{ $staging->site_code }}</td>
                            <td class="px-3 py-2 font-mono text-xs">{{ $staging->sales_order_number }}</td>
                            <td class="px-3 py-2">
                                <div>{{ $staging->retailer_code }}</div>
                                <div class="text-xs text-gray-500">{{ $staging->business_name }}</div>
                            </td>
                            <td class="px-3 py-2">{{ $staging->header_order_date?->format('d/m/Y') }}</td>
                            <td class="px-3 py-2 text-right">{{ $staging->details->count() }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ number_format($staging->net_value, 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-center">
                                <x-filament::badge :color="match($staging->status) {
                                    'draft' => 'gray',
                                    'ready' => 'info',
                                    'approved' => 'warning',
                                    'sent' => 'success',
                                    'error' => 'danger',
                                    default => 'gray',
                                }">
                                    {{ ucfirst($staging->status) }}
                                </x-filament::badge>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        {{-- Preview Detail --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex justify-between items-center">
                    <span>Preview Detail (D) - {{ $summary['total_items'] }} items</span>
                    <x-filament::button 
                        wire:click="exportDetail" 
                        icon="heroicon-o-arrow-down-tray"
                        size="sm"
                    >
                        Export Detail CSV
                    </x-filament::button>
                </div>
            </x-slot>

            <div class="overflow-x-auto max-h-96">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800 sticky top-0">
                        <tr>
                            <th class="px-3 py-2 text-left">SO Number</th>
                            <th class="px-3 py-2 text-left">Line</th>
                            <th class="px-3 py-2 text-left">SKU</th>
                            <th class="px-3 py-2 text-right">Qty</th>
                            <th class="px-3 py-2 text-left">Unit</th>
                            <th class="px-3 py-2 text-right">Unit Price</th>
                            <th class="px-3 py-2 text-right">Gross</th>
                            <th class="px-3 py-2 text-center">Disc %</th>
                            <th class="px-3 py-2 text-right">Net Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($stagings as $staging)
                            @foreach($staging->details as $detail)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                <td class="px-3 py-2 font-mono text-xs">{{ $staging->sales_order_number }}</td>
                                <td class="px-3 py-2">{{ $detail->line_number }}</td>
                                <td class="px-3 py-2 font-mono">{{ $detail->distributor_stock_keeping_unit }}</td>
                                <td class="px-3 py-2 text-right">{{ $detail->unit_quantity }}</td>
                                <td class="px-3 py-2">{{ $detail->unit ?? 'PC' }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format($detail->unit_price, 3, '.', '') }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format($detail->gross_value, 3, '.', '') }}</td>
                                <td class="px-3 py-2 text-center">{{ $detail->discount_percentage ?: '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format($detail->net_value, 3, '.', '') }}</td>
                            </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
        @endif

        {{-- Empty State --}}
        @if($hasFiltered && $stagings->isEmpty())
        <x-filament::section>
            <div class="text-center py-12">
                <x-heroicon-o-document-magnifying-glass class="w-16 h-16 mx-auto text-gray-400" />
                <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-gray-100">Tidak ada data</h3>
                <p class="mt-2 text-sm text-gray-500">Tidak ada data staging yang ditemukan dengan filter ini.</p>
            </div>
        </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
