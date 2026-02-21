<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocWorkflow;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class WorkflowView extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.developer.pages.workflow-view';

    protected static ?string $slug = 'workflow-detail/{record}';

    protected static bool $shouldRegisterNavigation = false;

    public ?DomeDocWorkflow $record = null;

    public function mount(int|DomeDocWorkflow $record): void
    {
        $this->record = $record instanceof DomeDocWorkflow ? $record : DomeDocWorkflow::findOrFail($record);
    }

    public function getTitle(): string
    {
        return $this->record?->title ?? 'Workflow Detail';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            url('/developer/workflows-list') => 'Workflows',
            '#' => $this->record?->title ?? 'Workflow',
        ];
    }
}
