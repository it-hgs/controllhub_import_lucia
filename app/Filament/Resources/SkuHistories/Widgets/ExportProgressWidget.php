<?php

namespace App\Filament\Resources\SkuHistories\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class ExportProgressWidget extends Widget
{
    protected string $view = 'filament.resources.sku-histories.widgets.export-progress-widget';

    protected int|string|array $columnSpan = 'full';

    public ?string $exportKey = null;
    public int $progress = 0;
    public string $message = '';
    public string $status = 'idle';

    public function mount()
    {
        $this->checkActiveExport();
    }

    public function checkActiveExport()
    {
        // Cari export key yang aktif untuk user ini
        $pattern = 'export_progress_' . Auth::id() . '_*';
        
        // Get all cache keys yang match pattern (simplified - check recent exports)
        // Karena Laravel Cache tidak support pattern matching langsung untuk all drivers,
        // kita gunakan approach dengan TTL dan recent timestamp
        
        // Cek export dalam 5 menit terakhir
        for ($i = 0; $i < 300; $i++) {
            $timestamp = time() - $i;
            $key = 'export_progress_' . Auth::id() . '_' . $timestamp;
            $data = Cache::get($key);
            
            if ($data && $data['status'] !== 'completed') {
                $this->exportKey = $key;
                $this->updateFromCache($data);
                break;
            }
            
            // Check completed exports in last 10 seconds
            if ($i < 10 && $data && $data['status'] === 'completed') {
                $this->exportKey = $key;
                $this->updateFromCache($data);
                break;
            }
        }
    }

    public function updateProgress()
    {
        if (!$this->exportKey) {
            return;
        }

        $data = Cache::get($this->exportKey);

        if ($data) {
            $this->updateFromCache($data);
        }
    }

    protected function updateFromCache($data)
    {
        $this->progress = $data['progress'] ?? 0;
        $this->message = $data['message'] ?? '';
        $this->status = $data['status'] ?? 'idle';
    }

    public function getProgressPercentage(): int
    {
        return $this->progress;
    }

    public function isExporting(): bool
    {
        return $this->status === 'processing' && $this->progress < 100;
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed' || $this->progress >= 100;
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function hideWidget()
    {
        if ($this->exportKey) {
            Cache::forget($this->exportKey);
        }
        $this->exportKey = null;
        $this->status = 'idle';
    }
}
