<?php

namespace App\Filament\Resources\SkuHistories\Pages;

use App\Filament\Resources\SkuHistories\SkuHistoryResource;
use App\Filament\Resources\SkuHistories\Schemas\SkuHistoryInfolist;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Response;

class ViewSkuHistory extends ViewRecord
{
    protected static string $resource = SkuHistoryResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadCsv')
                ->label('Download CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    // Ambil data hierarchy dari SkuHistoryInfolist
                    $hierarchy = SkuHistoryInfolist::getHierarchyData($this->record);
                    
                    // Flatten data untuk CSV
                    $csvData = [];
                    $csvData[] = [
                        'Inv Out Code',
                        'BKB Code',
                        'Dispatch Code',
                        'Invoice Number',
                        'SKU',
                        'Description',
                        'Qty',
                        'Unit',
                        'Harga Jual Invoice',
                        'Harga Beli Master',
                        'Total Jual (Invoice)',
                        'Total Beli (Master)',
                        'Margin %'
                    ];
                    
                    foreach ($hierarchy as $invOutCode => $invData) {
                        $bkbCode = $invData['bkb_code'] ?? '';
                        
                        foreach ($invData['dispatches'] as $dispatchCode => $dispatchData) {
                            foreach ($dispatchData['invoices'] as $invoiceNumber => $invoiceData) {
                                foreach ($invoiceData['skus'] as $sku) {
                                    $csvData[] = [
                                        $invOutCode,
                                        $bkbCode,
                                        $dispatchCode,
                                        $invoiceNumber,
                                        $sku['sku'] ?? '',
                                        $sku['description'] ?? '',
                                        $sku['qty'] ?? 0,
                                        $sku['unit'] ?? '',
                                        number_format($sku['unit_price_invoice'] ?? 0, 2, '.', ''),
                                        number_format($sku['harga_beli_pcs'] ?? 0, 2, '.', ''),
                                        number_format($sku['net_value'] ?? 0, 2, '.', ''),
                                        number_format($sku['total_harga_beli'] ?? 0, 2, '.', ''),
                                        $sku['margin'] !== null ? number_format($sku['margin'], 2, '.', '') : '',
                                    ];
                                }
                            }
                        }
                    }
                    
                    // Generate CSV content
                    $filename = 'sku_history_' . $this->record->inv_out_code . '_' . now()->format('YmdHis') . '.csv';
                    
                    $csvContent = '';
                    foreach ($csvData as $row) {
                        $csvContent .= '"' . implode('","', $row) . '"' . "\n";
                    }
                    
                    return response()->streamDownload(function () use ($csvContent) {
                        echo $csvContent;
                    }, $filename, [
                        'Content-Type' => 'text/csv',
                        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                    ]);
                }),
            // EditAction::make(),
        ];
    }
}
