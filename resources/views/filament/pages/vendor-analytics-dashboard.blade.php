<x-filament-panels::page>
    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        @foreach([7, 14, 30] as $days)
            <x-filament::section
                class="cursor-pointer transition-all duration-200 {{ $period === $days ? 'ring-2 ring-primary-500' : 'hover:ring-1 hover:ring-primary-300' }}"
                wire:click="setPeriod({{ $days }})"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            Toko Aktif {{ $days }} Hari
                        </p>
                        <p class="text-3xl font-bold mt-1 {{ $period === $days ? 'text-primary-600' : 'text-gray-900 dark:text-white' }}">
                            {{ number_format($stats[$days]['active_count'] ?? 0) }}
                        </p>
                    </div>
                    <div class="p-3 rounded-full {{ $period === $days ? 'bg-primary-100 dark:bg-primary-800' : 'bg-gray-100 dark:bg-gray-700' }}">
                        @if($days === 7)
                            <x-heroicon-o-fire class="w-8 h-8 {{ $period === $days ? 'text-primary-600' : 'text-gray-400' }}" />
                        @elseif($days === 14)
                            <x-heroicon-o-chart-bar class="w-8 h-8 {{ $period === $days ? 'text-primary-600' : 'text-gray-400' }}" />
                        @else
                            <x-heroicon-o-calendar-days class="w-8 h-8 {{ $period === $days ? 'text-primary-600' : 'text-gray-400' }}" />
                        @endif
                    </div>
                </div>
                @if($period === $days)
                    <div class="mt-2">
                        <x-filament::badge color="primary" icon="heroicon-s-check">
                            Dipilih
                        </x-filament::badge>
                    </div>
                @endif
            </x-filament::section>
        @endforeach
    </div>

    {{-- Filters & Actions Row --}}
    <x-filament::section class="mb-6">
        <div class="flex flex-wrap items-end gap-4">
            {{-- Search --}}
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Cari Toko
                </label>
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input
                        type="text"
                        wire:model.live.debounce.500ms="searchQuery"
                        wire:keydown.enter="search"
                        placeholder="Kode atau nama toko..."
                    />
                </x-filament::input.wrapper>
            </div>

            {{-- Business Unit Filter --}}
            <div class="min-w-[150px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Unit Bisnis
                </label>
                <x-filament::input.wrapper>
                    <x-filament::input.select
                        wire:model.live="businessUnit"
                        wire:change="setBusinessUnit($event.target.value)"
                    >
                        <option value="">Semua Unit Bisnis</option>
                        @foreach($this->getBusinessUnits() as $unit)
                            <option value="{{ $unit }}">{{ $unit }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            {{-- Area Filter --}}
            <div class="min-w-[150px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Area / Branch
                </label>
                <x-filament::input.wrapper>
                    <x-filament::input.select
                        wire:model.live="areaCode"
                        wire:change="setAreaCode($event.target.value)"
                    >
                        <option value="">Semua Area</option>
                        @foreach($this->getAreaCodes() as $area)
                            <option value="{{ $area }}">{{ $area }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-2">
                <x-filament::button
                    wire:click="refreshData"
                    wire:loading.attr="disabled"
                    color="gray"
                    icon="heroicon-o-arrow-path"
                >
                    <span wire:loading.remove wire:target="refreshData">Refresh</span>
                    <span wire:loading wire:target="refreshData">Loading...</span>
                </x-filament::button>

                <x-filament::button
                    wire:click="exportCsv"
                    wire:loading.attr="disabled"
                    color="success"
                    icon="heroicon-o-arrow-down-tray"
                >
                    Export CSV
                </x-filament::button>

                <x-filament::button
                    wire:click="sendEmailReport"
                    wire:loading.attr="disabled"
                    color="info"
                    icon="heroicon-o-envelope"
                >
                    Kirim Email
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>

    {{-- Active Filter Badge --}}
    @if($businessUnit || $areaCode || $searchQuery)
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <span class="text-sm text-gray-500 dark:text-gray-400">Filter aktif:</span>
            @if($businessUnit)
                <x-filament::badge color="info" class="gap-1">
                    Unit: {{ $businessUnit }}
                    <button wire:click="setBusinessUnit(null)" class="ml-1 hover:text-info-900 font-bold">×</button>
                </x-filament::badge>
            @endif
            @if($areaCode)
                <x-filament::badge color="warning" class="gap-1">
                    Area: {{ $areaCode }}
                    <button wire:click="setAreaCode(null)" class="ml-1 hover:text-warning-900 font-bold">×</button>
                </x-filament::badge>
            @endif
            @if($searchQuery)
                <x-filament::badge color="gray" class="gap-1">
                    Cari: "{{ $searchQuery }}"
                    <button wire:click="$set('searchQuery', '')" class="ml-1 hover:text-gray-900 font-bold">×</button>
                </x-filament::badge>
            @endif
        </div>
    @endif

    {{-- Results Summary --}}
    <div class="flex items-center justify-between mb-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Menampilkan <span class="font-medium text-gray-900 dark:text-white">{{ count($retailers) }}</span> 
            dari <span class="font-medium text-gray-900 dark:text-white">{{ number_format($totalRecords) }}</span> toko aktif
            dalam <span class="font-medium text-primary-600">{{ $period }} hari terakhir</span>
        </p>
    </div>

    {{-- Data Table --}}
    <x-filament::section>
        <div class="overflow-x-auto">
            <table class="fi-ta-table w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                <thead class="divide-y divide-gray-200 dark:divide-white/5">
                    <tr class="bg-gray-50 dark:bg-white/5">
                        <th class="fi-ta-header-cell px-3 py-3.5 sm:first-of-type:ps-6 sm:last-of-type:pe-6">
                            <button wire:click="sortBy('retailer_code')" class="flex items-center gap-x-1 text-sm font-semibold text-gray-950 dark:text-white">
                                Kode Toko
                                @if($sortBy === 'retailer_code')
                                    <x-heroicon-m-chevron-{{ $sortDirection === 'asc' ? 'up' : 'down' }} class="w-4 h-4 text-primary-500" />
                                @endif
                            </button>
                        </th>
                        <th class="fi-ta-header-cell px-3 py-3.5">
                            <span class="text-sm font-semibold text-gray-950 dark:text-white">Nama Toko</span>
                        </th>
                        <th class="fi-ta-header-cell px-3 py-3.5">
                            <span class="text-sm font-semibold text-gray-950 dark:text-white">Unit Bisnis</span>
                        </th>
                        <th class="fi-ta-header-cell px-3 py-3.5 text-center">
                            <button wire:click="sortBy('total_orders')" class="flex items-center justify-center gap-x-1 text-sm font-semibold text-gray-950 dark:text-white w-full">
                                Orders
                                @if($sortBy === 'total_orders')
                                    <x-heroicon-m-chevron-{{ $sortDirection === 'asc' ? 'up' : 'down' }} class="w-4 h-4 text-primary-500" />
                                @endif
                            </button>
                        </th>
                        <th class="fi-ta-header-cell px-3 py-3.5 text-end">
                            <button wire:click="sortBy('total_value')" class="flex items-center justify-end gap-x-1 text-sm font-semibold text-gray-950 dark:text-white w-full">
                                Total Value
                                @if($sortBy === 'total_value')
                                    <x-heroicon-m-chevron-{{ $sortDirection === 'asc' ? 'up' : 'down' }} class="w-4 h-4 text-primary-500" />
                                @endif
                            </button>
                        </th>
                        <th class="fi-ta-header-cell px-3 py-3.5 text-end">
                            <button wire:click="sortBy('avg_order_value')" class="flex items-center justify-end gap-x-1 text-sm font-semibold text-gray-950 dark:text-white w-full">
                                Avg Value
                                @if($sortBy === 'avg_order_value')
                                    <x-heroicon-m-chevron-{{ $sortDirection === 'asc' ? 'up' : 'down' }} class="w-4 h-4 text-primary-500" />
                                @endif
                            </button>
                        </th>
                        <th class="fi-ta-header-cell px-3 py-3.5 text-center">
                            <button wire:click="sortBy('last_order_date')" class="flex items-center justify-center gap-x-1 text-sm font-semibold text-gray-950 dark:text-white w-full">
                                Last Order
                                @if($sortBy === 'last_order_date')
                                    <x-heroicon-m-chevron-{{ $sortDirection === 'asc' ? 'up' : 'down' }} class="w-4 h-4 text-primary-500" />
                                @endif
                            </button>
                        </th>
                        <th class="fi-ta-header-cell px-3 py-3.5 sm:last-of-type:pe-6 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <span class="text-sm font-semibold text-gray-950 dark:text-white">Status</span>
                                <div x-data="{ open: false }" class="relative">
                                    <button 
                                        @mouseenter="open = true" 
                                        @mouseleave="open = false"
                                        type="button"
                                        class="text-gray-400 hover:text-gray-500"
                                    >
                                        <x-heroicon-m-question-mark-circle class="w-4 h-4" />
                                    </button>
                                    <div 
                                        x-show="open" 
                                        x-transition
                                        class="absolute z-50 right-0 mt-1 w-64 p-3 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 text-left"
                                    >
                                        <p class="text-xs font-semibold text-gray-900 dark:text-white mb-2">Keterangan Status:</p>
                                        <ul class="text-xs space-y-1 text-gray-600 dark:text-gray-400">
                                            <li><span class="text-red-600">🔥 Hot</span> - ≥5 orders, last order ≤3 hari</li>
                                            <li><span class="text-green-600">⭐ Active</span> - ≥2 orders, last order ≤7 hari</li>
                                            <li><span class="text-yellow-600">⚠️ Cooling</span> - ≥1 order, aktivitas menurun</li>
                                            <li><span class="text-gray-500">❄️ Cold</span> - Tidak ada order</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 whitespace-nowrap dark:divide-white/5">
                    @forelse($retailers as $retailer)
                        @php
                            $retailerObj = is_array($retailer) ? (object) $retailer : $retailer;
                            $status = $this->getStatusBadge($retailerObj);
                        @endphp
                        <tr 
                            wire:click="openRetailerDetail('{{ $retailerObj->retailer_code }}')"
                            class="fi-ta-row cursor-pointer [@media(hover:hover)]:transition [@media(hover:hover)]:duration-75 hover:bg-gray-50 dark:hover:bg-white/5"
                        >
                            <td class="fi-ta-cell px-3 py-4 sm:first-of-type:ps-6">
                                <span class="font-mono font-medium text-sm text-gray-950 dark:text-white">
                                    {{ $retailerObj->retailer_code }}
                                </span>
                            </td>
                            <td class="fi-ta-cell px-3 py-4">
                                <div class="max-w-[200px] truncate text-sm text-gray-500 dark:text-gray-400" title="{{ $retailerObj->retailer_name }}">
                                    {{ $retailerObj->retailer_name ?? '-' }}
                                </div>
                            </td>
                            <td class="fi-ta-cell px-3 py-4">
                                @if($retailerObj->business_unit)
                                    <x-filament::badge :color="$retailerObj->business_unit === 'Heinz' ? 'danger' : ($retailerObj->business_unit === 'Kraft' ? 'info' : 'gray')">
                                        {{ $retailerObj->business_unit }}
                                    </x-filament::badge>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="fi-ta-cell px-3 py-4 text-center">
                                <x-filament::badge color="primary">
                                    {{ $retailerObj->total_orders }}
                                </x-filament::badge>
                            </td>
                            <td class="fi-ta-cell px-3 py-4 text-end">
                                <span class="text-sm font-medium text-gray-950 dark:text-white">
                                    Rp {{ number_format($retailerObj->total_value ?? 0, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="fi-ta-cell px-3 py-4 text-end">
                                <span class="text-sm text-gray-500 dark:text-gray-400">
                                    Rp {{ number_format($retailerObj->avg_order_value ?? 0, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="fi-ta-cell px-3 py-4 text-center">
                                @if($retailerObj->last_order_date)
                                    <div class="text-sm text-gray-950 dark:text-white">
                                        {{ date('d M', strtotime($retailerObj->last_order_date)) }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $retailerObj->days_since_last_order ?? 0 }} hari lalu
                                    </div>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="fi-ta-cell px-3 py-4 sm:last-of-type:pe-6 text-center">
                                <div title="{{ $status['tooltip'] ?? '' }}">
                                    <x-filament::badge :color="$status['color']">
                                        {{ $status['label'] }}
                                    </x-filament::badge>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="fi-ta-cell px-3 py-6">
                                <div class="flex flex-col items-center justify-center text-center">
                                    <div class="fi-ta-empty-state-icon-ctn mb-4 rounded-full bg-gray-100 p-3 dark:bg-gray-500/20">
                                        <x-heroicon-o-x-mark class="fi-ta-empty-state-icon h-6 w-6 text-gray-500 dark:text-gray-400" />
                                    </div>
                                    <h4 class="fi-ta-empty-state-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">
                                        Tidak ada toko aktif ditemukan
                                    </h4>
                                    <p class="fi-ta-empty-state-description text-sm text-gray-500 dark:text-gray-400 mt-1">
                                        Coba ubah filter atau periode waktu
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="fi-ta-pagination-ctn border-t border-gray-200 dark:border-white/10 px-3 py-3">
            <nav class="flex flex-wrap items-center justify-between gap-3">
                {{-- Per Page Selector --}}
                <div class="flex items-center gap-2">
                    <span class="text-sm text-gray-500 dark:text-gray-400">Tampilkan</span>
                    <x-filament::input.wrapper class="w-20">
                        <x-filament::input.select
                            wire:model.live="perPage"
                            wire:change="setPerPage($event.target.value)"
                        >
                            @foreach($this->getPerPageOptions() as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    <span class="text-sm text-gray-500 dark:text-gray-400">per halaman</span>
                </div>
                
                {{-- Page Info --}}
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    @if($totalRecords > 0)
                        Menampilkan <span class="font-medium">{{ (($currentPage - 1) * $perPage) + 1 }}</span> - <span class="font-medium">{{ min($currentPage * $perPage, $totalRecords) }}</span> dari <span class="font-medium">{{ number_format($totalRecords) }}</span>
                    @else
                        Tidak ada data
                    @endif
                </p>
                
                {{-- Navigation Buttons --}}
                @if($this->getTotalPages() > 1)
                    <div class="flex items-center gap-x-1">
                        <x-filament::icon-button
                            wire:click="goToPage(1)"
                            :disabled="$currentPage === 1"
                            icon="heroicon-m-chevron-double-left"
                            color="gray"
                            size="sm"
                            label="First page"
                        />
                        
                        <x-filament::icon-button
                            wire:click="goToPage({{ max(1, $currentPage - 1) }})"
                            :disabled="$currentPage === 1"
                            icon="heroicon-m-chevron-left"
                            color="gray"
                            size="sm"
                            label="Previous"
                        />
                        
                        @php
                            $totalPages = $this->getTotalPages();
                            $start = max(1, $currentPage - 2);
                            $end = min($totalPages, $currentPage + 2);
                        @endphp
                        
                        @for($i = $start; $i <= $end; $i++)
                            <x-filament::button
                                wire:click="goToPage({{ $i }})"
                                :color="$currentPage === $i ? 'primary' : 'gray'"
                                size="sm"
                            >
                                {{ $i }}
                            </x-filament::button>
                        @endfor
                        
                        <x-filament::icon-button
                            wire:click="goToPage({{ min($totalPages, $currentPage + 1) }})"
                            :disabled="$currentPage === $totalPages"
                            icon="heroicon-m-chevron-right"
                            color="gray"
                            size="sm"
                            label="Next"
                        />
                        
                        <x-filament::icon-button
                            wire:click="goToPage({{ $totalPages }})"
                            :disabled="$currentPage === $totalPages"
                            icon="heroicon-m-chevron-double-right"
                            color="gray"
                            size="sm"
                            label="Last page"
                        />
                    </div>
                @endif
            </nav>
        </div>
    </x-filament::section>

    {{-- Loading Overlay --}}
    <div 
        wire:loading.flex 
        wire:target="setPeriod, setBusinessUnit, setAreaCode, search, sortBy, goToPage, setPerPage, refreshData, exportCsv, sendEmailReport, openRetailerDetail" 
        class="fixed inset-0 bg-gray-900/50 z-50 items-center justify-center"
    >
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl p-6 flex items-center gap-3">
            <x-filament::loading-indicator class="h-6 w-6 text-primary-500" />
            <span class="text-gray-700 dark:text-gray-300 font-medium">Memuat data...</span>
        </div>
    </div>

    {{-- Retailer Detail Modal --}}
    @if($showDetailModal && $selectedRetailer)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                {{-- Backdrop --}}
                <div wire:click="closeRetailerDetail" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

                {{-- Modal Content --}}
                <div class="relative transform overflow-hidden rounded-xl bg-white dark:bg-gray-900 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-4xl">
                    {{-- Modal Header --}}
                    <div class="bg-gray-50 dark:bg-gray-800 px-4 py-4 sm:px-6 border-b border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold leading-6 text-gray-900 dark:text-white" id="modal-title">
                                    Detail Toko
                                </h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Analisis pembelian {{ $period }} hari terakhir
                                </p>
                            </div>
                            <x-filament::icon-button
                                wire:click="closeRetailerDetail"
                                icon="heroicon-m-x-mark"
                                color="gray"
                                label="Close"
                            />
                        </div>
                    </div>

                    {{-- Modal Body --}}
                    <div class="px-4 py-5 sm:px-6 max-h-[70vh] overflow-y-auto">
                        {{-- Retailer Info --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kode Toko</p>
                                <p class="text-lg font-bold text-gray-900 dark:text-white mt-1">{{ $selectedRetailer['retailer_code'] }}</p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nama Toko</p>
                                <p class="text-sm font-medium text-gray-900 dark:text-white mt-1 truncate" title="{{ $selectedRetailer['retailer_name'] ?? '-' }}">
                                    {{ $selectedRetailer['retailer_name'] ?? '-' }}
                                </p>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Unit Bisnis</p>
                                <div class="mt-1">
                                    @if($selectedRetailer['business_unit'])
                                        <x-filament::badge :color="$selectedRetailer['business_unit'] === 'Heinz' ? 'danger' : ($selectedRetailer['business_unit'] === 'Kraft' ? 'info' : 'gray')">
                                            {{ $selectedRetailer['business_unit'] }}
                                        </x-filament::badge>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Area</p>
                                <p class="text-lg font-medium text-gray-900 dark:text-white mt-1">{{ $selectedRetailer['area_code'] ?? '-' }}</p>
                            </div>
                        </div>

                        {{-- Stats Row --}}
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                            <div class="bg-primary-50 dark:bg-primary-900/20 rounded-lg p-4 text-center">
                                <p class="text-xs text-primary-600 dark:text-primary-400 uppercase tracking-wide">Total Orders</p>
                                <p class="text-2xl font-bold text-primary-700 dark:text-primary-300 mt-1">{{ $selectedRetailer['total_orders'] ?? 0 }}</p>
                            </div>
                            <div class="bg-success-50 dark:bg-success-900/20 rounded-lg p-4 text-center">
                                <p class="text-xs text-success-600 dark:text-success-400 uppercase tracking-wide">Total Value</p>
                                <p class="text-lg font-bold text-success-700 dark:text-success-300 mt-1">Rp {{ number_format($selectedRetailer['total_value'] ?? 0, 0, ',', '.') }}</p>
                            </div>
                            <div class="bg-info-50 dark:bg-info-900/20 rounded-lg p-4 text-center">
                                <p class="text-xs text-info-600 dark:text-info-400 uppercase tracking-wide">Avg Order</p>
                                <p class="text-lg font-bold text-info-700 dark:text-info-300 mt-1">Rp {{ number_format($selectedRetailer['avg_order_value'] ?? 0, 0, ',', '.') }}</p>
                            </div>
                            <div class="bg-warning-50 dark:bg-warning-900/20 rounded-lg p-4 text-center">
                                <p class="text-xs text-warning-600 dark:text-warning-400 uppercase tracking-wide">Last Order</p>
                                <p class="text-lg font-bold text-warning-700 dark:text-warning-300 mt-1">
                                    @if($selectedRetailer['last_order_date'])
                                        {{ date('d M Y', strtotime($selectedRetailer['last_order_date'])) }}
                                    @else
                                        -
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Top 5 Products --}}
                        <div class="mb-6">
                            <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                                <x-heroicon-o-star class="w-5 h-5 text-yellow-500" />
                                Top 5 Produk
                            </h4>
                            @if(count($topProducts) > 0)
                                <div class="grid grid-cols-1 gap-2">
                                    @foreach($topProducts as $index => $product)
                                        <div class="flex items-center gap-3 bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                                            <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center {{ $index === 0 ? 'bg-yellow-100 text-yellow-800' : ($index === 1 ? 'bg-gray-200 text-gray-700' : ($index === 2 ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600')) }}">
                                                <span class="text-sm font-bold">{{ $index + 1 }}</span>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-medium text-gray-900 dark:text-white truncate" title="{{ $product['product_name'] }}">
                                                    {{ $product['product_name'] }}
                                                </p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">SKU: {{ $product['sku'] }}</p>
                                            </div>
                                            <div class="text-right">
                                                <x-filament::badge color="primary" size="sm">
                                                    {{ $product['order_count'] }}x order
                                                </x-filament::badge>
                                            </div>
                                            <div class="text-right min-w-[100px]">
                                                <p class="text-sm font-medium text-gray-900 dark:text-white">Rp {{ number_format($product['total_value'] ?? 0, 0, ',', '.') }}</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $product['total_qty_unit'] ?? 0 }} unit</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">Tidak ada data produk</p>
                            @endif
                        </div>

                        {{-- All Products --}}
                        <div>
                            <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                                <x-heroicon-o-cube class="w-5 h-5 text-gray-500" />
                                Semua Produk ({{ $productTotalRecords }})
                            </h4>
                            
                            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                                <table class="w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                                    <thead class="bg-gray-50 dark:bg-gray-800">
                                        <tr>
                                            <th class="px-3 py-2 text-left">
                                                <button wire:click="sortProducts('product_name')" class="flex items-center gap-1 text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase">
                                                    Produk
                                                    @if($productSortBy === 'product_name')
                                                        <x-heroicon-m-chevron-{{ $productSortDirection === 'asc' ? 'up' : 'down' }} class="w-3 h-3 text-primary-500" />
                                                    @endif
                                                </button>
                                            </th>
                                            <th class="px-3 py-2 text-center">
                                                <button wire:click="sortProducts('order_count')" class="flex items-center justify-center gap-1 text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase w-full">
                                                    Order
                                                    @if($productSortBy === 'order_count')
                                                        <x-heroicon-m-chevron-{{ $productSortDirection === 'asc' ? 'up' : 'down' }} class="w-3 h-3 text-primary-500" />
                                                    @endif
                                                </button>
                                            </th>
                                            <th class="px-3 py-2 text-center">
                                                <button wire:click="sortProducts('total_qty_unit')" class="flex items-center justify-center gap-1 text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase w-full">
                                                    Qty
                                                    @if($productSortBy === 'total_qty_unit')
                                                        <x-heroicon-m-chevron-{{ $productSortDirection === 'asc' ? 'up' : 'down' }} class="w-3 h-3 text-primary-500" />
                                                    @endif
                                                </button>
                                            </th>
                                            <th class="px-3 py-2 text-right">
                                                <button wire:click="sortProducts('total_value')" class="flex items-center justify-end gap-1 text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase w-full">
                                                    Value
                                                    @if($productSortBy === 'total_value')
                                                        <x-heroicon-m-chevron-{{ $productSortDirection === 'asc' ? 'up' : 'down' }} class="w-3 h-3 text-primary-500" />
                                                    @endif
                                                </button>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @forelse($allProducts as $product)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                                <td class="px-3 py-2">
                                                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate max-w-[250px]" title="{{ $product['product_name'] }}">
                                                        {{ $product['product_name'] }}
                                                    </p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $product['sku'] }}</p>
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    <x-filament::badge color="gray" size="sm">
                                                        {{ $product['order_count'] }}
                                                    </x-filament::badge>
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="text-sm text-gray-900 dark:text-white">{{ $product['total_qty_unit'] ?? 0 }}</span>
                                                    <span class="text-xs text-gray-500">unit</span>
                                                </td>
                                                <td class="px-3 py-2 text-right">
                                                    <span class="text-sm font-medium text-gray-900 dark:text-white">
                                                        Rp {{ number_format($product['total_value'] ?? 0, 0, ',', '.') }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-3 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                                    Tidak ada data produk
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- Products Pagination --}}
                            @if($productTotalRecords > 0)
                                <div class="flex flex-wrap items-center justify-between gap-3 mt-3 pt-3 border-t border-gray-200 dark:border-gray-700">
                                    {{-- Per Page --}}
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-gray-500">Tampilkan</span>
                                        <select 
                                            wire:model.live="productPerPage" 
                                            wire:change="setProductPerPage($event.target.value)"
                                            class="text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white py-1"
                                        >
                                            <option value="10">10</option>
                                            <option value="25">25</option>
                                            <option value="50">50</option>
                                        </select>
                                    </div>

                                    {{-- Info --}}
                                    <p class="text-xs text-gray-500">
                                        {{ (($productCurrentPage - 1) * $productPerPage) + 1 }} - {{ min($productCurrentPage * $productPerPage, $productTotalRecords) }} dari {{ $productTotalRecords }}
                                    </p>

                                    {{-- Navigation --}}
                                    @if($this->getProductTotalPages() > 1)
                                        <div class="flex items-center gap-1">
                                            <x-filament::icon-button
                                                wire:click="goToProductPage({{ max(1, $productCurrentPage - 1) }})"
                                                :disabled="$productCurrentPage === 1"
                                                icon="heroicon-m-chevron-left"
                                                color="gray"
                                                size="xs"
                                            />
                                            
                                            @for($i = max(1, $productCurrentPage - 2); $i <= min($this->getProductTotalPages(), $productCurrentPage + 2); $i++)
                                                <button 
                                                    wire:click="goToProductPage({{ $i }})"
                                                    class="px-2 py-1 text-xs rounded {{ $productCurrentPage === $i ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}"
                                                >
                                                    {{ $i }}
                                                </button>
                                            @endfor
                                            
                                            <x-filament::icon-button
                                                wire:click="goToProductPage({{ min($this->getProductTotalPages(), $productCurrentPage + 1) }})"
                                                :disabled="$productCurrentPage === $this->getProductTotalPages()"
                                                icon="heroicon-m-chevron-right"
                                                color="gray"
                                                size="xs"
                                            />
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="bg-gray-50 dark:bg-gray-800 px-4 py-3 sm:px-6 border-t border-gray-200 dark:border-gray-700 flex justify-end">
                        <x-filament::button
                            wire:click="closeRetailerDetail"
                            color="gray"
                        >
                            Tutup
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
