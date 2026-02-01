<x-filament-panels::page>
    @php
        // Helper function untuk format IDR yang smart
        function formatIdr($value) {
            if ($value >= 1000000000) {
                return 'Rp ' . number_format($value / 1000000000, 1, ',', '.') . ' M';
            } elseif ($value >= 1000000) {
                return 'Rp ' . number_format($value / 1000000, 1, ',', '.') . ' Jt';
            } elseif ($value >= 1000) {
                return 'Rp ' . number_format($value / 1000, 1, ',', '.') . ' Rb';
            } else {
                return 'Rp ' . number_format($value, 0, ',', '.');
            }
        }
    @endphp

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        {{-- Total Pending --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Pending</p>
                    <p class="text-2xl font-bold text-warning-600 dark:text-warning-400">{{ number_format($stats['total_pending']) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ formatIdr($stats['total_value_pending']) }}</p>
                </div>
                <div class="p-2 bg-warning-100 dark:bg-warning-900/30 rounded-lg">
                    <x-heroicon-o-clock class="w-6 h-6 text-warning-600 dark:text-warning-400" />
                </div>
            </div>
        </div>

        {{-- Urgent --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Urgent</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400">{{ number_format($stats['urgent_count']) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Melebihi limit kredit</p>
                </div>
                <div class="p-2 bg-red-100 dark:bg-red-900/30 rounded-lg">
                    <x-heroicon-o-exclamation-triangle class="w-6 h-6 text-red-600 dark:text-red-400" />
                </div>
            </div>
        </div>

        {{-- Approved Today --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Approved Today</p>
                    <p class="text-2xl font-bold text-success-600 dark:text-success-400">{{ number_format($stats['approved_today']) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total: {{ number_format($stats['total_approved']) }}</p>
                </div>
                <div class="p-2 bg-success-100 dark:bg-success-900/30 rounded-lg">
                    <x-heroicon-o-check-circle class="w-6 h-6 text-success-600 dark:text-success-400" />
                </div>
            </div>
        </div>

        {{-- Rejected Today --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rejected Today</p>
                    <p class="text-2xl font-bold text-danger-600 dark:text-danger-400">{{ number_format($stats['rejected_today']) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total: {{ number_format($stats['total_rejected']) }}</p>
                </div>
                <div class="p-2 bg-danger-100 dark:bg-danger-900/30 rounded-lg">
                    <x-heroicon-o-x-circle class="w-6 h-6 text-danger-600 dark:text-danger-400" />
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Summary --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700 mb-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Ringkasan Pending Approval</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($pendingSummary as $summary)
                <a href="{{ route('filament.admin.resources.so-approvals.index', ['activeTab' => $summary['type'] === 'urgent' ? 'urgent' : 'pending']) }}" 
                   class="block p-4 rounded-lg border-2 transition-all hover:shadow-md
                          @if($summary['color'] === 'info') border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-900/20 hover:border-blue-400
                          @elseif($summary['color'] === 'danger') border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 hover:border-red-400
                          @else border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/20 hover:border-gray-400
                          @endif">
                    <div class="flex items-center justify-between mb-2">
                        <span class="flex items-center gap-2">
                            @if($summary['icon'] === 'exclamation-triangle')
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 {{ $summary['color'] === 'danger' ? 'text-red-500' : 'text-blue-500' }}" />
                            @else
                                <x-heroicon-o-clock class="w-5 h-5 {{ $summary['color'] === 'danger' ? 'text-red-500' : 'text-blue-500' }}" />
                            @endif
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ $summary['name'] }}</span>
                        </span>
                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                               @if($summary['color'] === 'info') bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200
                               @elseif($summary['color'] === 'danger') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                               @else bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200
                               @endif">
                            {{ $summary['count'] }}
                        </span>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $summary['description'] }}</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-gray-100 mt-2">
                        {{ formatIdr($summary['value']) }}
                    </p>
                </a>
            @endforeach
        </div>
        
        {{-- Average Approval Time --}}
        <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 dark:text-gray-400">Rata-rata waktu approval:</span>
                <span class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $stats['avg_approval_time'] }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Urgent Approvals --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                    <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500" />
                    Urgent Approvals
                </h3>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($urgentApprovals as $approval)
                    <a href="{{ route('filament.admin.resources.so-approvals.view', $approval) }}" 
                       class="block p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $approval->approval_code }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $approval->retailer_name }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-gray-900 dark:text-gray-100">
                                    {{ formatIdr($approval->so_value) }}
                                </p>
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                    {{ $approval->over_limit_percent }}% over
                                </span>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-check-circle class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>No urgent approvals</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Top Over Credit --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                    <x-heroicon-o-arrow-trending-up class="w-5 h-5 text-orange-500" />
                    Highest Over Credit
                </h3>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($topOverCredit as $approval)
                    <a href="{{ route('filament.admin.resources.so-approvals.view', $approval) }}" 
                       class="block p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $approval->approval_code }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ Str::limit($approval->retailer_name, 30) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold {{ $approval->over_limit_percent > 100 ? 'text-red-600 dark:text-red-400' : 'text-orange-600 dark:text-orange-400' }}">
                                    {{ number_format($approval->over_limit_percent, 1) }}%
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ formatIdr($approval->over_limit_amount) }} over
                                </p>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-check-circle class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>No pending approvals</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Recent Approvals --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                    <x-heroicon-o-check-circle class="w-5 h-5 text-green-500" />
                    Recent Approvals
                </h3>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($recentApprovals as $approval)
                    <a href="{{ route('filament.admin.resources.so-approvals.view', $approval) }}" 
                       class="block p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $approval->approval_code }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ Str::limit($approval->retailer_name, 25) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-green-600 dark:text-green-400">
                                    {{ formatIdr($approval->so_value) }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $approval->updated_at->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-clock class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>No recent approvals</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Recent Rejections --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                    <x-heroicon-o-x-circle class="w-5 h-5 text-red-500" />
                    Recent Rejections
                </h3>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($recentRejections as $approval)
                    <a href="{{ route('filament.admin.resources.so-approvals.view', $approval) }}" 
                       class="block p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $approval->approval_code }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ Str::limit($approval->retailer_name, 25) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-red-600 dark:text-red-400">
                                    {{ formatIdr($approval->so_value) }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $approval->updated_at->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-check-circle class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>No recent rejections</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- 7-Day Trend Chart --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 border border-gray-200 dark:border-gray-700 mt-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">7-Day Approval Trend</h3>
        <div class="h-64" x-data="{
            labels: {{ json_encode(collect($dailyTrend)->pluck('label')) }},
            approved: {{ json_encode(collect($dailyTrend)->pluck('approved')) }},
            rejected: {{ json_encode(collect($dailyTrend)->pluck('rejected')) }},
        }" x-init="
            new Chart($refs.trendChart, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Approved',
                            data: approved,
                            backgroundColor: 'rgba(34, 197, 94, 0.8)',
                            borderRadius: 4,
                        },
                        {
                            label: 'Rejected',
                            data: rejected,
                            backgroundColor: 'rgba(239, 68, 68, 0.8)',
                            borderRadius: 4,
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
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        ">
            <canvas x-ref="trendChart"></canvas>
        </div>
    </div>

    {{-- Salesman Summary --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mt-6">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                <x-heroicon-o-user-group class="w-5 h-5 text-indigo-500" />
                Performa Salesman (Top 10)
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-900/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Kode</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nama Sales</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pending</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Approved</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rejected</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nilai Pending</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Approval Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($salesmanSummary as $salesman)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 text-sm font-mono font-semibold text-gray-900 dark:text-gray-100">
                                {{ $salesman['sr_code'] }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100">
                                {{ Str::limit($salesman['sr_name'], 25) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-center">
                                @if($salesman['pending'] > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                        {{ $salesman['pending'] }}
                                    </span>
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-center">
                                @if($salesman['approved'] > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        {{ $salesman['approved'] }}
                                    </span>
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-center">
                                @if($salesman['rejected'] > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                        {{ $salesman['rejected'] }}
                                    </span>
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-center font-medium text-gray-900 dark:text-gray-100">
                                {{ $salesman['total'] }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold text-gray-900 dark:text-gray-100">
                                {{ formatIdr($salesman['pending_value']) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-center">
                                @php
                                    $rate = $salesman['approval_rate'];
                                    $rateColor = $rate >= 80 ? 'text-green-600 dark:text-green-400' : ($rate >= 50 ? 'text-yellow-600 dark:text-yellow-400' : 'text-red-600 dark:text-red-400');
                                @endphp
                                <span class="font-semibold {{ $rateColor }}">
                                    {{ $rate }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                <x-heroicon-o-user-group class="w-12 h-12 mx-auto mb-2 opacity-50" />
                                <p>Belum ada data salesman</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
