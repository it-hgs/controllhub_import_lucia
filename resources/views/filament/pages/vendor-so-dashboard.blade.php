<x-filament-panels::page>
    @php
        $formatRp = function($value) {
            if ($value >= 1000000000) return 'Rp ' . number_format($value / 1000000000, 1, ',', '.') . ' M';
            if ($value >= 1000000) return 'Rp ' . number_format($value / 1000000, 1, ',', '.') . ' Jt';
            if ($value >= 1000) return 'Rp ' . number_format($value / 1000, 1, ',', '.') . ' Rb';
            return 'Rp ' . number_format($value, 0, ',', '.');
        };
    @endphp

    <div x-data="{ loaded: false }" x-init="$nextTick(() => { $wire.loadDashboardData(); loaded = true; })"></div>

    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-purple-500 to-violet-600 flex items-center justify-center shadow-md">
                <span class="text-lg font-bold text-white">{{ mb_substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">{{ auth()->user()->name ?? 'User' }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Welcome back to Import Dashboard</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                <x-heroicon-o-magnifying-glass class="w-5 h-5 text-gray-500" />
            </button>
            <button class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                <x-heroicon-o-bell class="w-5 h-5 text-gray-500" />
            </button>

            {{-- Date Filter --}}
            <div class="flex items-center gap-1.5" x-data="{ showRange: false }">
                <div class="relative flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-purple-400 dark:hover:border-purple-500 transition cursor-pointer group">
                    <x-heroicon-o-calendar class="w-4 h-4 text-purple-500" />
                    <input
                        type="date"
                        wire:model.live="filterDate"
                        class="bg-transparent border-0 p-0 text-sm text-gray-600 dark:text-gray-400 focus:ring-0 focus:outline-none cursor-pointer w-[110px]"
                        title="Filter tanggal mulai"
                    />
                    @if(!$filterDate)
                        <span class="absolute inset-0 flex items-center justify-center text-sm text-gray-500 dark:text-gray-400 pointer-events-none pl-7">
                            {{ now()->format('d M Y') }}
                        </span>
                    @endif
                </div>

                @if($filterDate)
                <span class="text-xs text-gray-400">s/d</span>
                <div class="relative flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-purple-400 dark:hover:border-purple-500 transition cursor-pointer">
                    <x-heroicon-o-calendar class="w-4 h-4 text-purple-500" />
                    <input
                        type="date"
                        wire:model.live="filterDateEnd"
                        class="bg-transparent border-0 p-0 text-sm text-gray-600 dark:text-gray-400 focus:ring-0 focus:outline-none cursor-pointer w-[110px]"
                        title="Filter tanggal akhir (opsional)"
                    />
                </div>
                @endif

                @if($filterDate)
                <button
                    wire:click="clearDateFilter"
                    class="p-2 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 hover:bg-red-100 dark:hover:bg-red-900/40 transition"
                    title="Hapus filter tanggal"
                >
                    <x-heroicon-o-x-mark class="w-4 h-4 text-red-500" />
                </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Active Filter Banner --}}
    @if($filterDate)
    <div class="mb-4 px-4 py-2.5 rounded-lg bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <x-heroicon-o-funnel class="w-4 h-4 text-purple-500" />
            <span class="text-sm text-purple-700 dark:text-purple-300 font-medium">
                Filter aktif:
                <span class="font-semibold">{{ \Carbon\Carbon::parse($filterDate)->format('d M Y') }}</span>
                @if($filterDateEnd)
                    <span class="mx-1">s/d</span>
                    <span class="font-semibold">{{ \Carbon\Carbon::parse($filterDateEnd)->format('d M Y') }}</span>
                @endif
            </span>
        </div>
        <button wire:click="clearDateFilter" class="text-xs text-purple-600 dark:text-purple-400 hover:underline font-medium">Hapus Filter</button>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-chart-bar class="w-5 h-5 text-purple-500" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">Analisis Import</h3>
                </div>
                <span class="text-xs px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">Details</span>
            </div>
            @if($isLoading)
                <div class="animate-pulse space-y-3">
                    <div class="h-8 bg-gray-200 dark:bg-gray-700 rounded w-24"></div>
                    <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-32"></div>
                    <div class="h-28 bg-gray-200 dark:bg-gray-700 rounded mt-4"></div>
                </div>
            @else
                <div class="mb-1">
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_imported']) }} <span class="text-base font-normal text-gray-400">SO</span></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total imported</p>
                </div>
                <div class="flex items-center gap-2 mb-4 text-sm">
                    <span class="inline-flex items-center gap-1 text-purple-600 dark:text-purple-400">
                        <x-heroicon-s-chart-bar class="w-4 h-4" />
                        {{ number_format($stats['total_clean']) }} Tervalidasi
                    </span>
                </div>
                <div class="flex items-end gap-1.5 h-28">
                    @php $maxCount = max(array_column($dailyImports, 'count') ?: [1]); @endphp
                    @foreach($dailyImports as $day)
                        <div class="flex-1 flex flex-col items-center gap-1">
                            <span class="text-[9px] font-medium text-gray-500 dark:text-gray-400">{{ $day['count'] > 0 ? $day['count'] : '' }}</span>
                            <div class="w-full rounded-t bg-gradient-to-t from-purple-600 to-violet-400 transition-all duration-700 min-h-[4px]"
                                 style="height: {{ $maxCount > 0 ? max(($day['count'] / $maxCount) * 100, 4) : 4 }}%"></div>
                            <span class="text-[10px] text-gray-400">{{ $day['short'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-arrows-right-left class="w-5 h-5 text-purple-500" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">Pipeline SO</h3>
                </div>
                <span class="text-xs px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">History</span>
            </div>
            @if($isLoading)
                <div class="animate-pulse space-y-3">
                    <div class="h-6 bg-gray-200 dark:bg-gray-700 rounded w-full"></div>
                    <div class="h-16 bg-gray-200 dark:bg-gray-700 rounded"></div>
                    <div class="space-y-2"><div class="h-6 bg-gray-200 dark:bg-gray-700 rounded"></div><div class="h-6 bg-gray-200 dark:bg-gray-700 rounded"></div></div>
                </div>
            @else
                <div class="px-3 py-2 rounded-lg bg-purple-50 dark:bg-purple-900/20 border border-purple-100 dark:border-purple-800 mb-4 flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-purple-500 animate-pulse"></div>
                    <span class="text-sm font-medium text-purple-700 dark:text-purple-300">SO Import Active</span>
                </div>
                <div class="text-center mb-4">
                    <p class="text-xs uppercase tracking-wider text-gray-400 mb-1">PENDING</p>
                    <p class="text-4xl font-bold text-gray-900 dark:text-white font-mono">{{ number_format($stats['total_pending']) }}</p>
                    <p class="text-sm text-gray-500 mt-1">{{ $formatRp($stats['total_imported_value']) }}</p>
                </div>
                <div class="space-y-1.5">
                    @foreach($pipeline as $step)
                        <div class="flex items-center justify-between px-3 py-1.5 rounded-lg {{ $step['bg'] }}">
                            <span class="text-xs font-medium {{ $step['text'] }}">{{ $step['label'] }}</span>
                            <span class="text-sm font-bold {{ $step['bold'] }}">{{ number_format($step['count']) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 lg:row-span-2">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-clipboard-document-check class="w-5 h-5 text-purple-500" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">Status Validasi</h3>
                </div>
                <span class="text-xs px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">See All</span>
            </div>
            @if($isLoading)
                <div class="animate-pulse space-y-4">
                    @for($i = 0; $i < 6; $i++)
                    <div class="flex items-center gap-3"><div class="w-9 h-9 rounded-full bg-gray-200 dark:bg-gray-700"></div><div class="flex-1 space-y-1"><div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-3/4"></div><div class="h-3 bg-gray-200 dark:bg-gray-700 rounded w-1/2"></div></div></div>
                    @endfor
                </div>
            @else
                @php
                    $issueItems = collect($recentValidations)->where('is_clean', false);
                    $cleanItems = collect($recentValidations)->where('is_clean', true);
                @endphp
                @if($issueItems->count() > 0)
                <div class="mb-5">
                    <p class="text-xs uppercase tracking-wider text-gray-400 mb-3 font-semibold">Ada Masalah</p>
                    <div class="space-y-3">
                        @foreach($issueItems->take(4) as $so)
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                                <x-heroicon-s-exclamation-triangle class="w-4 h-4 text-red-500" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $so['so_number'] }}</p>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300 flex-shrink-0">{{ $so['issues'][0] ?? 'Error' }}</span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $so['retailer'] }}</p>
                            </div>
                            <p class="text-[10px] text-red-400 font-medium flex-shrink-0">{{ $so['validated_at'] }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                @if($cleanItems->count() > 0)
                <div>
                    <p class="text-xs uppercase tracking-wider text-gray-400 mb-3 font-semibold">Aman Dikirim</p>
                    <div class="space-y-3">
                        @foreach($cleanItems->take(5) as $so)
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center flex-shrink-0">
                                <x-heroicon-s-check-circle class="w-4 h-4 text-green-500" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $so['so_number'] }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $so['retailer'] }}</p>
                            </div>
                            <p class="text-[10px] text-green-500 font-medium flex-shrink-0">{{ $so['validated_at'] }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                @if(count($recentValidations) === 0)
                <div class="text-center py-10 text-gray-400">
                    <x-heroicon-o-clipboard-document class="w-12 h-12 mx-auto mb-2 opacity-40" />
                    <p class="text-sm">Belum ada validasi</p>
                </div>
                @endif
            @endif
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-chart-pie class="w-5 h-5 text-purple-500" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">Progress Import</h3>
                </div>
                <span class="text-xs px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">See All</span>
            </div>
            @if($isLoading)
                <div class="animate-pulse flex items-center gap-4">
                    <div class="w-20 h-20 rounded-full bg-gray-200 dark:bg-gray-700"></div>
                    <div class="space-y-2 flex-1"><div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-3/4"></div><div class="h-3 bg-gray-200 dark:bg-gray-700 rounded"></div></div>
                </div>
            @else
                <div class="flex items-center gap-5">
                    <div class="relative w-24 h-24 flex-shrink-0">
                        <svg class="w-24 h-24 transform -rotate-90" viewBox="0 0 36 36">
                            <circle cx="18" cy="18" r="14" fill="none" stroke="currentColor" class="text-gray-100 dark:text-gray-700" stroke-width="3.5"/>
                            <circle cx="18" cy="18" r="14" fill="none" stroke="url(#soProgressGrad)" stroke-width="3.5" stroke-linecap="round"
                                    stroke-dasharray="{{ ($importSummary['clean_rate'] ?? 0) * 0.88 }}, 88"/>
                            <defs>
                                <linearGradient id="soProgressGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#8b5cf6"/>
                                    <stop offset="100%" stop-color="#a78bfa"/>
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-lg font-bold text-gray-900 dark:text-white">{{ $importSummary['clean_rate'] ?? 0 }}%</span>
                        </div>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">SO Aman Dikirim</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">{{ number_format($stats['total_clean']) }} OK dari {{ number_format($stats['total_pending']) }} pending. Siap generate invoice.</p>
                        <a href="#" class="text-xs text-purple-600 dark:text-purple-400 font-medium mt-2 inline-block hover:underline">Lihat SO &rarr;</a>
                    </div>
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-xs uppercase tracking-wider text-gray-400 mb-4 font-semibold">TOP SKU REJECTED</p>
            @if($isLoading)
                <div class="animate-pulse space-y-4">
                    @for($i = 0; $i < 4; $i++)
                    <div class="flex items-center gap-3"><div class="w-2 h-2 rounded-full bg-gray-200 dark:bg-gray-700"></div><div class="h-4 bg-gray-200 dark:bg-gray-700 rounded flex-1"></div></div>
                    @endfor
                </div>
            @else
                <div class="space-y-3.5">
                    @forelse($topRejectedSkus as $sku)
                    <div class="flex items-center gap-3">
                        <div class="w-2 h-2 rounded-full bg-red-400 flex-shrink-0"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ Str::limit($sku['name'], 28) }}</p>
                            <p class="text-[10px] text-gray-400 font-mono">{{ $sku['sku'] }}</p>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <span class="text-sm font-bold text-red-500">{{ $sku['count'] }}&times;</span>
                            <x-heroicon-o-ellipsis-vertical class="w-4 h-4 text-gray-300 dark:text-gray-600" />
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-6 text-gray-400">
                        <x-heroicon-o-check-circle class="w-10 h-10 mx-auto mb-1 opacity-40" />
                        <p class="text-xs">Tidak ada SKU rejected</p>
                    </div>
                    @endforelse
                </div>
            @endif
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5" x-data="{ activeTab: 'type' }">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-x-circle class="w-5 h-5 text-red-500" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">Rejection Detail</h3>
                </div>
            </div>
            <div class="flex gap-1 mb-4 bg-gray-100 dark:bg-gray-700/50 rounded-lg p-1">
                <button @click="activeTab = 'type'" :class="activeTab === 'type' ? 'bg-white dark:bg-gray-600 shadow-sm text-purple-700 dark:text-purple-300' : 'text-gray-500 dark:text-gray-400'" class="flex-1 text-xs font-medium py-1.5 px-3 rounded-md transition">Per Tipe</button>
                <button @click="activeTab = 'store'" :class="activeTab === 'store' ? 'bg-white dark:bg-gray-600 shadow-sm text-purple-700 dark:text-purple-300' : 'text-gray-500 dark:text-gray-400'" class="flex-1 text-xs font-medium py-1.5 px-3 rounded-md transition">Per Toko</button>
            </div>
            @if($isLoading)
                <div class="animate-pulse space-y-3">@for($i = 0; $i < 4; $i++)<div class="h-5 bg-gray-200 dark:bg-gray-700 rounded"></div>@endfor</div>
            @else
                <div x-show="activeTab === 'type'" class="space-y-3">
                    @forelse($rejectionTypes as $type)
                    <div class="flex items-center justify-between py-1">
                        <div class="flex items-center gap-2.5">
                            <div class="w-3 h-3 rounded-full {{ $type['dot'] }}"></div>
                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ $type['label'] }}</span>
                        </div>
                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($type['count']) }}</span>
                    </div>
                    @empty
                    <p class="text-sm text-gray-400 text-center py-4">Tidak ada data</p>
                    @endforelse
                    @if(count($rejectionTypes) > 0)
                    <div class="pt-3 mt-2 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                        <span class="text-xs text-gray-400">Total</span>
                        <span class="text-sm font-bold text-red-600 dark:text-red-400">{{ number_format($stats['total_rejected']) }}</span>
                    </div>
                    @endif
                </div>
                <div x-show="activeTab === 'store'" x-cloak class="space-y-3">
                    @forelse($topRejectedStores as $store)
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center flex-shrink-0">
                            <span class="text-[10px] font-bold text-purple-600 dark:text-purple-400">{{ mb_substr($store['name'], 0, 1) }}</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ Str::limit($store['name'], 22) }}</p>
                            <p class="text-[10px] text-gray-400 font-mono">{{ $store['code'] }}</p>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300">{{ $store['count'] }} SKU</span>
                    </div>
                    @empty
                    <p class="text-sm text-gray-400 text-center py-4">Tidak ada data</p>
                    @endforelse
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-arrow-trending-up class="w-5 h-5 text-purple-500" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">Trend Import</h3>
                </div>
            </div>
            @if($isLoading)
                <div class="animate-pulse h-44 bg-gray-200 dark:bg-gray-700 rounded"></div>
            @else
                <div class="h-44" x-data="{
                    labels: @js(array_column($dailyImports, 'label')),
                    counts: @js(array_column($dailyImports, 'count')),
                    values: @js(array_column($dailyImports, 'value')),
                }" x-init="
                    if (typeof Chart !== 'undefined') {
                        new Chart($refs.soTrendChart, {
                            type: 'line',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'SO Count',
                                    data: counts,
                                    borderColor: '#8b5cf6',
                                    backgroundColor: 'rgba(139, 92, 246, 0.08)',
                                    fill: true, tension: 0.4,
                                    pointRadius: 3, pointBackgroundColor: '#8b5cf6', borderWidth: 2,
                                }, {
                                    label: 'Nilai (Jt Rp)',
                                    data: values,
                                    borderColor: '#22c55e',
                                    backgroundColor: 'rgba(34, 197, 94, 0.05)',
                                    fill: true, tension: 0.4,
                                    pointRadius: 3, pointBackgroundColor: '#22c55e', borderWidth: 2,
                                }]
                            },
                            options: {
                                responsive: true, maintainAspectRatio: false,
                                plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 8, usePointStyle: true, pointStyle: 'circle', font: { size: 10 }, padding: 15 } } },
                                scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, ticks: { font: { size: 10 } } }, x: { grid: { display: false }, ticks: { font: { size: 9 } } } }
                            }
                        });
                    }
                ">
                    <canvas x-ref="soTrendChart"></canvas>
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-folder-open class="w-5 h-5 text-purple-500" />
                    <h3 class="font-semibold text-gray-900 dark:text-white">Ringkasan Import</h3>
                </div>
                <span class="text-xs px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">See All</span>
            </div>
            @if($isLoading)
                <div class="animate-pulse space-y-3">@for($i = 0; $i < 6; $i++)<div class="h-4 bg-gray-200 dark:bg-gray-700 rounded"></div>@endfor</div>
            @else
                <div class="space-y-4">
                    <div>
                        <p class="text-xs text-gray-400 mb-1">Status</p>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">Import Pipeline</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-300">Active</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-xs text-gray-400">Total SO</p>
                            <p class="text-lg font-bold text-gray-900 dark:text-white">{{ number_format($importSummary['total_so'] ?? 0) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400">Clean Rate</p>
                            <p class="text-lg font-bold {{ ($importSummary['clean_rate'] ?? 0) >= 80 ? 'text-green-600' : (($importSummary['clean_rate'] ?? 0) >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ $importSummary['clean_rate'] ?? 0 }}%</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Unit Bisnis</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $importSummary['unit_bisnis'] ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Total Nilai</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $formatRp($importSummary['total_value'] ?? 0) }}</p>
                    </div>
                    <div class="pt-3 border-t border-gray-100 dark:border-gray-700 space-y-2">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-calendar class="w-4 h-4 text-gray-400 flex-shrink-0" />
                            <span class="text-xs text-gray-500 dark:text-gray-400">Import terakhir: {{ $importSummary['latest_import'] ?? '-' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-x-circle class="w-4 h-4 text-red-400 flex-shrink-0" />
                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ number_format($importSummary['rejected'] ?? 0) }} SKU rejected total</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

    </div>
</x-filament-panels::page>