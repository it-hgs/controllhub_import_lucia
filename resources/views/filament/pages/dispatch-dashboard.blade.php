<x-filament-panels::page>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    
    {{-- Real-time Data Banner --}}
    <div class="mb-6 p-4 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <x-heroicon-o-truck class="w-5 h-5 text-blue-500"/>
                <span class="text-blue-700 dark:text-blue-300 font-medium">
                    🚚 Dispatch Dashboard - Data Real-time dari RCM
                </span>
            </div>
            <div class="flex items-center space-x-4">
                <span class="text-sm text-gray-500">
                    {{ now()->format('Y-m-d H:i:s') }}
                </span>
                <button 
                    wire:click="refreshData" 
                    class="text-blue-600 hover:text-blue-800 dark:text-blue-400"
                    title="Refresh Data"
                >
                    <x-heroicon-o-arrow-path class="w-5 h-5" wire:loading.class="animate-spin"/>
                </button>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="mb-6 flex flex-wrap gap-4">
        {{-- Date Filter --}}
        <div class="flex items-center space-x-2">
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal:</label>
            <input 
                type="date" 
                wire:model.live="selectedDate"
                class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:ring-primary-500 focus:border-primary-500"
            />
        </div>
        
        {{-- Area Filter --}}
        <div class="flex items-center space-x-2">
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Warehouse:</label>
            <select 
                wire:model.live="selectedArea"
                class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:ring-primary-500 focus:border-primary-500"
            >
                <option value="">Semua Warehouse</option>
                @foreach($availableAreas as $area)
                    <option value="{{ $area['code'] }}">{{ $area['name'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {{-- Today Trips --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900/30">
                    <x-heroicon-o-truck class="w-6 h-6 text-blue-600 dark:text-blue-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Trip Hari Ini</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['today_trips'] ?? 0) }}</p>
                </div>
            </div>
        </div>

        {{-- Completed --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 dark:bg-green-900/30">
                    <x-heroicon-o-check-circle class="w-6 h-6 text-green-600 dark:text-green-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Selesai (Close)</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400">{{ number_format($stats['today_completed'] ?? 0) }}</p>
                </div>
            </div>
        </div>

        {{-- Active --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-amber-100 dark:bg-amber-900/30">
                    <x-heroicon-o-play class="w-6 h-6 text-amber-600 dark:text-amber-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Aktif (Open)</p>
                    <p class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ number_format($stats['today_active'] ?? 0) }}</p>
                </div>
            </div>
        </div>

        {{-- Total Invoices --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900/30">
                    <x-heroicon-o-document-text class="w-6 h-6 text-purple-600 dark:text-purple-400"/>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Invoice</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['today_invoices'] ?? 0) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Secondary Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        {{-- Today Value --}}
        <div class="bg-gradient-to-r from-emerald-500 to-teal-500 rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-emerald-100">Nilai Hari Ini</p>
                    <p class="text-2xl font-bold text-white">Rp {{ number_format($stats['today_value'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <x-heroicon-o-currency-dollar class="w-12 h-12 text-emerald-200 opacity-50"/>
            </div>
        </div>

        {{-- Month Trips --}}
        <div class="bg-gradient-to-r from-blue-500 to-indigo-500 rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-100">Trip Bulan Ini</p>
                    <p class="text-2xl font-bold text-white">{{ number_format($stats['month_trips'] ?? 0) }}</p>
                </div>
                <x-heroicon-o-calendar-days class="w-12 h-12 text-blue-200 opacity-50"/>
            </div>
        </div>

        {{-- Month Value --}}
        <div class="bg-gradient-to-r from-violet-500 to-purple-500 rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-violet-100">Nilai Bulan Ini</p>
                    <p class="text-2xl font-bold text-white">Rp {{ number_format($stats['month_value'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <x-heroicon-o-banknotes class="w-12 h-12 text-violet-200 opacity-50"/>
            </div>
        </div>
    </div>

    {{-- Delivery Metrics (30 days) --}}
    @if(!empty($deliveryMetrics))
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mb-6">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                📈 Delivery Metrics (30 Hari Terakhir)
            </h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
                {{-- Completion Rate --}}
                <div class="text-center p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                    <p class="text-3xl font-bold text-green-600 dark:text-green-400">{{ $deliveryMetrics['completion_rate'] ?? 0 }}%</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Completion Rate</p>
                </div>
                
                {{-- Avg Invoice/Trip --}}
                <div class="text-center p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                    <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">{{ $deliveryMetrics['avg_invoices_per_trip'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Avg Invoice/Trip</p>
                </div>
                
                {{-- Cancel Rate --}}
                <div class="text-center p-4 bg-red-50 dark:bg-red-900/20 rounded-lg">
                    <p class="text-3xl font-bold text-red-600 dark:text-red-400">{{ $deliveryMetrics['cancel_rate'] ?? 0 }}%</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Cancel Rate</p>
                </div>
                
                {{-- Unique Vehicles --}}
                <div class="text-center p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                    <p class="text-3xl font-bold text-purple-600 dark:text-purple-400">{{ number_format($deliveryMetrics['unique_vehicles'] ?? 0) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Vehicles Active</p>
                </div>
                
                {{-- Unique Drivers --}}
                <div class="text-center p-4 bg-amber-50 dark:bg-amber-900/20 rounded-lg">
                    <p class="text-3xl font-bold text-amber-600 dark:text-amber-400">{{ number_format($deliveryMetrics['unique_drivers'] ?? 0) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Drivers Active</p>
                </div>
                
                {{-- Avg Trip Value --}}
                <div class="text-center p-4 bg-teal-50 dark:bg-teal-900/20 rounded-lg">
                    <p class="text-2xl font-bold text-teal-600 dark:text-teal-400">{{ number_format(($deliveryMetrics['avg_trip_value'] ?? 0) / 1000000, 1) }}M</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Avg Trip Value</p>
                </div>
            </div>
            
            {{-- Invoice Breakdown --}}
            <div class="mt-6 grid grid-cols-2 md:grid-cols-5 gap-3">
                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Total Invoice</span>
                    <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($deliveryMetrics['total_invoices'] ?? 0) }}</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Cash</span>
                    <span class="font-semibold text-green-600">{{ number_format($deliveryMetrics['cash_invoices'] ?? 0) }}</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Cancel</span>
                    <span class="font-semibold text-red-600">{{ number_format($deliveryMetrics['cancel_invoices'] ?? 0) }}</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Partial</span>
                    <span class="font-semibold text-amber-600">{{ number_format($deliveryMetrics['partial_invoices'] ?? 0) }}</span>
                </div>
                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Reschedule</span>
                    <span class="font-semibold text-blue-600">{{ number_format($deliveryMetrics['reschedule_invoices'] ?? 0) }}</span>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Daily Trend Chart --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    📊 Trend Harian (14 Hari Terakhir)
                </h3>
            </div>
            <div class="p-6">
                @if(count($dailyTrendData ?? []) > 0)
                <div class="h-64 relative">
                    {{-- Simple Bar Chart using CSS --}}
                    <div class="flex items-end justify-between h-48 gap-1">
                        @php
                            $maxTrips = max(array_column($dailyTrendData, 'total_trips')) ?: 1;
                        @endphp
                        @foreach($dailyTrendData as $day)
                            @php
                                $height = ($day['total_trips'] / $maxTrips) * 100;
                            @endphp
                            <div class="flex-1 flex flex-col items-center group relative">
                                <div class="w-full flex flex-col items-center" style="height: {{ $height }}%">
                                    <div class="w-full bg-blue-500 rounded-t transition-all hover:bg-blue-600" 
                                         style="height: 100%; min-height: 4px;"
                                         title="{{ $day['trip_date'] }}: {{ $day['total_trips'] }} trips">
                                    </div>
                                </div>
                                {{-- Tooltip --}}
                                <div class="absolute bottom-full mb-2 hidden group-hover:block z-10">
                                    <div class="bg-gray-900 text-white text-xs rounded py-1 px-2 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($day['trip_date'])->format('d/m') }}: {{ $day['total_trips'] }} trips
                                        <br>✓ {{ $day['completed'] }} selesai
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    {{-- X-axis labels --}}
                    <div class="flex justify-between mt-2 text-xs text-gray-500">
                        @foreach($dailyTrendData as $index => $day)
                            @if($index % 2 == 0 || count($dailyTrendData) <= 7)
                                <span class="flex-1 text-center">{{ \Carbon\Carbon::parse($day['trip_date'])->format('d/m') }}</span>
                            @else
                                <span class="flex-1"></span>
                            @endif
                        @endforeach
                    </div>
                </div>
                {{-- Legend --}}
                <div class="mt-4 flex justify-center gap-4 text-sm">
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-blue-500 rounded mr-2"></div>
                        <span class="text-gray-600 dark:text-gray-400">Total Trips</span>
                    </div>
                </div>
                @else
                <div class="h-64 flex items-center justify-center text-gray-500">
                    <p>Tidak ada data trend</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Type Distribution Pie Chart --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    🥧 Distribusi Tipe Dispatch
                </h3>
            </div>
            <div class="p-6">
                @if(count($typeDistribution ?? []) > 0)
                @php
                    $totalType = collect($typeDistribution)->sum('count') ?: 1;
                    $colors = ['bg-blue-500', 'bg-green-500', 'bg-amber-500', 'bg-purple-500', 'bg-red-500', 'bg-teal-500', 'bg-pink-500', 'bg-indigo-500'];
                @endphp
                <div class="flex items-center gap-6">
                    {{-- Donut Chart Simulation --}}
                    <div class="relative w-40 h-40 flex-shrink-0">
                        <svg viewBox="0 0 36 36" class="w-40 h-40 transform -rotate-90">
                            @php
                                $offset = 0;
                            @endphp
                            @foreach($typeDistribution as $index => $type)
                                @php
                                    $percentage = ($type['count'] / $totalType) * 100;
                                    $strokeDasharray = $percentage . ' ' . (100 - $percentage);
                                    $colorClass = $colors[$index % count($colors)];
                                    $strokeColor = match($colorClass) {
                                        'bg-blue-500' => '#3b82f6',
                                        'bg-green-500' => '#22c55e',
                                        'bg-amber-500' => '#f59e0b',
                                        'bg-purple-500' => '#a855f7',
                                        'bg-red-500' => '#ef4444',
                                        'bg-teal-500' => '#14b8a6',
                                        'bg-pink-500' => '#ec4899',
                                        'bg-indigo-500' => '#6366f1',
                                        default => '#6b7280',
                                    };
                                @endphp
                                <circle 
                                    cx="18" cy="18" r="15.915"
                                    fill="none"
                                    stroke="{{ $strokeColor }}"
                                    stroke-width="3.5"
                                    stroke-dasharray="{{ $strokeDasharray }}"
                                    stroke-dashoffset="{{ -$offset }}"
                                    class="transition-all duration-300"
                                />
                                @php
                                    $offset += $percentage;
                                @endphp
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <div class="text-center">
                                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ count($typeDistribution) }}</p>
                                <p class="text-xs text-gray-500">Types</p>
                            </div>
                        </div>
                    </div>
                    
                    {{-- Legend --}}
                    <div class="flex-1 space-y-2 max-h-40 overflow-y-auto">
                        @foreach($typeDistribution as $index => $type)
                            @php
                                $percentage = round(($type['count'] / $totalType) * 100, 1);
                            @endphp
                            <div class="flex items-center justify-between text-sm">
                                <div class="flex items-center">
                                    <div class="w-3 h-3 {{ $colors[$index % count($colors)] }} rounded-full mr-2"></div>
                                    <span class="text-gray-700 dark:text-gray-300 truncate max-w-32">{{ $type['type'] }}</span>
                                </div>
                                <span class="text-gray-500 ml-2">{{ number_format($type['count']) }} ({{ $percentage }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @else
                <div class="h-40 flex items-center justify-center text-gray-500">
                    <p>Tidak ada data tipe</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Warehouse Comparison --}}
    @if(count($warehouseComparison ?? []) > 0)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mb-6">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                🏭 Perbandingan Warehouse (30 Hari)
            </h3>
        </div>
        <div class="p-6">
            @php
                $maxWarehouseTrips = max(array_column($warehouseComparison, 'total_trips')) ?: 1;
            @endphp
            <div class="space-y-4">
                @foreach($warehouseComparison as $wh)
                    @php
                        $percentage = ($wh['total_trips'] / $maxWarehouseTrips) * 100;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate max-w-xs">{{ $wh['warehouse'] }}</span>
                            <div class="flex items-center space-x-4 text-sm text-gray-500">
                                <span>{{ number_format($wh['total_trips']) }} trips</span>
                                <span>{{ number_format($wh['total_invoices']) }} inv</span>
                                <span class="font-medium text-gray-900 dark:text-white">Rp {{ number_format(($wh['total_value'] ?? 0) / 1000000, 1) }}M</span>
                            </div>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                            <div class="bg-gradient-to-r from-blue-500 to-indigo-500 h-2 rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Main Content Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Today's Trips List --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        🚛 Trip Tanggal {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}
                    </h3>
                    <span class="text-sm text-gray-500">{{ count($todayTrips) }} trips</span>
                </div>
            </div>
            <div class="max-h-96 overflow-y-auto">
                @forelse($todayTrips as $index => $trip)
                    <div 
                        wire:key="trip-{{ $index }}"
                        class="p-4 border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700/30 cursor-pointer transition-colors"
                        wire:click="openInvoiceModal('{{ addslashes($trip['trip_code']) }}')"
                    >
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2">
                                    <span class="font-mono text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $trip['trip_code'] }}
                                    </span>
                                    @php
                                        $statusColor = match($trip['status']) {
                                            'Close' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                            'Open' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                                            'PLANING' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                            'Reschedule' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full {{ $statusColor }}">
                                        {{ $trip['status'] }}
                                    </span>
                                </div>
                                <div class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    <span class="inline-flex items-center">
                                        <x-heroicon-o-building-office class="w-4 h-4 mr-1"/>
                                        {{ $trip['warehouse'] }}
                                    </span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-3 text-sm">
                                    <span class="inline-flex items-center text-gray-600 dark:text-gray-400">
                                        <x-heroicon-o-truck class="w-4 h-4 mr-1"/>
                                        {{ $trip['vehicle'] }}
                                    </span>
                                    <span class="inline-flex items-center text-gray-600 dark:text-gray-400">
                                        <x-heroicon-o-user class="w-4 h-4 mr-1"/>
                                        {{ $trip['driver'] }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ $trip['invoice_count'] }} invoice
                                </div>
                                <div class="text-xs text-gray-500">
                                    Rp {{ number_format($trip['total_value'], 0, ',', '.') }}
                                </div>
                                @if($trip['cancel_count'] > 0)
                                    <div class="text-xs text-red-500">
                                        {{ $trip['cancel_count'] }} cancel
                                    </div>
                                @endif
                                <div class="text-xs text-blue-500 mt-1">
                                    Klik untuk detail →
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-inbox class="w-12 h-12 mx-auto mb-2 opacity-50"/>
                        <p>Tidak ada trip pada tanggal ini</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Status Distribution --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    📊 Status Distribution (30 Hari Terakhir)
                </h3>
            </div>
            <div class="p-6">
                @php
                    $totalCount = collect($statusDistribution)->sum('count') ?: 1;
                @endphp
                @forelse($statusDistribution as $status)
                    @php
                        $percentage = round(($status['count'] / $totalCount) * 100, 1);
                        $barColor = match($status['status']) {
                            'Close' => 'bg-green-500',
                            'Open' => 'bg-amber-500',
                            'PLANING' => 'bg-blue-500',
                            'Reschedule' => 'bg-red-500',
                            default => 'bg-gray-500',
                        };
                    @endphp
                    <div class="mb-4">
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $status['status'] }}</span>
                            <span class="text-sm text-gray-500">
                                {{ number_format($status['count']) }} ({{ $percentage }}%)
                            </span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                            <div class="{{ $barColor }} h-3 rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Rp {{ number_format($status['total_value'] ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <div class="text-center text-gray-500 dark:text-gray-400 py-8">
                        <p>Tidak ada data status</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Vehicle & Driver Performance --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Vehicle Summary --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    🚗 Vehicle Performance (30 Hari)
                </h3>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 sticky top-0">
                        <tr>
                            <th class="text-left py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Vehicle</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Trips</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Invoice</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vehicleSummary as $vehicle)
                            <tr class="border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $vehicle['vehicle'] }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $vehicle['completed'] }} selesai, {{ $vehicle['active'] }} aktif
                                    </div>
                                </td>
                                <td class="text-right py-3 px-4 text-gray-700 dark:text-gray-300">
                                    {{ number_format($vehicle['trip_count']) }}
                                </td>
                                <td class="text-right py-3 px-4 text-gray-700 dark:text-gray-300">
                                    {{ number_format($vehicle['total_invoices']) }}
                                </td>
                                <td class="text-right py-3 px-4 text-gray-700 dark:text-gray-300">
                                    <span class="text-xs">Rp</span> {{ number_format($vehicle['total_value'] ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-gray-500 dark:text-gray-400">
                                    Tidak ada data vehicle
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Driver Performance --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    👨‍✈️ Driver Performance (30 Hari)
                </h3>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 sticky top-0">
                        <tr>
                            <th class="text-left py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Driver</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Trips</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Avg Inv</th>
                            <th class="text-right py-3 px-4 font-semibold text-gray-600 dark:text-gray-400">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($driverPerformance as $driver)
                            <tr class="border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $driver['driver'] }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $driver['completed'] }}/{{ $driver['trip_count'] }} selesai
                                    </div>
                                </td>
                                <td class="text-right py-3 px-4 text-gray-700 dark:text-gray-300">
                                    {{ number_format($driver['trip_count']) }}
                                </td>
                                <td class="text-right py-3 px-4 text-gray-700 dark:text-gray-300">
                                    {{ number_format($driver['avg_invoices_per_trip'] ?? 0, 1) }}
                                </td>
                                <td class="text-right py-3 px-4 text-gray-700 dark:text-gray-300">
                                    <span class="text-xs">Rp</span> {{ number_format($driver['total_value'] ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-gray-500 dark:text-gray-400">
                                    Tidak ada data driver
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Loading indicator --}}
    <div wire:loading.flex wire:target="refreshData,updatedSelectedArea,updatedSelectedDate" class="fixed inset-0 bg-black/20 dark:bg-black/40 items-center justify-center z-50">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-6 shadow-xl">
            <div class="flex items-center space-x-3">
                <svg class="animate-spin h-6 w-6 text-primary-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-gray-700 dark:text-gray-300">Loading data...</span>
            </div>
        </div>
    </div>

    {{-- Invoice Detail Modal using Alpine.js --}}
    <div 
        x-data="{ 
            open: @entangle('showInvoiceModal'),
        }"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[100] overflow-y-auto"
        aria-labelledby="modal-title" 
        role="dialog" 
        aria-modal="true"
    >
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:p-0">
            {{-- Background overlay --}}
            <div 
                x-show="open"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/75 transition-opacity" 
                @click="$wire.closeInvoiceModal()"
            ></div>

            {{-- Modal panel --}}
            <div 
                x-show="open"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-4xl sm:w-full"
                @click.away="$wire.closeInvoiceModal()"
            >
                {{-- Header --}}
                <div class="bg-gray-50 dark:bg-gray-700 px-6 py-4 border-b border-gray-200 dark:border-gray-600">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white" id="modal-title">
                                📋 Detail Invoice - {{ $selectedTripCode }}
                            </h3>
                            @if(!empty($selectedTripInfo))
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                {{ $selectedTripInfo['vehicle'] ?? '-' }} • {{ $selectedTripInfo['driver'] ?? '-' }} • {{ $selectedTripInfo['warehouse'] ?? '-' }}
                            </p>
                            @endif
                        </div>
                        <button @click="$wire.closeInvoiceModal()" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                            <x-heroicon-o-x-mark class="w-6 h-6"/>
                        </button>
                    </div>
                </div>

                {{-- Trip Summary --}}
                @if(!empty($selectedTripInfo))
                <div class="px-6 py-4 bg-blue-50 dark:bg-blue-900/20 border-b border-gray-200 dark:border-gray-600">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Status</p>
                            @php
                                $statusColor = match($selectedTripInfo['status'] ?? '') {
                                    'Close' => 'text-green-600 dark:text-green-400',
                                    'Open' => 'text-amber-600 dark:text-amber-400',
                                    'PLANING' => 'text-blue-600 dark:text-blue-400',
                                    default => 'text-gray-600 dark:text-gray-400',
                                };
                            @endphp
                            <p class="font-semibold {{ $statusColor }}">{{ $selectedTripInfo['status'] ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Total Invoice</p>
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $selectedTripInfo['invoice_count'] ?? 0 }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Total Value</p>
                            <p class="font-semibold text-gray-900 dark:text-white">Rp {{ number_format($selectedTripInfo['total_value'] ?? 0, 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">KM (Awal - Akhir)</p>
                            <p class="font-semibold text-gray-900 dark:text-white">
                                {{ number_format($selectedTripInfo['km_start'] ?? 0) }} - {{ number_format($selectedTripInfo['km_end'] ?? 0) }}
                            </p>
                        </div>
                    </div>
                    @if(($selectedTripInfo['cancel_count'] ?? 0) > 0 || ($selectedTripInfo['partial_count'] ?? 0) > 0 || ($selectedTripInfo['cash_count'] ?? 0) > 0)
                    <div class="mt-3 flex gap-4 text-sm">
                        @if(($selectedTripInfo['cash_count'] ?? 0) > 0)
                            <span class="text-green-600 dark:text-green-400">✓ {{ $selectedTripInfo['cash_count'] }} Cash</span>
                        @endif
                        @if(($selectedTripInfo['cancel_count'] ?? 0) > 0)
                            <span class="text-red-600 dark:text-red-400">✗ {{ $selectedTripInfo['cancel_count'] }} Cancel</span>
                        @endif
                        @if(($selectedTripInfo['partial_count'] ?? 0) > 0)
                            <span class="text-amber-600 dark:text-amber-400">⚠ {{ $selectedTripInfo['partial_count'] }} Partial</span>
                        @endif
                    </div>
                    @endif
                </div>
                @endif

                {{-- Invoice List --}}
                <div class="px-6 py-4 max-h-96 overflow-y-auto">
                    @if(count($selectedTripInvoices) > 0)
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700 sticky top-0">
                            <tr>
                                <th class="text-left py-2 px-3 font-semibold text-gray-600 dark:text-gray-400">#</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-600 dark:text-gray-400">Invoice No</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-600 dark:text-gray-400">Retailer</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-600 dark:text-gray-400">Sales</th>
                                <th class="text-right py-2 px-3 font-semibold text-gray-600 dark:text-gray-400">Value</th>
                                <th class="text-center py-2 px-3 font-semibold text-gray-600 dark:text-gray-400">Status</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-600 dark:text-gray-400">POD Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($selectedTripInvoices as $index => $invoice)
                            <tr class="border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                <td class="py-2 px-3 text-gray-500">{{ $index + 1 }}</td>
                                <td class="py-2 px-3 font-mono text-gray-900 dark:text-white">{{ $invoice['invoice_no'] ?? '-' }}</td>
                                <td class="py-2 px-3 text-gray-700 dark:text-gray-300 truncate max-w-32">{{ $invoice['retailer'] ?? '-' }}</td>
                                <td class="py-2 px-3 text-gray-700 dark:text-gray-300 truncate max-w-24">{{ $invoice['sales'] ?? '-' }}</td>
                                <td class="py-2 px-3 text-right text-gray-900 dark:text-white">
                                    Rp {{ number_format($invoice['value'] ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-3 text-center">
                                    @php
                                        $invStatusColor = match($invoice['status'] ?? '') {
                                            'Close', 'Delivered', 'Cash' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                            'Open' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                                            'Cancel' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                            'Partial' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400',
                                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full {{ $invStatusColor }}">
                                        {{ $invoice['status'] ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-xs text-gray-500">
                                    {{ isset($invoice['pod_drv_time']) && $invoice['pod_drv_time'] ? \Carbon\Carbon::parse($invoice['pod_drv_time'])->format('H:i') : '-' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <td colspan="4" class="py-2 px-3 font-semibold text-gray-900 dark:text-white">Total</td>
                                <td class="py-2 px-3 text-right font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format(collect($selectedTripInvoices)->sum('value'), 0, ',', '.') }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                    @else
                    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-document class="w-12 h-12 mx-auto mb-2 opacity-50"/>
                        <p>Tidak ada invoice ditemukan untuk trip ini</p>
                        <p class="text-xs mt-2">Trip Code: {{ $selectedTripCode }}</p>
                    </div>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="bg-gray-50 dark:bg-gray-700 px-6 py-3 flex justify-end">
                    <button 
                        @click="$wire.closeInvoiceModal()"
                        class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
