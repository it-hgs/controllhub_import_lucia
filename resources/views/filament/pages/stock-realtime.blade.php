<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Section --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-funnel class="w-5 h-5 text-gray-400" />
                    Filter Stock
                </div>
            </x-slot>
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                {{-- Area Filter (Required) --}}
                <div>
                    <label for="areaFilter" class="fi-fo-field-wrp-label inline-flex items-center gap-x-3 mb-2">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            Area <span class="text-danger-500">*</span>
                        </span>
                    </label>
                    <select
                        id="areaFilter"
                        wire:model.live="areaFilter"
                        class="fi-select-input block w-full border-none py-1.5 pe-8 text-base text-gray-950 transition duration-75 dark:text-white sm:text-sm sm:leading-6 bg-white dark:bg-white/5 ps-3 rounded-lg shadow-sm ring-1 {{ empty($areaFilter) ? 'ring-warning-500 dark:ring-warning-500' : 'ring-gray-950/10 dark:ring-white/20' }} focus:ring-2 focus:ring-primary-600"
                    >
                        <option value="">-- Pilih Area --</option>
                        @foreach($this->getAreaOptions() as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    {{-- @if(empty($areaFilter))
                        <p class="text-xs text-warning-500 mt-1">Wajib pilih area</p>
                    @endif --}}
                </div>
                
                {{-- Search SKU --}}
                <div>
                    <label for="searchSku" class="fi-fo-field-wrp-label inline-flex items-center gap-x-3 mb-2">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            Cari berdasarkan SKU/Nama Produk
                        </span>
                    </label>
                    <div class="fi-input-wrp flex rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 focus-within:ring-2 focus-within:ring-primary-600 bg-white dark:bg-white/5 overflow-hidden">
                        <span class="fi-input-wrp-prefix flex items-center gap-x-3 ps-3 pe-2">
                            <x-heroicon-m-magnifying-glass class="h-5 w-5 text-gray-400 dark:text-gray-500" />
                        </span>
                        <input
                            id="searchSku"
                            type="text"
                            wire:model.live.debounce.500ms="searchSku"
                            placeholder="Ketik kode SKU atau nama produk..."
                            class="fi-input block w-full border-none bg-transparent py-1.5 text-base text-gray-950 focus:ring-0 dark:text-white sm:text-sm sm:leading-6"
                        >
                    </div>
                </div>
                
                {{-- Per Page --}}
                <div>
                    <label for="perPage" class="fi-fo-field-wrp-label inline-flex items-center gap-x-3 mb-2">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            Per Halaman
                        </span>
                    </label>
                    <select
                        id="perPage"
                        wire:model.live="perPage"
                        class="fi-select-input block w-full border-none py-1.5 pe-8 text-base text-gray-950 transition duration-75 dark:text-white sm:text-sm sm:leading-6 bg-white dark:bg-white/5 ps-3 rounded-lg shadow-sm ring-1 ring-gray-950/10 dark:ring-white/20 focus:ring-2 focus:ring-primary-600"
                    >
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                
                {{-- Reset Button --}}
                <div class="flex items-end">
                    <x-filament::button 
                        wire:click="resetFilters" 
                        color="gray"
                        icon="heroicon-o-arrow-path"
                    >
                        Reset
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>
        
        {{-- Info Banner --}}
        <x-filament::section>
            <div class="flex items-center gap-3">
                <div class="shrink-0">
                    <x-heroicon-o-information-circle class="w-6 h-6 text-info-500" />
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400">
                    Data stock diambil <span class="font-semibold text-info-600 dark:text-info-400">langsung dari RCM</span> (realtime). 
                    <span class="text-warning-600 dark:text-warning-400">Pilih Area terlebih dahulu</span> untuk melihat data.
                </div>
            </div>
        </x-filament::section>
        
        {{-- Table Section --}}
        @if($this->isAreaSelected())
            @php
                $stockData = $this->getStockData();
            @endphp
            
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-cube class="w-5 h-5 text-gray-400" />
                            Data Stock
                        </div>
                        <x-filament::badge color="info">
                            Total: {{ number_format($stockData?->total() ?? 0) }} SKU
                        </x-filament::badge>
                    </div>
                </x-slot>
                
                <div class="overflow-x-auto -mx-6">
                    <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                        <thead class="divide-y divide-gray-200 dark:divide-white/5">
                            <tr class="bg-gray-50 dark:bg-white/5">
                                <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                    <span class="group flex w-full items-center gap-x-1 whitespace-nowrap justify-start">
                                    <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                        SKU Code
                                    </span>
                                </span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="group flex w-full items-center gap-x-1 whitespace-nowrap justify-start">
                                    <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                        Nama Produk
                                    </span>
                                </span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="group flex w-full items-center gap-x-1 whitespace-nowrap justify-start">
                                    <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                        Area
                                    </span>
                                </span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="group flex w-full items-center gap-x-1 whitespace-nowrap justify-end">
                                    <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                        Stock
                                    </span>
                                </span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="group flex w-full items-center gap-x-1 whitespace-nowrap justify-center">
                                    <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                        Jumlah Rak
                                    </span>
                                </span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="group flex w-full items-center gap-x-1 whitespace-nowrap justify-start">
                                    <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                        Last Update
                                    </span>
                                </span>
                            </th>
                            <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                                <span class="group flex w-full items-center gap-x-1 whitespace-nowrap justify-center">
                                    <span class="fi-ta-header-cell-label text-sm font-semibold text-gray-950 dark:text-white">
                                        Aksi
                                    </span>
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                        @forelse($stockData as $item)
                            <tr class="fi-ta-row [@media(hover:hover)]:transition [@media(hover:hover)]:duration-75 hover:bg-gray-50 dark:hover:bg-white/5">
                                <td class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3">
                                    <div class="fi-ta-col-wrp px-3 py-4">
                                        <span class="fi-ta-text-item-label text-sm font-mono font-medium text-gray-950 dark:text-white">
                                            {{ $item->product_code }}
                                        </span>
                                    </div>
                                </td>
                                <td class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3">
                                    <div class="fi-ta-col-wrp px-3 py-4">
                                        <span class="fi-ta-text-item-label text-sm text-gray-950 dark:text-white max-w-[250px] truncate block" title="{{ $item->product_name ?? $item->product_code }}">
                                            {{ $item->product_name ?? '-' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3">
                                    <div class="fi-ta-col-wrp px-3 py-4">
                                        <div class="flex flex-col gap-1">
                                            <x-filament::badge color="info" size="sm">
                                                {{ $item->area_name }}
                                            </x-filament::badge>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $item->area_code }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3">
                                    <div class="fi-ta-col-wrp px-3 py-4 text-right">
                                        <span class="fi-ta-text-item-label text-sm font-bold text-gray-950 dark:text-white">
                                            {{ number_format($item->current_stock, 0, ',', '.') }}
                                        </span>
                                    </div>
                                </td>
                                <td class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3">
                                    <div class="fi-ta-col-wrp px-3 py-4 text-center">
                                        <x-filament::badge color="gray" size="sm">
                                            {{ $item->rack_count }} rak
                                        </x-filament::badge>
                                    </div>
                                </td>
                                <td class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3">
                                    <div class="fi-ta-col-wrp px-3 py-4">
                                        <span class="fi-ta-text-item-label text-sm text-gray-500 dark:text-gray-400">
                                            {{ $item->last_updated ? \Carbon\Carbon::parse($item->last_updated)->format('d/m/Y H:i') : '-' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="fi-ta-cell p-0 first-of-type:ps-1 last-of-type:pe-1 sm:first-of-type:ps-3 sm:last-of-type:pe-3">
                                    <div class="fi-ta-col-wrp px-3 py-4 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <x-filament::button 
                                                wire:click="viewDetail('{{ $item->product_code }}', '{{ $item->area_code }}')"
                                                color="primary"
                                                size="xs"
                                                icon="heroicon-o-arrow-trending-up"
                                                tooltip="Lihat alur pergerakan stock"
                                            >
                                                Alur
                                            </x-filament::button>
                                            <x-filament::button 
                                                wire:click="viewRackDetail('{{ $item->product_code }}', '{{ $item->area_code }}')"
                                                color="success"
                                                size="xs"
                                                icon="heroicon-o-queue-list"
                                                tooltip="Lihat stock per rack & unit bisnis"
                                            >
                                                Rack
                                            </x-filament::button>
                                            <x-filament::button 
                                                tag="a"
                                                href="{{ route('filament.admin.pages.sku-tracking', ['sku' => $item->product_code, 'area' => $item->area_code]) }}"
                                                color="warning"
                                                size="xs"
                                                icon="heroicon-o-chart-bar"
                                                tooltip="Tracking In/Out"
                                            >
                                                Track
                                            </x-filament::button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="fi-ta-cell p-0">
                                    <div class="fi-ta-empty-state px-6 py-12">
                                        <div class="fi-ta-empty-state-content mx-auto grid max-w-lg justify-items-center text-center">
                                            <div class="fi-ta-empty-state-icon-ctn mb-4 rounded-full bg-gray-100 p-3 dark:bg-gray-500/20">
                                                <x-heroicon-o-cube class="fi-ta-empty-state-icon h-6 w-6 text-gray-400 dark:text-gray-500" />
                                            </div>
                                            <h4 class="fi-ta-empty-state-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">
                                                Tidak ada data stock
                                            </h4>
                                            <p class="fi-ta-empty-state-description text-sm text-gray-500 dark:text-gray-400 mt-1">
                                                Coba ubah filter atau kata kunci pencarian
                                            </p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{-- Pagination --}}
            @if($stockData?->hasPages())
                <div class="fi-ta-pagination-ctn border-t border-gray-200 dark:border-white/10 px-4 py-3 mt-4">
                    {{ $stockData->links() }}
                </div>
            @endif
        </x-filament::section>
        @else
            {{-- Area Not Selected - Show Prompt --}}
            <x-filament::section>
                <div class="flex flex-col items-center justify-center py-12">
                    <div class="rounded-full bg-warning-100 dark:bg-warning-500/20 p-4 mb-4">
                        <x-heroicon-o-map-pin class="w-12 h-12 text-warning-500" />
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                        Pilih Area Terlebih Dahulu
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 text-center max-w-md mb-4">
                        Silakan pilih <strong>Area</strong> pada filter di atas sebelum melihat data stock.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
