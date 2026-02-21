<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <span>{{ $this->getHeading() }}</span>
                
                {{-- Granularity Filter Buttons --}}
                <div class="flex items-center gap-1">
                    <button 
                        wire:click="setGranularity('year')"
                        class="px-2 py-1 text-xs font-medium rounded transition-colors
                            {{ $this->granularity === 'year' 
                                ? 'bg-primary-500 text-white' 
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600' }}"
                    >
                        Tahun
                    </button>
                    <button 
                        wire:click="setGranularity('month')"
                        class="px-2 py-1 text-xs font-medium rounded transition-colors
                            {{ $this->granularity === 'month' 
                                ? 'bg-primary-500 text-white' 
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600' }}"
                    >
                        Bulan
                    </button>
                    <button 
                        wire:click="setGranularity('week')"
                        class="px-2 py-1 text-xs font-medium rounded transition-colors
                            {{ $this->granularity === 'week' 
                                ? 'bg-primary-500 text-white' 
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600' }}"
                    >
                        Minggu
                    </button>
                    <button 
                        wire:click="setGranularity('day')"
                        class="px-2 py-1 text-xs font-medium rounded transition-colors
                            {{ $this->granularity === 'day' 
                                ? 'bg-primary-500 text-white' 
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600' }}"
                    >
                        Hari
                    </button>
                </div>
            </div>
        </x-slot>

        <div class="relative">
            {{-- Loading Overlay --}}
            <div wire:loading wire:target="setGranularity" class="absolute inset-0 bg-white/50 dark:bg-gray-900/50 z-10 flex items-center justify-center">
                <div class="flex items-center gap-2 bg-white dark:bg-gray-800 px-4 py-2 rounded-lg shadow-lg">
                    <svg class="w-5 h-5 text-primary-500 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Loading...</span>
                </div>
            </div>

            {{-- Chart --}}
            <div
                @if ($pollingInterval = $this->getPollingInterval())
                    wire:poll.{{ $pollingInterval }}="updateChartData"
                @endif
            >
                <canvas
                    x-data="{
                        chart: null,
                        init: function () {
                            let chart = this.initChart()

                            $wire.$on('updateChartData', async ({ data }) => {
                                chart.data = data
                                chart.update('resize')
                            })

                            $wire.on('filterApplied', async ({ data }) => {
                                chart.data = data
                                chart.update('resize')
                            })
                        },
                        initChart: function (data = null) {
                            return this.chart = new Chart($el, {
                                type: '{{ $this->getType() }}',
                                data: data ?? {{ json_encode($this->getCachedData()) }},
                                options: {{ json_encode($this->getOptions()) }} ?? {},
                            })
                        }
                    }"
                    wire:ignore
                    style="height: {{ $this->maxHeight ?? '300px' }}"
                ></canvas>
            </div>

            {{-- Summary Stats --}}
            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <div class="grid grid-cols-3 gap-4 text-center">
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Total Cash</div>
                        <div class="text-lg font-semibold text-emerald-600 dark:text-emerald-400">
                            @php
                                $data = $this->getCachedData();
                                $cashTotal = array_sum($data['datasets'][0]['data'] ?? []);
                            @endphp
                            Rp {{ number_format($cashTotal, 1) }} Jt
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Total Credit</div>
                        <div class="text-lg font-semibold text-amber-600 dark:text-amber-400">
                            @php
                                $creditTotal = array_sum($data['datasets'][1]['data'] ?? []);
                            @endphp
                            Rp {{ number_format($creditTotal, 1) }} Jt
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            Biaya Operasi 
                            <span class="text-gray-400 dark:text-gray-500">(Coming Soon)</span>
                        </div>
                        <div class="text-lg font-semibold text-gray-400 dark:text-gray-500">
                            Rp 0.0 Jt
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
