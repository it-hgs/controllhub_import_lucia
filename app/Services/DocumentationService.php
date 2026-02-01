<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TaskList\TaskListExtension;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

class DocumentationService
{
    protected string $docsPath;
    protected MarkdownConverter $converter;
    protected int $cacheMinutes = 5;

    public function __construct()
    {
        $this->docsPath = base_path('docs');
        $this->initializeConverter();
    }

    /**
     * Initialize the markdown converter with extensions
     */
    protected function initializeConverter(): void
    {
        $config = [
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
        ];

        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new TaskListExtension());
        $environment->addExtension(new AutolinkExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());

        $this->converter = new MarkdownConverter($environment);
    }

    /**
     * Get all documentation files
     */
    public function getAllDocuments(): \Illuminate\Support\Collection
    {
        if (!File::isDirectory($this->docsPath)) {
            return collect();
        }

        return Cache::remember('docs:all_documents', $this->cacheMinutes * 60, function () {
            $files = File::files($this->docsPath);
            
            return collect($files)
                ->filter(fn($file) => $file->getExtension() === 'md')
                ->map(fn($file) => $this->parseDocumentMeta($file))
                ->sortBy('title')
                ->values();
        });
    }

    /**
     * Parse document metadata from file
     */
    protected function parseDocumentMeta(\SplFileInfo $file): array
    {
        $filename = $file->getFilenameWithoutExtension();
        $content = File::get($file->getPathname());
        
        // Extract title from first # heading
        preg_match('/^#\s+(.+)$/m', $content, $matches);
        $title = $matches[1] ?? $this->humanizeFilename($filename);
        
        // Extract description from first paragraph after title
        preg_match('/^#\s+.+\n+(.+?)(?=\n\n|\n#|$)/s', $content, $descMatches);
        $description = isset($descMatches[1]) ? Str::limit(strip_tags($descMatches[1]), 150) : null;
        
        return [
            'slug' => $filename,
            'title' => $title,
            'description' => $description,
            'filename' => $file->getFilename(),
            'path' => $file->getPathname(),
            'category' => $this->categorizeDocument($filename),
            'size' => $file->getSize(),
            'modified' => $file->getMTime(),
            'word_count' => str_word_count($content),
        ];
    }

    /**
     * Get documents grouped by category
     */
    public function getGroupedDocuments(): \Illuminate\Support\Collection
    {
        return $this->getAllDocuments()
            ->groupBy('category')
            ->sortKeys();
    }

    /**
     * Get a single document by slug
     */
    public function getDocument(string $slug): ?array
    {
        return $this->getAllDocuments()->firstWhere('slug', $slug);
    }

    /**
     * Get rendered HTML content for a document
     */
    public function getRenderedContent(string $slug): ?string
    {
        $path = "{$this->docsPath}/{$slug}.md";
        
        if (!File::exists($path)) {
            return null;
        }

        $cacheKey = "docs:content:{$slug}:" . File::lastModified($path);
        
        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($path) {
            $markdown = File::get($path);
            return $this->renderMarkdown($markdown);
        });
    }

    /**
     * Get raw markdown content
     */
    public function getRawContent(string $slug): ?string
    {
        $path = "{$this->docsPath}/{$slug}.md";
        
        if (!File::exists($path)) {
            return null;
        }

        return File::get($path);
    }

    /**
     * Render markdown to HTML
     */
    public function renderMarkdown(string $markdown): string
    {
        // Add IDs to headings for anchor links
        $html = $this->converter->convert($markdown)->getContent();
        
        // Add IDs to headings
        $html = preg_replace_callback(
            '/<h([1-6])>(.+?)<\/h\1>/i',
            function ($matches) {
                $level = $matches[1];
                $text = strip_tags($matches[2]);
                $id = Str::slug($text);
                return "<h{$level} id=\"{$id}\">{$matches[2]}</h{$level}>";
            },
            $html
        );

        // Add language class to code blocks for potential syntax highlighting
        $html = preg_replace_callback(
            '/<pre><code class="language-(\w+)">/i',
            function ($matches) {
                $lang = $matches[1];
                return "<pre class=\"language-{$lang}\"><code class=\"language-{$lang}\">";
            },
            $html
        );

        return $html;
    }

    /**
     * Extract table of contents from document
     */
    public function getTableOfContents(string $slug): array
    {
        $content = $this->getRawContent($slug);
        
        if (!$content) {
            return [];
        }

        $toc = [];
        preg_match_all('/^(#{1,4})\s+(.+)$/m', $content, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $level = strlen($match[1]);
            $title = trim($match[2]);
            
            $toc[] = [
                'level' => $level,
                'title' => $title,
                'slug' => Str::slug($title),
            ];
        }

        return $toc;
    }

    /**
     * Search documents
     */
    public function search(string $query): \Illuminate\Support\Collection
    {
        $query = Str::lower($query);
        
        return $this->getAllDocuments()->filter(function ($doc) use ($query) {
            // Search in title
            if (Str::contains(Str::lower($doc['title']), $query)) {
                return true;
            }
            
            // Search in content
            $content = $this->getRawContent($doc['slug']);
            return $content && Str::contains(Str::lower($content), $query);
        });
    }

    /**
     * Categorize document based on filename
     */
    protected function categorizeDocument(string $filename): string
    {
        $filename = Str::lower($filename);
        
        return match (true) {
            Str::contains($filename, ['workflow', 'flow', 'sync', 'approval']) => '📋 Workflows',
            Str::contains($filename, ['architecture', 'database', 'tables', 'erd']) => '🏗️ Architecture',
            Str::contains($filename, ['ui', 'finance', 'chat', 'module', 'system']) => '🖥️ Modules',
            Str::contains($filename, ['guide', 'developer', 'readme', 'getting']) => '📖 Guides',
            Str::contains($filename, ['rule', 'doc_dome', 'convention']) => '📜 Rules',
            Str::contains($filename, ['api', 'endpoint', 'route']) => '🔌 API',
            default => '📄 Other',
        };
    }

    /**
     * Convert filename to human-readable title
     */
    protected function humanizeFilename(string $filename): string
    {
        return Str::of($filename)
            ->replace(['_', '-'], ' ')
            ->title()
            ->toString();
    }

    /**
     * Clear documentation cache
     */
    public function clearCache(): void
    {
        Cache::forget('docs:all_documents');
        
        // Clear individual document caches
        $docs = $this->getAllDocuments();
        foreach ($docs as $doc) {
            $pattern = "docs:content:{$doc['slug']}:*";
            // Note: This requires Redis or similar for pattern-based deletion
            // For file/database cache, we rely on expiration
        }
    }

    /**
     * Get documentation statistics
     */
    public function getStatistics(): array
    {
        $docs = $this->getAllDocuments();
        
        return [
            'total_documents' => $docs->count(),
            'total_words' => $docs->sum('word_count'),
            'total_size' => $docs->sum('size'),
            'categories' => $docs->groupBy('category')->map->count(),
            'last_updated' => $docs->max('modified'),
        ];
    }
}
