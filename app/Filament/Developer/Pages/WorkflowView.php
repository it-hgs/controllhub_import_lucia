<?php

namespace App\Filament\Developer\Pages;

use App\Models\DocDomeWorkflow;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class WorkflowView extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.developer.pages.workflow-view';

    protected static ?string $slug = 'workflow-detail/{record}';

    protected static bool $shouldRegisterNavigation = false;

    public ?DocDomeWorkflow $record = null;

    public function mount(int|DocDomeWorkflow $record): void
    {
        $this->record = $record instanceof DocDomeWorkflow ? $record : DocDomeWorkflow::findOrFail($record);
    }

    public function getTitle(): string
    {
        return $this->record?->name ?? 'Workflow Detail';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            url('/developer/module/' . urlencode($this->record?->module ?? '')) => $this->record?->module ?? 'Module',
            '#' => $this->record?->code ?? 'Workflow',
        ];
    }
}
