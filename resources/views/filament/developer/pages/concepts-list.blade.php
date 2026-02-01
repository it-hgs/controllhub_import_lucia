<x-filament-panels::page>
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Architecture & Concepts</h1>
        <p class="text-gray-600 dark:text-gray-400">Design patterns, architecture decisions, and business logic documentation.</p>
    </div>

    {{-- Concepts by Category --}}
    @php
        $groupedConcepts = $concepts->groupBy('category');
    @endphp

    <div class="space-y-8">
        @forelse($groupedConcepts as $category => $items)
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <x-dynamic-component :component="$this->getCategoryIcon($category)" class="w-5 h-5 text-{{ $this->getCategoryColor($category) }}-500" />
                    {{ $category }} ({{ $items->count() }})
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($items as $concept)
                        <a href="{{ url('/developer/concept/' . $concept->id) }}"
                           class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:shadow-lg hover:border-{{ $this->getCategoryColor($category) }}-500 transition-all duration-200">
                            <h3 class="font-medium text-gray-900 dark:text-white mb-2">{{ $concept->title }}</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-3">
                                {{ $concept->summary }}
                            </p>
                            @if($concept->tags && count($concept->tags) > 0)
                                <div class="flex flex-wrap gap-1 mt-3">
                                    @foreach(array_slice($concept->tags, 0, 3) as $tag)
                                        <span class="px-2 py-0.5 text-xs bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400 rounded">
                                            {{ $tag }}
                                        </span>
                                    @endforeach
                                    @if(count($concept->tags) > 3)
                                        <span class="px-2 py-0.5 text-xs text-gray-400">+{{ count($concept->tags) - 3 }}</span>
                                    @endif
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="text-center py-12">
                <x-heroicon-o-light-bulb class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                <p class="text-gray-500 dark:text-gray-400">No concepts documented yet.</p>
            </div>
        @endforelse
    </div>
</x-filament-panels::page>
