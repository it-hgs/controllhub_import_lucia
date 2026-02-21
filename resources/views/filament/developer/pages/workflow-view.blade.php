@php $record = $this->record; @endphp
<x-filament-panels::page>
    {{-- Back Button & Header --}}
    <div class="mb-6">
        <a href="{{ url('/developer/workflows-list') }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 mb-4">
            <x-heroicon-o-arrow-left class="w-4 h-4 mr-1" />
            Back to Workflows
        </a>

        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-mono text-gray-400 dark:text-gray-500">{{ $record->slug ?? '' }}</span>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $record->title ?? 'Workflow' }}</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $record->summary ?? '' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Steps --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Steps Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <x-heroicon-o-list-bullet class="w-5 h-5 text-amber-500" />
                    Steps ({{ count($record->steps ?? []) }})
                </h2>

                <div class="space-y-4">
                    @forelse($record->steps ?? [] as $index => $step)
                        <div class="relative pl-8 pb-4 {{ !$loop->last ? 'border-l-2 border-gray-200 dark:border-gray-700' : '' }}">
                            {{-- Step Number --}}
                            <div class="absolute left-0 -translate-x-1/2 w-6 h-6 rounded-full bg-amber-500 text-white text-xs font-bold flex items-center justify-center">
                                {{ $step['step'] ?? ($index + 1) }}
                            </div>

                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                                <div class="flex items-start justify-between mb-2">
                                    <h3 class="font-medium text-gray-900 dark:text-white">{{ $step['name'] ?? 'Step ' . ($index + 1) }}</h3>
                                    @if(isset($step['actor']))
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                            {{ $step['actor'] }}
                                        </span>
                                    @endif
                                </div>
                                
                                @if(isset($step['description']))
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">{{ $step['description'] }}</p>
                                @endif

                                @if(isset($step['action']))
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                                        <span class="font-medium">Action:</span> {{ $step['action'] }}
                                    </div>
                                @endif

                                @if(isset($step['system_response']))
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                                        <span class="font-medium">Response:</span> {{ $step['system_response'] }}
                                    </div>
                                @endif

                                @if(isset($step['validation']))
                                    <div class="text-xs text-amber-600 dark:text-amber-400">
                                        <span class="font-medium">⚠️ Validation:</span> {{ $step['validation'] }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-500 dark:text-gray-400 text-center py-4">No steps defined</p>
                    @endforelse
                </div>
            </div>

            {{-- Mermaid Diagram Section --}}
            @if($record->mermaid ?? false)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-heroicon-o-chart-bar class="w-5 h-5 text-blue-500" />
                        Flowchart (Mermaid)
                    </h2>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 overflow-x-auto">
                        <pre class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap font-mono">{{ $record->mermaid }}</pre>
                    </div>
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
                        <dt class="text-gray-500 dark:text-gray-400">Slug</dt>
                        <dd class="font-medium text-gray-900 dark:text-white font-mono text-xs">{{ $record->slug ?? '-' }}</dd>
                    </div>
                    @if($record->trigger ?? false)
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Trigger</dt>
                            <dd class="font-medium text-gray-900 dark:text-white">{{ $record->trigger }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Total Steps</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ count($record->steps ?? []) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Last Updated</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">
                            {{ $record->doc_updated_at ? $record->doc_updated_at->format('d M Y H:i') : ($record->updated_at ? $record->updated_at->format('d M Y H:i') : '-') }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Related Tables --}}
            @if(($record->related_tables ?? false) && count($record->related_tables) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <x-heroicon-o-table-cells class="w-5 h-5 text-purple-500" />
                        Related Tables
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($record->related_tables as $table)
                            <span class="px-2 py-1 text-xs font-mono bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400 rounded">
                                {{ $table }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Notes --}}
            @if($record->notes ?? false)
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
