<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Summary by Unit Bisnis --}}
        @php
            $bisnisSummary = $this->getBisnisSummary();
            $availableBisnis = $this->getAvailableBisnis();
            $productName = $bisnisSummary->first()?->product_name ?? $product?->name ?? '-';
        @endphp
        
        {{-- Header Info --}}
        <x-filament::section>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                {{-- SKU Info --}}
                <div class="bg-gradient-to-br from-primary-50 to-primary-100 dark:from-primary-900/20 dark:to-primary-800/20 rounded-xl p-4">
                    <div class="text-sm font-medium text-primary-600 dark:text-primary-400 mb-1">SKU Code</div>
                    <div class="text-xl font-bold text-gray-900 dark:text-white font-mono">{{ $sku }}</div>
                </div>
                
                {{-- Product Name --}}
                <div class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800/50 dark:to-gray-700/50 rounded-xl p-4">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Nama Produk</div>
                    <div class="text-lg font-semibold text-gray-900 dark:text-white truncate" title="{{ $productName }}">
                        {{ $productName }}
                    </div>
                </div>
                
                {{-- Area --}}
                <div class="bg-gradient-to-br from-info-50 to-info-100 dark:from-info-900/20 dark:to-info-800/20 rounded-xl p-4">
                    <div class="text-sm font-medium text-info-600 dark:text-info-400 mb-1">Area</div>
                    <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ $this->getAreaName() }}</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $area }}</div>
                </div>
                
                {{-- Total Stock --}}
                <div class="bg-gradient-to-br from-success-50 to-success-100 dark:from-success-900/20 dark:to-success-800/20 rounded-xl p-4">
                    <div class="text-sm font-medium text-success-600 dark:text-success-400 mb-1">Total Stock</div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($this->getTotalStock(), 0, ',', '.') }}</div>
                </div>
            </div>
        </x-filament::section>
        
        {{-- Filter Section --}}
        <x-filament::section>
            <div class="flex flex-wrap items-end gap-4">
                <div class="w-full max-w-xs">
                    {{ $this->form }}
                </div>
                @if($selectedBisnis)
                    <x-filament::button 
                        wire:click="resetFilter" 
                        color="gray" 
                        size="sm"
                        icon="heroicon-o-x-mark"
                    >
                        Reset
                    </x-filament::button>
                @endif
            </div>
        </x-filament::section>
        
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-building-office class="w-5 h-5 text-gray-400" />
                    Ringkasan per Unit Bisnis
                </div>
            </x-slot>
            
            @if($bisnisSummary->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($bisnisSummary as $bisnis)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Unit Bisnis</div>
                                    <div class="text-lg font-bold text-primary-600 dark:text-primary-400">{{ $bisnis->bisnis_code }}</div>
                                    @if($bisnis->product_name)
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate" title="{{ $bisnis->product_name }}">{{ $bisnis->product_name }}</div>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($bisnis->total_stock, 0, ',', '.') }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $bisnis->rack_count }} rak</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                    <x-heroicon-o-archive-box-x-mark class="w-12 h-12 mx-auto mb-2 opacity-50" />
                    <p>Tidak ada data unit bisnis</p>
                </div>
            @endif
        </x-filament::section>
        
        {{-- Detail per Rack --}}
        @php
            $rackData = $this->getRackStockData();
            $groupedByBisnis = $rackData->groupBy('bisnis_code');
        @endphp
        
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-queue-list class="w-5 h-5 text-gray-400" />
                        Detail Stock per Rack
                    </div>
                    <x-filament::badge color="info">
                        Total: {{ $rackData->count() }} rak
                    </x-filament::badge>
                </div>
            </x-slot>
            
            @if($rackData->count() > 0)
                @foreach($groupedByBisnis as $bisnisCode => $racks)
                    <div class="mb-6 last:mb-0">
                        {{-- Bisnis Header --}}
                        <div class="flex items-center justify-between bg-gray-100 dark:bg-gray-800 rounded-t-lg px-4 py-3">
                            <div class="flex items-center gap-3">
                                <x-heroicon-o-building-storefront class="w-5 h-5 text-primary-500" />
                                <div>
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $bisnisCode }}</span>
                                    @if($racks->first()->product_name)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $racks->first()->product_name }}</div>
                                    @endif
                                </div>
                                <x-filament::badge color="gray" size="sm">
                                    {{ $racks->count() }} rak
                                </x-filament::badge>
                            </div>
                            <div class="text-lg font-bold text-success-600 dark:text-success-400">
                                {{ number_format($racks->sum('stock'), 0, ',', '.') }}
                            </div>
                        </div>
                        
                        {{-- Rack Table --}}
                        <div class="overflow-x-auto border border-t-0 border-gray-200 dark:border-gray-700 rounded-b-lg">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-gray-800/50">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Kode Rack</th>
                                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Stock</th>
                                        <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Exp Date In</th>
                                        <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Last Update</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($racks as $rack)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                                            <td class="px-4 py-3">
                                                <span class="font-mono text-gray-900 dark:text-white">{{ $rack->rack_code }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <span class="font-bold text-gray-900 dark:text-white">{{ number_format($rack->stock, 0, ',', '.') }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {{ $rack->exp_date_in ? \Carbon\Carbon::parse($rack->exp_date_in)->format('d/m/Y') : '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {{ $rack->last_updated ? \Carbon\Carbon::parse($rack->last_updated)->format('d/m/Y H:i') : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                    <x-heroicon-o-archive-box-x-mark class="w-12 h-12 mx-auto mb-2 opacity-50" />
                    <p>Tidak ada data stock per rack</p>
                </div>
            @endif
        </x-filament::section>
        
        {{-- Navigation --}}
        <div class="flex justify-between">
            <x-filament::button
                tag="a"
                href="{{ route('filament.admin.pages.stock-detail', ['sku' => $sku, 'area' => $area]) }}"
                color="gray"
                icon="heroicon-o-arrow-left"
            >
                Kembali ke Detail Alur Stock
            </x-filament::button>
            
            <x-filament::button
                tag="a"
                href="{{ route('filament.admin.pages.stock-realtime') }}"
                color="gray"
                icon="heroicon-o-arrow-uturn-left"
            >
                Kembali ke Stock Realtime
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
