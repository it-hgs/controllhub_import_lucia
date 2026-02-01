<x-filament-panels::page>
    <div class="flex gap-6" x-data="{ 
        showToc: false,
        copyToClipboard(text) {
            navigator.clipboard.writeText(text);
            $dispatch('notify', { message: 'Copied to clipboard!' });
        }
    }">
        {{-- Sidebar --}}
        <div class="w-72 flex-shrink-0">
            <div class="sticky top-4">
                {{-- Search --}}
                <div class="mb-4">
                    <x-filament::input.wrapper>
                        <x-filament::input 
                            type="search"
                            wire:model.live.debounce.300ms="searchQuery"
                            placeholder="Search documentation..."
                        />
                    </x-filament::input.wrapper>
                </div>

                {{-- Document List --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <div class="p-3 border-b border-gray-200 dark:border-gray-700">
                        <h3 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                            <x-heroicon-o-folder class="w-5 h-5" />
                            Documents
                        </h3>
                    </div>
                    
                    <div class="max-h-[calc(100vh-280px)] overflow-y-auto">
                        @foreach($this->getGroupedDocuments() as $category => $docs)
                            <div class="border-b border-gray-100 dark:border-gray-800 last:border-b-0">
                                <div class="px-3 py-2 bg-gray-50 dark:bg-gray-800/50 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ $category }}
                                </div>
                                <div class="py-1">
                                    @foreach($docs as $doc)
                                        <button
                                            wire:click="selectDocument('{{ $doc['slug'] }}')"
                                            class="w-full text-left px-3 py-2 text-sm transition-colors hover:bg-gray-100 dark:hover:bg-gray-800
                                                {{ $selectedDoc === $doc['slug'] 
                                                    ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 border-l-2 border-primary-500' 
                                                    : 'text-gray-700 dark:text-gray-300' }}"
                                        >
                                            <div class="flex items-center gap-2">
                                                <x-heroicon-o-document-text class="w-4 h-4 flex-shrink-0" />
                                                <span class="truncate">{{ Str::limit($doc['title'], 28) }}</span>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Content --}}
        <div class="flex-1 min-w-0">
            @if($selectedDoc)
                @php
                    $meta = $this->getDocumentMeta();
                    $toc = $this->getTableOfContents();
                @endphp

                {{-- Header --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mb-4">
                    <div class="p-4 flex items-center justify-between">
                        <div>
                            <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                                {{ $meta['title'] ?? 'Document' }}
                            </h1>
                            <div class="flex items-center gap-4 mt-1 text-sm text-gray-500 dark:text-gray-400">
                                <span class="flex items-center gap-1">
                                    <x-heroicon-o-document class="w-4 h-4" />
                                    {{ $meta['filename'] ?? '' }}
                                </span>
                                @if(isset($meta['modified']))
                                    <span class="flex items-center gap-1">
                                        <x-heroicon-o-clock class="w-4 h-4" />
                                        {{ date('Y-m-d H:i', $meta['modified']) }}
                                    </span>
                                @endif
                                @if(isset($meta['size']))
                                    <span class="flex items-center gap-1">
                                        <x-heroicon-o-server class="w-4 h-4" />
                                        {{ number_format($meta['size'] / 1024, 1) }} KB
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            {{-- TOC Toggle --}}
                            @if(count($toc) > 0)
                                <x-filament::button 
                                    color="gray" 
                                    size="sm"
                                    x-on:click="showToc = !showToc"
                                >
                                    <x-heroicon-o-list-bullet class="w-4 h-4 mr-1" />
                                    TOC
                                </x-filament::button>
                            @endif
                            
                            {{-- Copy Link --}}
                            <x-filament::button 
                                color="gray" 
                                size="sm"
                                x-on:click="copyToClipboard(window.location.origin + '/admin/documentation?doc={{ $selectedDoc }}')"
                            >
                                <x-heroicon-o-link class="w-4 h-4 mr-1" />
                                Copy Link
                            </x-filament::button>
                            
                            {{-- Print --}}
                            <x-filament::button 
                                color="gray" 
                                size="sm"
                                x-on:click="window.print()"
                            >
                                <x-heroicon-o-printer class="w-4 h-4 mr-1" />
                                Print
                            </x-filament::button>
                        </div>
                    </div>

                    {{-- Table of Contents (Collapsible) --}}
                    @if(count($toc) > 0)
                        <div 
                            x-show="showToc" 
                            x-collapse
                            class="border-t border-gray-200 dark:border-gray-700 p-4 bg-gray-50 dark:bg-gray-800/50"
                        >
                            <h4 class="font-semibold text-sm text-gray-700 dark:text-gray-300 mb-2">Table of Contents</h4>
                            <nav class="space-y-1">
                                @foreach($toc as $item)
                                    <a 
                                        href="#{{ $item['slug'] }}"
                                        class="block text-sm text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 transition-colors"
                                        style="padding-left: {{ ($item['level'] - 1) * 16 }}px"
                                    >
                                        {{ $item['title'] }}
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    @endif
                </div>

                {{-- Content --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                    <div class="p-6 documentation-content">
                        {!! $this->getDocumentContent() !!}
                    </div>
                </div>
            @else
                {{-- Empty State --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-12">
                    <div class="text-center">
                        <x-heroicon-o-document-text class="w-16 h-16 mx-auto text-gray-400" />
                        <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-white">No document selected</h3>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Select a document from the sidebar to view its contents.
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Print Styles --}}
    <style>
        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, button, .no-print {
                display: none !important;
            }
            .documentation-content {
                max-width: 100% !important;
            }
        }

        /* Documentation Markdown Styles */
        .documentation-content {
            color: #374151;
            line-height: 1.75;
            max-width: none;
        }

        .dark .documentation-content {
            color: #d1d5db;
        }

        /* Headings */
        .documentation-content h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
            margin-top: 0;
            scroll-margin-top: 1rem;
        }

        .dark .documentation-content h1 {
            color: #f9fafb;
            border-bottom-color: #374151;
        }

        .documentation-content h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin-top: 2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.25rem;
            border-bottom: 1px solid #f3f4f6;
            scroll-margin-top: 1rem;
        }

        .dark .documentation-content h2 {
            color: #f3f4f6;
            border-bottom-color: #4b5563;
        }

        .documentation-content h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #374151;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
            scroll-margin-top: 1rem;
        }

        .dark .documentation-content h3 {
            color: #e5e7eb;
        }

        .documentation-content h4 {
            font-size: 1.125rem;
            font-weight: 600;
            color: #4b5563;
            margin-top: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .dark .documentation-content h4 {
            color: #d1d5db;
        }

        /* Paragraphs */
        .documentation-content p {
            margin-bottom: 1rem;
        }

        /* Links */
        .documentation-content a {
            color: #2563eb;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        .documentation-content a:hover {
            color: #1d4ed8;
        }

        .dark .documentation-content a {
            color: #60a5fa;
        }

        .dark .documentation-content a:hover {
            color: #93c5fd;
        }

        /* Lists */
        .documentation-content ul {
            list-style-type: disc;
            padding-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .documentation-content ol {
            list-style-type: decimal;
            padding-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .documentation-content li {
            margin-bottom: 0.25rem;
        }

        .documentation-content li > ul,
        .documentation-content li > ol {
            margin-top: 0.25rem;
            margin-bottom: 0;
        }

        /* Code */
        .documentation-content code {
            background-color: #f3f4f6;
            color: #dc2626;
            padding: 0.125rem 0.375rem;
            border-radius: 0.25rem;
            font-size: 0.875rem;
            font-family: ui-monospace, SFMono-Regular, 'SF Mono', Menlo, Consolas, 'Liberation Mono', monospace;
        }

        .dark .documentation-content code {
            background-color: #374151;
            color: #fca5a5;
        }

        .documentation-content pre {
            background-color: #1f2937;
            color: #e5e7eb;
            padding: 1rem;
            border-radius: 0.5rem;
            overflow-x: auto;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }

        .dark .documentation-content pre {
            background-color: #111827;
        }

        .documentation-content pre code {
            background-color: transparent;
            color: inherit;
            padding: 0;
            border-radius: 0;
            font-size: inherit;
        }

        /* Tables */
        .documentation-content table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }

        .documentation-content th {
            background-color: #f9fafb;
            color: #374151;
            font-weight: 600;
            text-align: left;
            padding: 0.75rem 1rem;
            border: 1px solid #e5e7eb;
        }

        .dark .documentation-content th {
            background-color: #374151;
            color: #f3f4f6;
            border-color: #4b5563;
        }

        .documentation-content td {
            padding: 0.75rem 1rem;
            border: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .dark .documentation-content td {
            border-color: #4b5563;
        }

        .documentation-content tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .dark .documentation-content tr:nth-child(even) {
            background-color: #1f2937;
        }

        /* Blockquotes */
        .documentation-content blockquote {
            border-left: 4px solid #2563eb;
            background-color: #eff6ff;
            padding: 0.75rem 1rem;
            margin: 1rem 0;
            color: #1e40af;
            font-style: italic;
        }

        .dark .documentation-content blockquote {
            background-color: #1e3a5f;
            border-left-color: #3b82f6;
            color: #93c5fd;
        }

        /* Horizontal Rule */
        .documentation-content hr {
            border: none;
            border-top: 1px solid #e5e7eb;
            margin: 2rem 0;
        }

        .dark .documentation-content hr {
            border-top-color: #4b5563;
        }

        /* Images */
        .documentation-content img {
            max-width: 100%;
            height: auto;
            border-radius: 0.5rem;
            margin: 1rem 0;
        }

        /* Task Lists */
        .documentation-content input[type="checkbox"] {
            margin-right: 0.5rem;
        }

        /* Strong and Emphasis */
        .documentation-content strong {
            font-weight: 600;
            color: #111827;
        }

        .dark .documentation-content strong {
            color: #f9fafb;
        }

        .documentation-content em {
            font-style: italic;
        }

        /* Mermaid/Diagrams - ASCII Art Boxes */
        .documentation-content pre:has(code) {
            white-space: pre;
            font-family: ui-monospace, SFMono-Regular, 'SF Mono', Menlo, Consolas, monospace;
        }

        /* Emoji support */
        .documentation-content {
            font-variant-emoji: emoji;
        }

        /* Syntax Highlighting - Basic Colors */
        .documentation-content pre.language-php code,
        .documentation-content pre.language-sql code,
        .documentation-content pre.language-javascript code,
        .documentation-content pre.language-js code,
        .documentation-content pre.language-bash code,
        .documentation-content pre.language-shell code {
            color: #e5e7eb;
        }

        /* Code block header for language indicator */
        .documentation-content pre[class*="language-"]::before {
            content: attr(class);
            display: block;
            font-size: 0.75rem;
            color: #9ca3af;
            text-transform: uppercase;
            padding-bottom: 0.5rem;
            margin-bottom: 0.5rem;
            border-bottom: 1px solid #374151;
        }

        .documentation-content pre.language-php::before { content: "PHP"; }
        .documentation-content pre.language-sql::before { content: "SQL"; }
        .documentation-content pre.language-javascript::before,
        .documentation-content pre.language-js::before { content: "JavaScript"; }
        .documentation-content pre.language-bash::before,
        .documentation-content pre.language-shell::before { content: "Terminal"; }
        .documentation-content pre.language-html::before { content: "HTML"; }
        .documentation-content pre.language-css::before { content: "CSS"; }
        .documentation-content pre.language-json::before { content: "JSON"; }
        .documentation-content pre.language-yaml::before { content: "YAML"; }
        .documentation-content pre.language-ini::before { content: "Config"; }
        .documentation-content pre.language-blade::before { content: "Blade"; }

        /* Inline code in different contexts */
        .documentation-content li code,
        .documentation-content td code {
            font-size: 0.8125rem;
            white-space: nowrap;
        }

        /* Badge-like status indicators */
        .documentation-content td:first-child code {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .dark .documentation-content td:first-child code {
            background-color: #1e3a5f;
            color: #93c5fd;
        }

        /* Checkbox styling for task lists */
        .documentation-content ul.contains-task-list {
            list-style-type: none;
            padding-left: 0;
        }

        .documentation-content li.task-list-item {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .documentation-content li.task-list-item input[type="checkbox"] {
            margin-top: 0.25rem;
            accent-color: #2563eb;
        }

        /* Definition lists (if used) */
        .documentation-content dl {
            margin-bottom: 1rem;
        }

        .documentation-content dt {
            font-weight: 600;
            color: #111827;
            margin-top: 0.75rem;
        }

        .dark .documentation-content dt {
            color: #f9fafb;
        }

        .documentation-content dd {
            margin-left: 1rem;
            color: #6b7280;
        }

        .dark .documentation-content dd {
            color: #9ca3af;
        }

        /* Better table responsiveness */
        .documentation-content .table-wrapper {
            overflow-x: auto;
            margin-bottom: 1rem;
        }

        /* Nested lists indentation */
        .documentation-content ul ul,
        .documentation-content ol ol,
        .documentation-content ul ol,
        .documentation-content ol ul {
            margin-top: 0.25rem;
            margin-bottom: 0.25rem;
        }

        /* Scrollbar styling for code blocks */
        .documentation-content pre::-webkit-scrollbar {
            height: 8px;
        }

        .documentation-content pre::-webkit-scrollbar-track {
            background: #374151;
            border-radius: 4px;
        }

        .documentation-content pre::-webkit-scrollbar-thumb {
            background: #6b7280;
            border-radius: 4px;
        }

        .documentation-content pre::-webkit-scrollbar-thumb:hover {
            background: #9ca3af;
        }
    </style>
</x-filament-panels::page>
