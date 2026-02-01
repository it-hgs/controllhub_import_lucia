<x-filament-panels::page>
    {{-- Back Button & Header --}}
    <div class="mb-6">
        <a href="{{ url('/developer/module/' . urlencode($record->module)) }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 mb-4">
            <x-heroicon-o-arrow-left class="w-4 h-4 mr-1" />
            Kembali ke {{ $record->module }}
        </a>

        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-500 flex items-center justify-center">
                <x-heroicon-o-table-cells class="w-6 h-6 text-white" />
            </div>
            <div>
                <span class="text-xs font-mono px-2 py-0.5 bg-gray-100 dark:bg-gray-700 rounded text-gray-600 dark:text-gray-400">
                    {{ $record->prefix ?? 'N/A' }}
                </span>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white font-mono">{{ $record->table_name }}</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $record->description }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Columns & Sample Data --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Columns Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <x-heroicon-o-view-columns class="w-5 h-5 text-blue-500" />
                    Columns ({{ count($record->columns_description ?? []) }})
                </h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400 w-1/4">Column</th>
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400 w-1/6">Type</th>
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400 w-1/6">Attributes</th>
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400">Description</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($record->columns_description ?? [] as $key => $value)
                                @php
                                    // Handle both old Key-Value format and new Repeater format
                                    $isRepeater = is_array($value) && isset($value['name']);
                                    $colName = $isRepeater ? $value['name'] : $key;
                                    $colDescRaw = $isRepeater ? ($value['description'] ?? '') : $value;
                                    $colDesc = is_array($colDescRaw) ? json_encode($colDescRaw, JSON_UNESCAPED_UNICODE) : $colDescRaw;
                                    $colType = $isRepeater ? ($value['type'] ?? '-') : '-';
                                    $colAttrs = $isRepeater ? ($value['attributes'] ?? []) : [];
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="py-2 px-3 align-top">
                                        <code class="text-xs font-mono text-blue-600 dark:text-blue-400 font-bold">{{ $colName }}</code>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <span class="text-xs font-mono text-purple-600 dark:text-purple-400">{{ $colType }}</span>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($colAttrs as $attr)
                                                <span class="px-1.5 py-0.5 text-[10px] uppercase font-bold tracking-wider rounded border
                                                    {{ $attr === 'PK' ? 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-900/20 dark:text-yellow-400 dark:border-yellow-700' : 
                                                      ($attr === 'FK' ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-700' : 
                                                      ($attr === 'UQ' ? 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-900/20 dark:text-purple-400 dark:border-purple-700' : 
                                                       'bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700')) }}">
                                                    {{ $attr }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-2 px-3 text-sm text-gray-600 dark:text-gray-400 align-top">{{ $colDesc }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center text-gray-500">Tidak ada definisi kolom</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Indexes Section --}}
            @if($record->indexes && count($record->indexes) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-heroicon-o-key class="w-5 h-5 text-yellow-500" />
                        Indexes
                    </h2>
                    <div class="space-y-2">
                        @foreach($record->indexes as $type => $columns)
                            <div class="flex items-start gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <span class="px-2 py-0.5 text-xs font-medium rounded {{ $type === 'PRIMARY' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400' : ($type === 'UNIQUE' ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-600 dark:text-gray-300') }}">
                                    {{ $type }}
                                </span>
                                <code class="text-xs font-mono text-gray-600 dark:text-gray-400">{{ $columns }}</code>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Sample Data --}}
            @if($record->sample_data && count($record->sample_data) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-heroicon-o-document-duplicate class="w-5 h-5 text-green-500" />
                        Sample Data
                    </h2>
                    <div class="space-y-4">
                        @php
                            $samples = $record->sample_data;
                            // If it's a single associative array (JSON object), wrap it to show as 1 sample
                            if (is_array($samples) && !empty($samples) && array_keys($samples) !== range(0, count($samples) - 1)) {
                                $samples = [$samples];
                            }
                        @endphp
                        @foreach($samples as $sample)
                            <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4">
                                <div class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Sample #{{ $loop->iteration }}</div>
                                <pre class="text-xs text-gray-700 dark:text-gray-300 overflow-x-auto">{{ json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Business Rules --}}
            @if($record->business_rules)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-heroicon-o-clipboard-document-list class="w-5 h-5 text-red-500" />
                        Business Rules
                    </h2>
                    <pre class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ $record->business_rules }}</pre>
                </div>
            @endif
        </div>

        {{-- Right Column: Metadata --}}
        <div class="space-y-6">
            {{-- Info Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Info</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Module</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ $record->module }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Prefix</dt>
                        <dd class="font-medium text-gray-900 dark:text-white font-mono">{{ $record->prefix ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Total Columns</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ count($record->columns_description ?? []) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Total Relationships</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ count($record->relationships ?? []) }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Relationships --}}
            @if($record->relationships && count($record->relationships) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-heroicon-o-arrows-right-left class="w-5 h-5 text-purple-500" />
                        Relationships
                    </h2>
                    <div class="space-y-3">
                        @foreach($record->relationships as $name => $relation)
                            <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <div class="font-medium text-gray-900 dark:text-white text-sm">{{ $name }}()</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-1">{{ $relation }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Notes --}}
            @if($record->notes)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <x-heroicon-o-document-text class="w-5 h-5 text-gray-500" />
                        Notes
                    </h2>
                    <pre class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ $record->notes }}</pre>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
