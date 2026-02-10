<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
        $pendingHandovers = $this->getPendingHandovers();
        $trend = $this->getTrend();
    @endphp

    {{-- Date Filter --}}
    <div class="mb-6">
        <form wire:submit.prevent="refreshData" class="flex gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From Date</label>
                <input type="date" wire:model.live="dateFrom" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To Date</label>
                <input type="date" wire:model.live="dateTo" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                🔄 Refresh
            </button>
        </form>
    </div>

    {{-- Summary Stats --}}
    <div class="grid grid-cols-4 gap-6 mb-6">
        {{-- Total Dispatch --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Dispatch</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($summary['total']) }}</p>
                </div>
                <div class="p-3 bg-gray-100 dark:bg-gray-700 rounded-full">
                    <svg class="w-8 h-8 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">{{ $summary['date_from'] }} - {{ $summary['date_to'] }}</p>
        </div>

        {{-- Complete/Reconciled --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-green-200 dark:border-green-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-600 dark:text-green-400">✅ Selesai (Reconciled)</p>
                    <p class="text-3xl font-bold text-green-600 dark:text-green-400 mt-1">{{ number_format($summary['complete']) }}</p>
                </div>
                <div class="text-right">
                    <span class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $summary['complete_rate'] }}%</span>
                </div>
            </div>
            <div class="mt-3 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="bg-green-500 h-2 rounded-full" style="width: {{ $summary['complete_rate'] }}%"></div>
            </div>
        </div>

        {{-- Pending --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-yellow-200 dark:border-yellow-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-yellow-600 dark:text-yellow-400">⏳ Proses (Pending)</p>
                    <p class="text-3xl font-bold text-yellow-600 dark:text-yellow-400 mt-1">{{ number_format($summary['pending']) }}</p>
                </div>
                <div class="text-right">
                    <span class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ $summary['pending_rate'] }}%</span>
                </div>
            </div>
            <div class="mt-3 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="bg-yellow-500 h-2 rounded-full" style="width: {{ $summary['pending_rate'] }}%"></div>
            </div>
        </div>

        {{-- Mismatch --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-red-200 dark:border-red-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-red-600 dark:text-red-400">⚠️ Selisih (Mismatch)</p>
                    <p class="text-3xl font-bold text-red-600 dark:text-red-400 mt-1">{{ number_format($summary['mismatch']) }}</p>
                </div>
                <div class="text-right">
                    <span class="text-2xl font-bold text-red-600 dark:text-red-400">{{ $summary['mismatch_rate'] }}%</span>
                </div>
            </div>
            <div class="mt-3 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="bg-red-500 h-2 rounded-full" style="width: {{ min($summary['mismatch_rate'] * 10, 100) }}%"></div>
            </div>
        </div>
    </div>

    {{-- Cross-Check Logic Info --}}
    <div class="bg-blue-50 dark:bg-blue-900/30 rounded-xl p-4 mb-6 border border-blue-200 dark:border-blue-700">
        <h3 class="font-semibold text-blue-800 dark:text-blue-300 mb-2">ℹ️ Cross-Check Logic</h3>
        <div class="grid grid-cols-3 gap-4 text-sm">
            <div class="flex items-start gap-2">
                <span class="text-lg">📋</span>
                <div>
                    <strong class="text-blue-700 dark:text-blue-400">Dispatching</strong>
                    <p class="text-blue-600 dark:text-blue-300">Status = Close → Complete</p>
                </div>
            </div>
            <div class="flex items-start gap-2">
                <span class="text-lg">💰</span>
                <div>
                    <strong class="text-blue-700 dark:text-blue-400">Kasir</strong>
                    <p class="text-blue-600 dark:text-blue-300">Payment Status = 02 (Lunas) → Complete</p>
                </div>
            </div>
            <div class="flex items-start gap-2">
                <span class="text-lg">📦</span>
                <div>
                    <strong class="text-blue-700 dark:text-blue-400">Gudang</strong>
                    <p class="text-blue-600 dark:text-blue-300">Cancel/Reschedule → Harus ada retur</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Handovers Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">🚚 Pending Handovers</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Dispatch yang belum selesai di semua pos serah terima</p>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Dispatch Code</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Date</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Driver</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Area</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Invoice</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">📋 Dispatching</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">💰 Kasir</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">📦 Gudang</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Status</th>
                        <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($pendingHandovers as $item)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                {{ $item['dispatch_code'] }}
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                @if($item['date'])
                                    {{ \Carbon\Carbon::parse($item['date'])->format('d M Y') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                {{ $item['driver'] ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100">
                                    {{ $item['area'] ?? '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100">
                                    {{ $item['total_invoice'] ?? 0 }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $d = $item['dispatching'];
                                    $color = match($d['status'] ?? 'pending') {
                                        'complete' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                                        'mismatch' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                                        default => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $color }}">
                                    {{ $d['icon'] ?? '⏳' }} {{ $d['label'] ?? 'Pending' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $k = $item['kasir'];
                                    $color = match($k['status'] ?? 'pending') {
                                        'complete' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                                        'mismatch' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                                        default => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $color }}">
                                    {{ $k['icon'] ?? '⏳' }} {{ $k['label'] ?? 'Pending' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $g = $item['gudang'];
                                    $color = match($g['status'] ?? 'pending') {
                                        'complete', 'n/a' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                                        'mismatch' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                                        default => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $color }}">
                                    {{ $g['icon'] ?? '⏳' }} {{ $g['label'] ?? 'Pending' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $overall = $item['overall'] ?? 'pending';
                                    $color = match($overall) {
                                        'complete' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                                        'mismatch' => 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100',
                                        default => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100',
                                    };
                                    $icon = match($overall) {
                                        'complete' => '✅',
                                        'mismatch' => '⚠️',
                                        default => '⏳',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $color }}">
                                    {{ $icon }} {{ ucfirst($overall) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('filament.admin.resources.dispatch-monitoring.view', ['record' => $item['dispatch_code']]) }}" 
                                   class="inline-flex items-center px-2 py-1 text-xs font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                    👁️ View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center">
                                    <svg class="w-12 h-12 text-green-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span class="text-green-600 font-medium">Semua dispatch sudah reconciled! 🎉</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Trend Chart Placeholder --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mt-6 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">📈 Reconciliation Trend (7 Days)</h2>
        
        <div class="grid grid-cols-7 gap-2">
            @foreach($trend as $day)
                <div class="text-center">
                    <div class="text-xs text-gray-500 dark:text-gray-400 mb-2">{{ $day['date'] }}</div>
                    <div class="space-y-1">
                        <div class="h-20 bg-gray-100 dark:bg-gray-700 rounded relative overflow-hidden flex flex-col justify-end">
                            @php
                                $total = max($day['total'], 1);
                                $completeH = ($day['complete'] / $total) * 100;
                                $pendingH = ($day['pending'] / $total) * 100;
                                $mismatchH = ($day['mismatch'] / $total) * 100;
                            @endphp
                            <div class="bg-green-500 w-full" style="height: {{ $completeH }}%"></div>
                            <div class="bg-yellow-500 w-full" style="height: {{ $pendingH }}%"></div>
                            <div class="bg-red-500 w-full" style="height: {{ $mismatchH }}%"></div>
                        </div>
                        <div class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ $day['total'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-center gap-6 mt-4 text-sm">
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 bg-green-500 rounded"></span>
                <span class="text-gray-600 dark:text-gray-300">Complete</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 bg-yellow-500 rounded"></span>
                <span class="text-gray-600 dark:text-gray-300">Pending</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 bg-red-500 rounded"></span>
                <span class="text-gray-600 dark:text-gray-300">Mismatch</span>
            </div>
        </div>
    </div>
</x-filament-panels::page>
