@php $record = $this->record; @endphp
<x-filament-panels::page>
    {{-- Back Button & Header --}}
    <div class="mb-6">
        <a href="{{ url('/developer/concepts-list') }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 mb-4">
            <x-heroicon-o-arrow-left class="w-4 h-4 mr-1" />
            Back to Concepts
        </a>

        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-xl bg-{{ $this->getCategoryColor() }}-500 flex items-center justify-center">
                <x-heroicon-o-light-bulb class="w-6 h-6 text-white" />
            </div>
            <div>
                <span class="px-2 py-0.5 text-xs rounded bg-{{ $this->getCategoryColor() }}-100 text-{{ $this->getCategoryColor() }}-700 dark:bg-{{ $this->getCategoryColor() }}-900/30 dark:text-{{ $this->getCategoryColor() }}-400">
                    {{ $record->category ?? 'Uncategorized' }}
                </span>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ $record->title ?? 'Concept' }}</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $record->summary ?? '' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Content --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Main Content --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <x-heroicon-o-document-text class="w-5 h-5 text-blue-500" />
                    Content
                </h2>
                <div class="prose dark:prose-invert max-w-none">
                    {!! nl2br(e($record->content ?? '')) !!}
                </div>
            </div>

            {{-- Diagram Section --}}
            @if($record->diagram ?? false)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-heroicon-o-chart-bar class="w-5 h-5 text-purple-500" />
                        Diagram ({{ $record->diagram_format ?? 'mermaid' }})
                    </h2>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 overflow-x-auto">
                        <pre class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap font-mono">{{ $record->diagram }}</pre>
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
                        <dt class="text-gray-500 dark:text-gray-400">Category</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ $record->category ?? '-' }}</dd>
                    </div>
                    @if($record->module ?? false)
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Module</dt>
                            <dd class="font-medium text-gray-900 dark:text-white">{{ $record->module }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Tags --}}
            @if(($record->tags ?? false) && count($record->tags) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">Tags</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($record->tags as $tag)
                            <span class="px-2 py-1 text-xs bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 rounded">
                                {{ $tag }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Related Tables --}}
            @if(($record->related_tables ?? false) && count($record->related_tables) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <x-heroicon-o-table-cells class="w-5 h-5 text-blue-500" />
                        Related Tables
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($record->related_tables as $table)
                            <span class="px-2 py-1 text-xs font-mono bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 rounded">
                                {{ $table }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Related Workflows --}}
            @if(($record->related_workflows ?? false) && count($record->related_workflows) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <x-heroicon-o-arrow-path class="w-5 h-5 text-amber-500" />
                        Related Workflows
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($record->related_workflows as $workflow)
                            <span class="px-2 py-1 text-xs font-mono bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 rounded">
                                {{ $workflow }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
