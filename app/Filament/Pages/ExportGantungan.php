<?php

namespace App\Filament\Pages;

use App\Models\InvoiceStagingH;
use App\Services\StagingExportService;
use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ExportGantungan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static ?string $navigationLabel = 'Export Gantungan';
    protected static ?string $title = 'Export Gantungan ke CSV';
    protected static string|\UnitEnum|null $navigationGroup = 'Invoice Staging';
    protected static ?int $navigationSort = 30;

    public function getView(): string
    {
        return 'filament.pages.export-gantungan';
    }

    // Filter properties
    public ?string $date_from = null;
    public ?string $date_to = null;
    public ?string $status = 'all';

    // Data properties
    public Collection $stagings;
    public array $summary = [];
    public bool $hasFiltered = false;

    public function mount(): void
    {
        $this->stagings = collect();
        $this->summary = [
            'total_so' => 0,
            'total_items' => 0,
            'total_value' => 0,
        ];
    }

    public function filter(): void
    {
        $service = new StagingExportService();

        $filters = [
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'status' => $this->status,
        ];

        $this->stagings = $service->getStagingData($filters);
        $this->summary = $service->getSummary($this->stagings);
        $this->hasFiltered = true;

        if ($this->stagings->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Tidak ada data staging yang ditemukan dengan filter ini.')
                ->warning()
                ->send();
        }
    }

    public function resetFilter(): void
    {
        $this->date_from = null;
        $this->date_to = null;
        $this->status = 'all';
        $this->stagings = collect();
        $this->summary = [
            'total_so' => 0,
            'total_items' => 0,
            'total_value' => 0,
        ];
        $this->hasFiltered = false;
    }

    public function exportHeader(): StreamedResponse
    {
        if ($this->stagings->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Silakan filter data terlebih dahulu.')
                ->warning()
                ->send();
            return response()->streamDownload(function () {
                echo '';
            }, 'empty.csv');
        }

        $service = new StagingExportService();
        $csv = $service->generateHeaderCsv($this->stagings);
        $filename = 'Export_Staging_H_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportDetail(): StreamedResponse
    {
        if ($this->stagings->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Silakan filter data terlebih dahulu.')
                ->warning()
                ->send();
            return response()->streamDownload(function () {
                echo '';
            }, 'empty.csv');
        }

        $service = new StagingExportService();
        $csv = $service->generateDetailCsv($this->stagings);
        $filename = 'Export_Staging_D_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportAll(): StreamedResponse
    {
        if ($this->stagings->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Silakan filter data terlebih dahulu.')
                ->warning()
                ->send();
            return response()->streamDownload(function () {
                echo '';
            }, 'empty.zip');
        }

        $service = new StagingExportService();
        $headerCsv = $service->generateHeaderCsv($this->stagings);
        $detailCsv = $service->generateDetailCsv($this->stagings);
        
        $date = now()->format('Y-m-d');
        $zipFilename = "Export_Staging_{$date}.zip";

        return response()->streamDownload(function () use ($headerCsv, $detailCsv, $date) {
            $tempFile = tempnam(sys_get_temp_dir(), 'staging_export_');
            
            $zip = new ZipArchive();
            if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFromString("Export_Staging_H_{$date}.csv", $headerCsv);
                $zip->addFromString("Export_Staging_D_{$date}.csv", $detailCsv);
                $zip->close();
                
                readfile($tempFile);
                unlink($tempFile);
            }
        }, $zipFilename, [
            'Content-Type' => 'application/zip',
        ]);
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }
}
