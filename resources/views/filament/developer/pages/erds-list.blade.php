<x-filament-panels::page>
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Entity Relationship Diagrams</h1>
        <p class="text-gray-600 dark:text-gray-400">Database schema diagrams in Mermaid, DBML, and PlantUML formats.</p>
    </div>

    {{-- ERD Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($erds as $erd)
            <a href="{{ url('/developer/erd/' . $erd->id) }}"
               class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:shadow-lg hover:border-green-500 transition-all duration-200 group">
                {{-- Header --}}
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center group-hover:scale-105 transition-transform">
                        <x-heroicon-o-circle-stack class="w-5 h-5 text-green-600 dark:text-green-400" />
                    </div>
                    <span class="px-2 py-0.5 text-xs rounded bg-{{ $this->getScopeColor($erd->scope) }}-100 text-{{ $this->getScopeColor($erd->scope) }}-700 dark:bg-{{ $this->getScopeColor($erd->scope) }}-900/30 dark:text-{{ $this->getScopeColor($erd->scope) }}-400">
                        {{ ucfirst($erd->scope) }}
                    </span>
                </div>

                {{-- Title --}}
                <h3 class="font-medium text-gray-900 dark:text-white mb-2 group-hover:text-green-600 dark:group-hover:text-green-400 transition-colors">
                    {{ $erd->title }}
                </h3>

                {{-- Description --}}
                <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">
                    {{ $erd->description }}
                </p>

                {{-- Stats --}}
                <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                    @if($erd->entities)
                        <span class="flex items-center gap-1">
                            <x-heroicon-o-rectangle-group class="w-3.5 h-3.5" />
                            {{ count($erd->entities) }} Entities
                        </span>
                    @endif
                    @if($erd->relationships)
                        <span class="flex items-center gap-1">
                            <x-heroicon-o-arrows-right-left class="w-3.5 h-3.5" />
                            {{ count($erd->relationships) }} Relations
                        </span>
                    @endif
                </div>

                {{-- Format Badges --}}
                <div class="flex gap-2 mt-3">
                    @if($erd->mermaid)
                        <span class="px-1.5 py-0.5 text-[10px] uppercase font-bold tracking-wider rounded bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400">
                            Mermaid
                        </span>
                    @endif
                    @if($erd->dbml)
                        <span class="px-1.5 py-0.5 text-[10px] uppercase font-bold tracking-wider rounded bg-purple-50 text-purple-700 dark:bg-purple-900/20 dark:text-purple-400">
                            DBML
                        </span>
                    @endif
                    @if($erd->plantuml)
                        <span class="px-1.5 py-0.5 text-[10px] uppercase font-bold tracking-wider rounded bg-green-50 text-green-700 dark:bg-green-900/20 dark:text-green-400">
                            PlantUML
                        </span>
                    @endif
                </div>
            </a>
        @empty
            <div class="col-span-3 text-center py-12">
                <x-heroicon-o-circle-stack class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                <p class="text-gray-500 dark:text-gray-400">No ERD diagrams documented yet.</p>
            </div>
        @endforelse
    </div>
</x-filament-panels::page>
