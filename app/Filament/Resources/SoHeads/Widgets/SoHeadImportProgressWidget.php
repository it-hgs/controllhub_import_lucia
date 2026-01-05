<?php

namespace App\Filament\Resources\SoHeads\Widgets;

use Filament\Actions\Imports\Models\Import;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class SoHeadImportProgressWidget extends Widget
{
    protected string $view = 'filament.resources.so-heads.widgets.import-progress-widget';

    protected int|string|array $columnSpan = 'full';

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
            ->where('importer', 'App\Filament\Imports\SoHeadImporter')
            ->latest()
            ->first();

        // 2. Jika tidak ada yang jalan, cari yang BARU SAJA selesai (dalam 10 detik terakhir)
        if (!$import) {
            $import = Import::query()
                ->where('user_id', Auth::id())
                ->whereNotNull('completed_at')
                ->where('importer', 'App\Filament\Imports\SoHeadImporter')
                ->where('completed_at', '>=', now()->subSeconds(10))
                ->latest()
                ->first();
        }

        $this->activeImportId = $import?->id;
    }

    public function getActiveImportProperty()
    {
        if (!$this->activeImportId) {
            return null;
        }

        return Import::find($this->activeImportId);
    }

    public function getProgressPercentage(): int
    {
        $import = $this->activeImport;

        if (!$import || $import->total_rows == 0) {
            return 0;
        }

        return (int) (($import->processed_rows / $import->total_rows) * 100);
    }

    /**
     * Get estimated time remaining for the import
     */
    public function getEstimatedTimeRemaining(): ?string
    {
        $import = $this->activeImport;
        
        if (!$import || $import->processed_rows == 0) {
            return null;
        }
        
        $elapsed = $import->created_at->diffInSeconds(now());
        $rowsPerSecond = $import->processed_rows / max($elapsed, 1);
        $remainingRows = $import->total_rows - $import->processed_rows;
        $estimatedSeconds = $remainingRows / max($rowsPerSecond, 0.1);
        
        if ($estimatedSeconds < 60) {
            return round($estimatedSeconds) . ' detik';
        } elseif ($estimatedSeconds < 3600) {
            return round($estimatedSeconds / 60) . ' menit';
        }
        
        return round($estimatedSeconds / 3600, 1) . ' jam';
    }

    /**
     * Get import status text
     */
    public function getStatusText(): string
    {
        $import = $this->activeImport;
        
        if (!$import) {
            return 'Tidak ada import aktif';
        }
        
        if ($import->completed_at) {
            return "Selesai: {$import->successful_rows} baris berhasil";
        }
        
        $percentage = $this->getProgressPercentage();
        $eta = $this->getEstimatedTimeRemaining();
        
        return "Memproses: {$import->processed_rows}/{$import->total_rows} baris ({$percentage}%)" . 
               ($eta ? " - Estimasi: {$eta}" : '');
    }
}
