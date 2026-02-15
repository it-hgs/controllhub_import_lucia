@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Section --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-funnel class="w-5 h-5 text-gray-400" />
                    Filter Tracking
                </div>
            </x-slot>
            
            {{ $this->form }}
        </x-filament::section>
        
        @if($sku)
            @php
                $summary = $this->getSummary();
                $productName = $this->getProductName();
                $trackingData = $this->getTrackingData();
                $detailData = $this->getDetailData();
                $chartData = $this->getChartData();
            @endphp
            
            {{-- Header Info --}}
            <x-filament::section>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    {{-- SKU Info --}}
                    <div class="bg-gradient-to-br from-primary-50 to-primary-100 dark:from-primary-900/20 dark:to-primary-800/20 rounded-xl p-4">
                        <div class="text-sm font-medium text-primary-600 dark:text-primary-400 mb-1">SKU Code</div>
                        <div class="text-xl font-bold text-gray-900 dark:text-white font-mono">{{ $sku }}</div>
                        @if($productName)
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate" title="{{ $productName }}">{{ $productName }}</div>
                        @endif
                    </div>
                    
                    {{-- Area --}}
                    <div class="bg-gradient-to-br from-info-50 to-info-100 dark:from-info-900/20 dark:to-info-800/20 rounded-xl p-4">
                        <div class="text-sm font-medium text-info-600 dark:text-info-400 mb-1">Area</div>
                        <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ $this->getAreaName() }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                        </div>
                    </div>
                    
                    {{-- Period Info --}}
                    <div class="bg-gradient-to-br from-warning-50 to-warning-100 dark:from-warning-900/20 dark:to-warning-800/20 rounded-xl p-4">
                        <div class="text-sm font-medium text-warning-600 dark:text-warning-400 mb-1">Transaksi</div>
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary?->transaction_count ?? 0, 0, ',', '.') }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $summary?->active_days ?? 0 }} hari aktif</div>
                    </div>
                    
                    {{-- Net Change --}}
                    <div class="bg-gradient-to-br from-{{ ($summary?->net_change ?? 0) >= 0 ? 'success' : 'danger' }}-50 to-{{ ($summary?->net_change ?? 0) >= 0 ? 'success' : 'danger' }}-100 dark:from-{{ ($summary?->net_change ?? 0) >= 0 ? 'success' : 'danger' }}-900/20 dark:to-{{ ($summary?->net_change ?? 0) >= 0 ? 'success' : 'danger' }}-800/20 rounded-xl p-4">
                        <div class="text-sm font-medium text-{{ ($summary?->net_change ?? 0) >= 0 ? 'success' : 'danger' }}-600 dark:text-{{ ($summary?->net_change ?? 0) >= 0 ? 'success' : 'danger' }}-400 mb-1">Net Change</div>
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ ($summary?->net_change ?? 0) >= 0 ? '+' : '' }}{{ number_format($summary?->net_change ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </x-filament::section>
            
            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Total In --}}
                <x-filament::section>
                    <div class="text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-success-100 dark:bg-success-900/30 mb-3">
                            <x-heroicon-o-arrow-down-tray class="w-6 h-6 text-success-600 dark:text-success-400" />
                        </div>
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Stock In</div>
                        <div class="text-3xl font-bold text-success-600 dark:text-success-400">{{ number_format($summary?->total_in ?? 0, 0, ',', '.') }}</div>
                    </div>
                </x-filament::section>
                
                {{-- Total Out --}}
                <x-filament::section>
                    <div class="text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-danger-100 dark:bg-danger-900/30 mb-3">
                            <x-heroicon-o-arrow-up-tray class="w-6 h-6 text-danger-600 dark:text-danger-400" />
                        </div>
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Stock Out</div>
                        <div class="text-3xl font-bold text-danger-600 dark:text-danger-400">{{ number_format($summary?->total_out ?? 0, 0, ',', '.') }}</div>
                    </div>
                </x-filament::section>
                
                {{-- Balance --}}
                <x-filament::section>
                    <div class="text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-primary-100 dark:bg-primary-900/30 mb-3">
                            <x-heroicon-o-scale class="w-6 h-6 text-primary-600 dark:text-primary-400" />
                        </div>
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Selisih (In - Out)</div>
                        <div class="text-3xl font-bold {{ ($summary?->net_change ?? 0) >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }}">
                            {{ ($summary?->net_change ?? 0) >= 0 ? '+' : '' }}{{ number_format($summary?->net_change ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </x-filament::section>
            </div>
            
            {{-- Chart Section --}}
            @if(count($chartData['labels']) > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-chart-bar class="w-5 h-5 text-gray-400" />
                            Grafik Movement Harian
                        </div>
                    </x-slot>
                    
                    <div 
                        wire:ignore
                        x-data="{
                            chart: null,
                            init() {
                                this.loadChart();
                            },
                            loadChart() {
                                const ctx = this.$refs.movementChart;
                                if (!ctx) return;
                                
                                if (this.chart) {
                                    this.chart.destroy();
                                }
                                
                                this.chart = new Chart(ctx, {
                                    type: 'bar',
                                    data: {
                                        labels: {{ Js::from($chartData['labels']) }},
                                        datasets: [
                                            {
                                                label: 'Stock In',
                                                data: {{ Js::from($chartData['in']) }},
                                                backgroundColor: 'rgba(34, 197, 94, 0.7)',
                                                borderColor: 'rgba(34, 197, 94, 1)',
                                                borderWidth: 1
                                            },
                                            {
                                                label: 'Stock Out',
                                                data: {{ Js::from($chartData['out']) }},
                                                backgroundColor: 'rgba(239, 68, 68, 0.7)',
                                                borderColor: 'rgba(239, 68, 68, 1)',
                                                borderWidth: 1
                                            }
                                        ]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                position: 'top',
                                            }
                                        },
                                        scales: {
                                            y: {
                                                beginAtZero: true,
                                                ticks: {
                                                    callback: function(value) {
                                                        return value.toLocaleString('id-ID');
                                                    }
                                                }
                                            }
                                        }
                                    }
                                });
                            }
                        }"
                        class="h-80"
                    >
                        <canvas x-ref="movementChart"></canvas>
                    </div>
                </x-filament::section>
            @endif
            
            {{-- Daily Summary Table --}}
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-calendar-days class="w-5 h-5 text-gray-400" />
                            Ringkasan Harian
                        </div>
                        <x-filament::badge color="info">
                            {{ $trackingData->count() }} hari
                        </x-filament::badge>
                    </div>
                </x-slot>
                
                @if($trackingData->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800/50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Tanggal</th>
                                    <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Stock In</th>
                                    <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Stock Out</th>
                                    <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Net Change</th>
                                    <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Transaksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($trackingData as $row)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                            {{ \Carbon\Carbon::parse($row->movement_date)->format('d/m/Y') }}
                                            <span class="text-xs text-gray-500 dark:text-gray-400 ml-1">
                                                ({{ \Carbon\Carbon::parse($row->movement_date)->translatedFormat('l') }})
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <span class="text-success-600 dark:text-success-400 font-semibold">
                                                +{{ number_format($row->total_in, 0, ',', '.') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <span class="text-danger-600 dark:text-danger-400 font-semibold">
                                                -{{ number_format($row->total_out, 0, ',', '.') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <span class="{{ $row->net_change >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }} font-bold">
                                                {{ $row->net_change >= 0 ? '+' : '' }}{{ number_format($row->net_change, 0, ',', '.') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">
                                            {{ number_format($row->transaction_count, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-100 dark:bg-gray-800 font-semibold">
                                <tr>
                                    <td class="px-4 py-3 text-gray-900 dark:text-white">TOTAL</td>
                                    <td class="px-4 py-3 text-right text-success-600 dark:text-success-400">
                                        +{{ number_format($trackingData->sum('total_in'), 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-danger-600 dark:text-danger-400">
                                        -{{ number_format($trackingData->sum('total_out'), 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right {{ $trackingData->sum('net_change') >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }}">
                                        {{ $trackingData->sum('net_change') >= 0 ? '+' : '' }}{{ number_format($trackingData->sum('net_change'), 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">
                                        {{ number_format($trackingData->sum('transaction_count'), 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-calendar-days class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>Tidak ada data movement untuk periode ini</p>
                    </div>
                @endif
            </x-filament::section>
            
            {{-- Detail Transactions --}}
            <x-filament::section collapsible collapsed>
                <x-slot name="heading">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-document-text class="w-5 h-5 text-gray-400" />
                            Detail Transaksi
                        </div>
                        <x-filament::badge color="gray">
                            {{ $detailData->count() }} transaksi (max 200)
                        </x-filament::badge>
                    </div>
                </x-slot>
                
                @if($detailData->count() > 0)
                    <div class="overflow-x-auto max-h-96">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800/50 sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Tanggal</th>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Area</th>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Rack</th>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Type</th>
                                    <th class="px-3 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">In</th>
                                    <th class="px-3 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">Out</th>
                                    <th class="px-3 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">Stock After</th>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Reference</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($detailData as $row)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                                        <td class="px-3 py-2 text-gray-900 dark:text-white whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($row->transaction_date)->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="px-3 py-2 text-gray-500 dark:text-gray-400">
                                            {{ $row->area_code }}
                                        </td>
                                        <td class="px-3 py-2 font-mono text-xs text-gray-500 dark:text-gray-400">
                                            {{ $row->rack_code }}
                                        </td>
                                        <td class="px-3 py-2">
                                            @php
                                                $typeColors = [
                                                    'STOCK_IN' => 'success',
                                                    'STOCK_OUT' => 'danger',
                                                    'RETURN' => 'warning',
                                                    'ADJUSTMENT' => 'info',
                                                    'TRANSIT' => 'gray',
                                                    'OTHER' => 'gray',
                                                ];
                                                $color = $typeColors[$row->movement_type] ?? 'gray';
                                            @endphp
                                            <x-filament::badge size="sm" :color="$color">
                                                {{ $row->movement_type }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2 text-right text-success-600 dark:text-success-400">
                                            {{ $row->qty_in > 0 ? '+' . number_format($row->qty_in, 0, ',', '.') : '-' }}
                                        </td>
                                        <td class="px-3 py-2 text-right text-danger-600 dark:text-danger-400">
                                            {{ $row->qty_out > 0 ? '-' . number_format($row->qty_out, 0, ',', '.') : '-' }}
                                        </td>
                                        <td class="px-3 py-2 text-right font-semibold text-gray-900 dark:text-white">
                                            {{ number_format($row->stock_after, 0, ',', '.') }}
                                        </td>
                                        <td class="px-3 py-2 text-xs text-gray-500 dark:text-gray-400 truncate max-w-[150px]" title="{{ $row->ref_code }}">
                                            {{ $row->ref_code ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-document-text class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>Tidak ada detail transaksi</p>
                    </div>
                @endif
            </x-filament::section>
            
        @else
            {{-- Empty State --}}
            <x-filament::section>
                <div class="text-center py-12">
                    <x-heroicon-o-magnifying-glass class="w-16 h-16 mx-auto text-gray-400 mb-4" />
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Masukkan Kode SKU</h3>
                    <p class="text-gray-500 dark:text-gray-400">Masukkan kode SKU pada filter di atas untuk melihat tracking movement stock.</p>
                </div>
            </x-filament::section>
        @endif
    </div>
    
</x-filament-panels::page>
