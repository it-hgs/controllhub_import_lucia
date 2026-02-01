<x-filament-panels::page>
    {{-- Header --}}
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Docs</h1>
        <p class="mt-2 text-gray-600 dark:text-gray-400">Developer documentation untuk sistem Workshop Maintenance</p>
    </div>

    {{-- Module Cards Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        @foreach($modules as $module)
            <a href="{{ url('/developer/module/' . urlencode($module['name'])) }}"
               class="block relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg hover:border-amber-500 dark:hover:border-amber-500 transition-all duration-200 group">
                {{-- Icon --}}
                <div class="relative w-28 h-20 mb-6 group-hover:scale-105 transition-transform duration-300">
                    <!-- Close Icon (Default) -->
                    <img src="{{ asset('images/assets/icon/close.svg') }}" 
                         class="absolute inset-0 w-full h-full object-contain transition-opacity duration-300 group-hover:opacity-0" 
                         alt="Folder Closed">
                    
                    <!-- Open Icon (Hover) -->
                    <img src="{{ asset('images/assets/icon/open.svg') }}" 
                         class="absolute inset-0 w-full h-full object-contain opacity-0 transition-opacity duration-300 group-hover:opacity-100" 
                         alt="Folder Open">
                    
                    <!-- Module Icon Overlay -->
                    <div class="absolute inset-0 flex items-center justify-center pt-3 pl-1 pointer-events-none">
                        <x-dynamic-component :component="$module['icon']" class="w-10 h-10 text-white/90 drop-shadow-md" />
                    </div>
                </div>

                {{-- Title --}}
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">
                    {{ $module['name'] }}
                </h3>

                {{-- Description --}}
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4 line-clamp-3">
                    {{ $module['description'] }}
                </p>

                {{-- Stats --}}
                <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400 mb-4">
                    <span class="flex items-center gap-1">
                        <x-heroicon-o-document-text class="w-4 h-4" />
                        {{ $module['workflow_count'] }} Workflows
                    </span>
                    <span class="flex items-center gap-1">
                        <x-heroicon-o-table-cells class="w-4 h-4" />
                        {{ $module['table_count'] }} Tables
                    </span>
                </div>

                {{-- View Detail indicator --}}
                <div class="flex items-center text-xs font-medium text-amber-600 dark:text-amber-400 opacity-0 group-hover:opacity-100 transition-opacity">
                    View Details
                    <x-heroicon-o-arrow-right class="w-4 h-4 ml-1" />
                </div>
            </a>
        @endforeach
    </div>

    {{-- Shortcut Section --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Quick Links</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-4">
            {{-- All Workflows --}}
            <a href="{{ route('filament.developer.resources.workflows.index') }}"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-document-text class="w-6 h-6 text-amber-600 dark:text-amber-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">All Workflows</span>
            </a>

            {{-- All Tables --}}
            <a href="{{ route('filament.developer.resources.table-documentations.index') }}"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-table-cells class="w-6 h-6 text-blue-600 dark:text-blue-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">All Tables</span>
            </a>

            {{-- API Docs (placeholder) --}}
            <a href="#"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-globe-alt class="w-6 h-6 text-green-600 dark:text-green-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">API Reference</span>
            </a>

            {{-- Database Schema --}}
            <a href="#"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-circle-stack class="w-6 h-6 text-purple-600 dark:text-purple-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">DB Schema</span>
            </a>

            {{-- Business Rules --}}
            <a href="#"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-clipboard-document-list class="w-6 h-6 text-red-600 dark:text-red-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">Business Rules</span>
            </a>

            {{-- System Config --}}
            <a href="#"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-gray-200 dark:bg-gray-600 flex items-center justify-center mb-2">
                    <x-heroicon-o-cog-6-tooth class="w-6 h-6 text-gray-600 dark:text-gray-300" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">Config</span>
            </a>
        </div>
    </div>

    {{-- Summary Stats --}}
    <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <div class="text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $modules->sum('workflow_count') }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400">Total Workflows</div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $modules->sum('table_count') }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400">Total Tables</div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <div class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $modules->count() }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400">Modules</div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <div class="text-2xl font-bold text-purple-600 dark:text-purple-400">v1.0</div>
            <div class="text-xs text-gray-500 dark:text-gray-400">Docs Version</div>
        </div>
    </div>
</x-filament-panels::page>
