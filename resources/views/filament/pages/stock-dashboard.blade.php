<x-filament-panels::page>
    {{-- Lazy Load Trigger - load data after page renders --}}
    <div 
        x-data="{ loaded: false }" 
        x-init="$nextTick(() => { $wire.loadDashboardData(); loaded = true; })"
    >
    </div>

    {{-- Real-time Data Banner --}}
    <div class="mb-6 p-4 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <x-heroicon-o-bolt class="w-5 h-5 text-blue-500"/>
                <span class="text-blue-700 dark:text-blue-300 font-medium">
                    🔴 Data Real-time dari RCM (SQL Server)
                </span>
            </div>
            <div class="flex items-center space-x-3">
                <span class="text-xs text-gray-400">Cache: 5 menit</span>
                <span class="text-sm text-gray-500">
                    {{ now()->format('Y-m-d H:i:s') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {{-- Total SKU --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900/30">
                    <x-heroicon-o-cube class="w-6 h-6 text-blue-600 dark:text-blue-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total SKU</p>
                    @if($isLoadingStats)
                        <div class="h-8 w-20 bg-gray-200 dark:bg-gray-700 animate-pulse rounded"></div>
                    @else
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_sku'] ?? 0) }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Total Stock --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 dark:bg-green-900/30">
                    <x-heroicon-o-archive-box class="w-6 h-6 text-green-600 dark:text-green-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Stock</p>
                    @if($isLoadingStats)
                        <div class="h-8 w-24 bg-gray-200 dark:bg-gray-700 animate-pulse rounded"></div>
                    @else
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_stock'] ?? 0) }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Low Stock Alert --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-amber-100 dark:bg-amber-900/30">
                    <x-heroicon-o-exclamation-triangle class="w-6 h-6 text-amber-600 dark:text-amber-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Low Stock (&lt;100)</p>
                    @if($isLoadingStats)
                        <div class="h-8 w-16 bg-gray-200 dark:bg-gray-700 animate-pulse rounded"></div>
                    @else
                        <p class="text-2xl font-bold {{ ($stats['low_stock_count'] ?? 0) > 0 ? 'text-amber-600' : 'text-gray-900 dark:text-white' }}">
                            {{ number_format($stats['low_stock_count'] ?? 0) }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Expiring Soon --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-orange-100 dark:bg-orange-900/30">
                    <x-heroicon-o-clock class="w-6 h-6 text-orange-600 dark:text-orange-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Expiring (3 bln)</p>
                    @if($isLoadingStats)
                        <div class="h-8 w-16 bg-gray-200 dark:bg-gray-700 animate-pulse rounded"></div>
                    @else
                        <p class="text-2xl font-bold {{ ($stats['expiring_soon_qty'] ?? 0) > 0 ? 'text-orange-600' : 'text-gray-900 dark:text-white' }}">
                            {{ number_format($stats['expiring_soon_qty'] ?? 0) }}
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Stock per Warehouse --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">📦 Stock per Warehouse</h3>
            <span class="text-xs text-gray-400">Real-time dari RCM</span>
        </div>
        @if($isLoadingWarehouseStock)
        <div class="space-y-3">
            @for($i = 0; $i < 3; $i++)
            <div class="animate-pulse flex items-center space-x-4">
                <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/4"></div>
                <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/6"></div>
                <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-1/6"></div>
                <div class="h-2 bg-gray-200 dark:bg-gray-700 rounded w-1/3"></div>
            </div>
            @endfor
        </div>
        @elseif(count($warehouseStock) > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Warehouse</th>
                        <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">SKU Count</th>
                        <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Total Stock</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Distribution</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $maxStock = collect($warehouseStock)->max('total_stock') ?: 1;
                    @endphp
                    @foreach($warehouseStock as $wh)
                        <tr class="border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="py-3 px-4">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $wh['name'] }}</div>
                            </td>
                            <td class="text-right py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ number_format($wh['product_count']) }}
                            </td>
                            <td class="text-right py-3 px-4 font-semibold text-gray-900 dark:text-white">
                                {{ number_format($wh['total_stock']) }}
                            </td>
                            <td class="py-3 px-4 w-48">
                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: {{ ($wh['total_stock'] / $maxStock) * 100 }}%"></div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="text-center py-8 text-gray-500">
            <x-heroicon-o-archive-box class="w-12 h-12 mx-auto text-gray-400 mb-2"/>
            <p>No warehouse data available</p>
        </div>
        @endif
    </div>

    {{-- Alerts Section --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Low Stock Items --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">⚠️ Low Stock Items</h3>
                <span class="text-xs text-gray-400">Stock &lt; 100</span>
            </div>
            @if(count($lowStockItems) > 0)
                <div class="space-y-3">
                    @foreach($lowStockItems as $item)
                        <div class="flex items-center justify-between p-3 bg-amber-50 dark:bg-amber-900/20 rounded-lg">
                            <div>
                                <div class="font-medium text-gray-900 dark:text-white">{{ $item['sku'] ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ Str::limit($item['product_name'] ?? '', 30) }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold text-amber-600">{{ number_format($item['stock']) }}</div>
                                <div class="text-xs text-gray-500">{{ $item['warehouse'] ?? '' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-gray-500">
                    <x-heroicon-o-check-circle class="w-12 h-12 mx-auto text-green-400 mb-2"/>
                    <p>No low stock items</p>
                </div>
            @endif
        </div>

        {{-- Expiring Stock --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">📅 Expiring Soon</h3>
                <span class="text-xs text-gray-400">Dalam 3 bulan</span>
            </div>
            @if(count($expiringItems) > 0)
                <div class="space-y-3">
                    @foreach($expiringItems as $item)
                        <div class="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                            <div>
                                <div class="font-medium text-gray-900 dark:text-white">{{ $item['sku'] ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ Str::limit($item['product_name'] ?? '', 30) }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold text-orange-600">{{ number_format($item['qty_expiring']) }}</div>
                                <div class="text-xs text-gray-500">
                                    @if($item['earliest_expiry'])
                                        Exp: {{ \Carbon\Carbon::parse($item['earliest_expiry'])->format('d M Y') }}
                                    @else
                                        {{ $item['warehouse'] ?? '' }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-gray-500">
                    <x-heroicon-o-check-circle class="w-12 h-12 mx-auto text-green-400 mb-2"/>
                    <p>No expiring stock</p>
                </div>
            @endif
        </div>
    </div>
    
    {{-- Stock Movement Summary --}}
    @if(count($stockMovements) > 0)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                📊 Stock Movement Summary - {{ $selectedWarehouse }}
            </h3>
            <span class="text-sm text-gray-500">All-time (RCM)</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
            @foreach($stockMovements as $movement)
                <div class="p-4 rounded-lg {{ 
                    match($movement['color']) {
                        'green' => 'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700',
                        'red' => 'bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700',
                        'blue' => 'bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700',
                        'amber' => 'bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700',
                        'purple' => 'bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-700',
                        default => 'bg-gray-50 dark:bg-gray-700/30 border border-gray-200 dark:border-gray-700',
                    }
                }}">
                    <div class="text-sm font-medium mb-2 {{ 
                        match($movement['color']) {
                            'green' => 'text-green-700 dark:text-green-300',
                            'red' => 'text-red-700 dark:text-red-300',
                            'blue' => 'text-blue-700 dark:text-blue-300',
                            'amber' => 'text-amber-700 dark:text-amber-300',
                            'purple' => 'text-purple-700 dark:text-purple-300',
                            default => 'text-gray-700 dark:text-gray-300',
                        }
                    }}">
                        {{ $movement['label'] }}
                    </div>
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ number_format($movement['count']) }}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        @if($movement['total_in'] > 0)
                            In: {{ number_format($movement['total_in']) }}
                        @endif
                        @if($movement['total_out'] > 0)
                            Out: {{ number_format($movement['total_out']) }}
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Stock per SKU with Search --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                📦 Stock per SKU - All TGU Warehouses
            </h3>
            <span class="text-sm text-gray-500">Real-time (RCM)</span>
        </div>
        
        {{-- Search & Filter --}}
        <div class="flex flex-col md:flex-row gap-4 mb-4">
            {{-- Area Filter --}}
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600 dark:text-gray-400">Area:</label>
                <select wire:model.live="selectedArea" class="text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Areas</option>
                    @foreach($availableAreas as $area)
                        <option value="{{ $area }}">{{ $area }}</option>
                    @endforeach
                </select>
            </div>
            
            {{-- Search Input --}}
            <div class="flex-1 flex items-center gap-2">
                <div class="relative flex-1">
                    <input 
                        type="text" 
                        wire:model.defer="searchQuery"
                        wire:keydown.enter="searchStock"
                        placeholder="Cari SKU / Nama..."
                        class="w-full pl-10 pr-4 py-2 text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:ring-blue-500 focus:border-blue-500"
                    >
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <x-heroicon-o-magnifying-glass class="w-4 h-4 text-gray-400"/>
                    </div>
                </div>
                <button 
                    wire:click="searchStock"
                    wire:loading.attr="disabled"
                    class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="searchStock">Cari</span>
                    <span wire:loading wire:target="searchStock">
                        <x-heroicon-o-arrow-path class="w-4 h-4 animate-spin"/>
                    </span>
                </button>
                @if($isSearching)
                <button 
                    wire:click="clearSearch"
                    class="px-3 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 text-sm rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500"
                >
                    Clear
                </button>
                @endif
            </div>
        </div>
        
        {{-- Results Info --}}
        @if($isSearching)
        <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
            Hasil pencarian untuk "<strong>{{ $searchQuery }}</strong>": {{ count($searchResults) }} SKU ditemukan
        </div>
        @endif
        
        {{-- Stock Table --}}
        @php
            $displayItems = $isSearching && count($searchResults) > 0 ? $searchResults : $topStockItems;
        @endphp
        @if(count($displayItems) > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">SKU</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Nama Produk</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Principal</th>
                        <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Stock</th>
                        <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Last Update</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($displayItems as $item)
                        <tr class="border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="py-3 px-4">
                                <span class="font-mono text-blue-600 dark:text-blue-400">{{ $item['sku'] }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-gray-900 dark:text-white">
                                    {{ Str::limit($item['product_name'] ?? 'N/A', 50) }}
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 text-xs rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                                    {{ $item['principal'] ?? '-' }}
                                </span>
                            </td>
                            <td class="text-right py-3 px-4">
                                <span class="font-semibold {{ $item['stock'] > 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ number_format($item['stock']) }}
                                </span>
                            </td>
                            <td class="text-right py-3 px-4 text-gray-500 text-xs">
                                {{ $item['last_updated'] ? \Carbon\Carbon::parse($item['last_updated'])->format('d M Y H:i') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @elseif($isSearching)
        <div class="text-center py-8 text-gray-500">
            <x-heroicon-o-magnifying-glass class="w-12 h-12 mx-auto mb-2 text-gray-400"/>
            <p>Tidak ada hasil untuk "{{ $searchQuery }}"</p>
            <button wire:click="clearSearch" class="mt-2 text-blue-600 hover:underline text-sm">
                Kembali ke Top Stock
            </button>
        </div>
        @else
        <div class="text-center py-8 text-gray-500">
            <x-heroicon-o-archive-box class="w-12 h-12 mx-auto mb-2 text-gray-400"/>
            <p>No stock data available</p>
        </div>
        @endif
    </div>
</x-filament-panels::page>
