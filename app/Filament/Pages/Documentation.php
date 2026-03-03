<?php

namespace App\Filament\Pages;

use App\Services\DocumentationService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

class Documentation extends Page
{
    protected static bool $shouldRegisterNavigation = false;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;
    protected Width|string|null $maxContentWidth = Width::Full;
    protected static ?string $navigationLabel = 'Documentation';
    protected static ?string $title = 'Documentation';
    protected static string|UnitEnum|null $navigationGroup = 'System';
    protected static ?int $navigationSort = 100;
    
    protected string $view = 'filament.pages.documentation';

    public ?string $selectedDoc = null;
    public string $searchQuery = '';

    protected DocumentationService $docService;

    public function boot(): void
    {
        $this->docService = app(DocumentationService::class);
    }

    public function mount(): void
    {
        $this->docService = app(DocumentationService::class);
        
        $docs = $this->docService->getAllDocuments();
        if ($docs->isNotEmpty()) {
            // Default to first doc or specific doc from query
            $this->selectedDoc = request()->query('doc', $docs->first()['slug'] ?? null);
        }
    }

    /**
     * Get all documentation files
     */
    public function getDocumentationFiles(): \Illuminate\Support\Collection
    {
        return $this->docService->getAllDocuments();
    }

    /**
     * Get documents grouped by category
     */
    public function getGroupedDocuments(): \Illuminate\Support\Collection
    {
        $docs = $this->searchQuery 
            ? $this->docService->search($this->searchQuery)
            : $this->docService->getAllDocuments();
            
        return $docs->groupBy('category')->sortKeys();
    }

    /**
     * Get rendered markdown content for selected document
     */
    public function getDocumentContent(): ?string
    {
        if (!$this->selectedDoc) {
            return null;
        }

        $content = $this->docService->getRenderedContent($this->selectedDoc);
        
        return $content ?? '<div class="text-red-500">Document not found.</div>';
    }

    /**
     * Get table of contents from markdown
     */
    public function getTableOfContents(): array
    {
        if (!$this->selectedDoc) {
            return [];
        }

        return $this->docService->getTableOfContents($this->selectedDoc);
    }

    /**
     * Get document metadata
     */
    public function getDocumentMeta(): ?array
    {
        if (!$this->selectedDoc) {
            return null;
        }

        return $this->docService->getDocument($this->selectedDoc);
    }

    /**
     * Select a document
     */
    public function selectDocument(string $slug): void
    {
        $this->selectedDoc = $slug;
    }

    /**
     * Get statistics
     */
    public function getStatistics(): array
    {
        return $this->docService->getStatistics();
    }
}
