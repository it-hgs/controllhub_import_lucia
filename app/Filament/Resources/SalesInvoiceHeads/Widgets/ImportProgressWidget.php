<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Widgets;

use Filament\Actions\Imports\Models\Import;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class ImportProgressWidget extends Widget
{
    protected string $view = 'filament.resources.sales-invoice-heads.widgets.import-progress-widget';

    protected int | string | array $columnSpan = 'full';

    // Poll every 1 second
    protected $listeners = ['refreshImportProgress' => '$refresh'];

    public ?int $activeImportId = null;

    public function mount()
    {
        $this->checkActiveImport();
    }

    public function checkActiveImport()
    {
        // 1. Cari yang sedang jalan (Pending / Processing)
        $import = Import::query()
            ->where('user_id', Auth::id())
            ->whereNull('completed_at')
            ->where('importer', 'App\Filament\Imports\SalesInvoiceHeadImporter') 
            ->latest()
            ->first();

        // 2. Jika tidak ada yang jalan, cari yang BARU SAJA selesai (dalam 10 detik terakhir)
        if (! $import) {
            $import = Import::query()
                ->where('user_id', Auth::id())
                ->whereNotNull('completed_at')
                ->where('importer', 'App\Filament\Imports\SalesInvoiceHeadImporter')
                ->where('completed_at', '>=', now()->subSeconds(10)) 
                ->latest()
                ->first();
        }

        $this->activeImportId = $import?->id;
    }

    public function getActiveImportProperty()
    {
        if (! $this->activeImportId) {
            return null;
        }

        return Import::find($this->activeImportId);
    }

    public function getProgressPercentage(): int
    {
        $import = $this->activeImport;

        if (! $import || $import->total_rows == 0) {
            return 0;
        }

        return (int) (($import->processed_rows / $import->total_rows) * 100);
    }
}
