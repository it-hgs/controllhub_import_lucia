<?php

namespace App\Filament\Resources\Cekremaks\Pages;

use App\Filament\Resources\Cekremaks\CekremaksResource;
use App\Filament\Exports\CekNetValueExporter;
use App\Models\SalesInvoiceHead;
use App\Models\SqlServer\SqlServerSalesInvoiceHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class ListCekremaks extends ListRecords
{
    protected static string $resource = CekremaksResource::class;
    
    protected Width|string|null $maxContentWidth = Width::Full;


    protected function getHeaderActions(): array
    {
        return [
            // Export laporan perbandingan ke CSV
            ExportAction::make()
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->exporter(CekNetValueExporter::class),

            // Download PDF Report
            Action::make('downloadPdf')
                ->label('Download PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('warning')
                ->action(function () {
                    return $this->generatePdfReport();
                }),

            Action::make('refreshCache')
                ->label('Refresh SQL')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(function () {
                    // Clear all related caches
                    Cache::forget('sql_server_net_value_global');
                    Cache::forget('sql_server_net_value_export');
                    
                    Notification::make()
                        ->title('Cache dibersihkan')
                        ->body('Data akan di-refresh dari SQL Server.')
                        ->success()
                        ->send();
                }),
        ];
    }

    /**
     * Generate PDF Report
     */
    protected function generatePdfReport()
    {
        // Get data from local database - ordered by site_code first
        $heads = SalesInvoiceHead::where('user_id', Auth::id())
            ->orderBy('site_code', 'asc')
            ->orderBy('invoice_date', 'desc')
            ->get();

        if ($heads->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Import data terlebih dahulu sebelum download PDF.')
                ->warning()
                ->send();
            return;
        }

        // Get SQL Server data
        $invoiceNumbers = $heads->pluck('invoice_number')->toArray();
        
        try {
            $sqlServerData = SqlServerSalesInvoiceHead::whereIn('invoice_number', $invoiceNumbers)
                ->pluck('net_value', 'invoice_number')
                ->map(fn ($v) => (float) $v)
                ->toArray();
        } catch (\Throwable $e) {
            $sqlServerData = [];
        }

        // Prepare records for PDF - grouped by site_code
        $groupedRecords = [];
        $matchCount = 0;
        $mismatchCount = 0;
        $notInSqlCount = 0;

        foreach ($heads as $head) {
            $sqlValue = $sqlServerData[$head->invoice_number] ?? null;
            $siteCode = $head->site_code ?? 'UNKNOWN';
            
            if ($sqlValue === null) {
                $status = 'Belum di SQL';
                $difference = 'N/A';
                $notInSqlCount++;
            } else {
                $diff = (float)$head->net_value - (float)$sqlValue;
                $difference = number_format($diff, 2);
                
                if (abs($diff) < 0.01) {
                    $status = 'SESUAI';
                    $matchCount++;
                } else {
                    $status = 'TIDAK SESUAI';
                    $mismatchCount++;
                }
            }

            $groupedRecords[$siteCode][] = [
                'invoice_number' => $head->invoice_number,
                'invoice_date' => $head->invoice_date?->format('Y-m-d') ?? '-',
                'retailer_code' => $head->retailer_code,
                'net_value_csv' => (float) $head->net_value,
                'net_value_sql' => $sqlValue,
                'difference' => $difference,
                'status' => $status,
            ];
        }

        // Sort grouped records by site_code
        ksort($groupedRecords);

        // Generate PDF
        $pdf = Pdf::loadView('pdf.cek-net-value', [
            'grouped_records' => $groupedRecords,
            'total' => $heads->count(),
            'match_count' => $matchCount,
            'mismatch_count' => $mismatchCount,
            'not_in_sql_count' => $notInSqlCount,
            'generated_at' => now()->format('d M Y H:i:s'),
            'user_name' => Auth::user()->name ?? 'Unknown',
        ]);

        $pdf->setPaper('a4', 'landscape');

        $filename = 'laporan-cek-net-value-' . now()->format('Ymd-His') . '.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $filename);
    }
}
