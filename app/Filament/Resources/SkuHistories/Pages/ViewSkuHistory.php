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
            Action::make('print')
                ->label('Print')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn () => route('sku-history.print', ['inv_out_code' => $this->record->inv_out_code]))
                ->openUrlInNewTab(),
            Action::make('downloadCsv')
                ->label('Download CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    // Ambil data hierarchy dari SkuHistoryInfolist
                    $data = SkuHistoryInfolist::getHierarchyData($this->record);
                    $hierarchy = $data['hierarchy'] ?? [];
                    
                    // Flatten data untuk CSV
                    $csvData = [];
                    $csvData[] = [
                        'Inv Out Code',
                        'BKB Code',
                        'Dispatch Code',
                        'Invoice Number',
                        'SO Number',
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
                                        $invoiceData['sales_order_number'] ?? '-',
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
                                
                                // Subtotal per invoice
                                $invTotals = $invoiceData['invoice_totals'] ?? null;
                                if ($invTotals && $invTotals['sku_count'] > 0) {
                                    $csvData[] = [
                                        '', // Inv Out Code
                                        '', // BKB Code
                                        '', // Dispatch Code
                                        'SUBTOTAL: ' . $invoiceNumber, // Invoice Number
                                        '', // SO Number
                                        $invTotals['sku_count'] . ' SKU', // SKU
                                        '', // Description
                                        '', // Qty
                                        '', // Unit
                                        '', // Harga Jual Invoice
                                        '', // Harga Beli Master
                                        number_format($invTotals['total_net_value'] ?? 0, 2, '.', ''), // Total Jual
                                        number_format($invTotals['total_harga_beli'] ?? 0, 2, '.', ''), // Total Beli
                                        $invTotals['total_margin'] != 0 ? number_format($invTotals['total_margin'], 2, '.', '') : '', // Margin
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
