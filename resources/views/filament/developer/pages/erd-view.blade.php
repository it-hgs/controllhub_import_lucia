@php $record = $this->record; @endphp
<x-filament-panels::page>
    {{-- Back Button & Header --}}
    <div class="mb-6">
        <a href="{{ url('/developer/erds-list') }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 mb-4">
            <x-heroicon-o-arrow-left class="w-4 h-4 mr-1" />
            Back to ERD List
        </a>

        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-xl bg-green-500 flex items-center justify-center">
                <x-heroicon-o-circle-stack class="w-6 h-6 text-white" />
            </div>
            <div>
                <span class="px-2 py-0.5 text-xs rounded bg-{{ $this->getScopeColor() }}-100 text-{{ $this->getScopeColor() }}-700 dark:bg-{{ $this->getScopeColor() }}-900/30 dark:text-{{ $this->getScopeColor() }}-400">
                    {{ ucfirst($record->scope ?? 'general') }}
                </span>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ $record->title ?? 'ERD' }}</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $record->description ?? '' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Diagrams --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Mermaid Diagram --}}
            @if($record->mermaid ?? false)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <span class="px-2 py-0.5 text-xs rounded bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">Mermaid</span>
                        Entity Relationship Diagram
                    </h2>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 overflow-x-auto">
                        <pre class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap font-mono">{{ $record->mermaid }}</pre>
                    </div>
                </div>
            @endif

            {{-- DBML Diagram --}}
            @if($record->dbml ?? false)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <span class="px-2 py-0.5 text-xs rounded bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">DBML</span>
                        Database Markup Language
                    </h2>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 overflow-x-auto">
                        <pre class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap font-mono">{{ $record->dbml }}</pre>
                    </div>
                </div>
            @endif

            {{-- PlantUML Diagram --}}
            @if($record->plantuml ?? false)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <span class="px-2 py-0.5 text-xs rounded bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">PlantUML</span>
                        Diagram
                    </h2>
                    <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-4 overflow-x-auto">
                        <pre class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap font-mono">{{ $record->plantuml }}</pre>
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
                        <dt class="text-gray-500 dark:text-gray-400">Scope</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ ucfirst($record->scope ?? 'general') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Entities</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ count($record->entities ?? []) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Relationships</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ count($record->relationships ?? []) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Last Updated</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">
                            {{ $record->doc_updated_at ? $record->doc_updated_at->format('d M Y H:i') : ($record->updated_at ? $record->updated_at->format('d M Y H:i') : '-') }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Entities --}}
            @if(($record->entities ?? false) && count($record->entities) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <x-heroicon-o-rectangle-group class="w-5 h-5 text-blue-500" />
                        Entities
                    </h2>
                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        @foreach($record->entities as $entity)
                            <div class="p-2 bg-gray-50 dark:bg-gray-700/50 rounded">
                                <code class="text-xs font-mono text-blue-600 dark:text-blue-400 font-bold">{{ $entity['table'] ?? ($entity['name'] ?? 'Unknown') }}</code>
                                @if(isset($entity['alias']))
                                    <span class="text-xs text-gray-500 ml-1">({{ $entity['alias'] }})</span>
                                @endif
                                @if(isset($entity['connection']))
                                    <span class="text-[10px] px-1 py-0.5 rounded bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 ml-1">{{ $entity['connection'] }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Relationships --}}
            @if(($record->relationships ?? false) && count($record->relationships) > 0)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                        <x-heroicon-o-arrows-right-left class="w-5 h-5 text-green-500" />
                        Relationships
                    </h2>
                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        @foreach($record->relationships as $rel)
                            <div class="p-2 bg-gray-50 dark:bg-gray-700/50 rounded text-xs">
                                <span class="font-mono text-blue-600 dark:text-blue-400">{{ $rel['from_table'] ?? $rel['from'] ?? '' }}</span>
                                <span class="text-gray-500 mx-1">→</span>
                                <span class="font-mono text-green-600 dark:text-green-400">{{ $rel['to_table'] ?? $rel['to'] ?? '' }}</span>
                                @if(isset($rel['type']))
                                    <span class="text-gray-400 ml-1">({{ $rel['type'] }})</span>
                                @endif
                                @if(isset($rel['description']))
                                    <p class="text-gray-500 mt-1">{{ $rel['description'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
