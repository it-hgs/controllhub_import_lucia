<?php

namespace App\Filament\Resources\InvoiceStagingHS\Pages;

use App\Filament\Resources\InvoiceStagingHS\InvoiceStagingHResource;
use App\Models\InvoiceCompareH;
use App\Services\InvoiceReconciliationService;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoiceStagingH extends ViewRecord
{
    protected static string $resource = InvoiceStagingHResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_comparison')
                ->label('View Comparison')
                ->icon('heroicon-o-document-magnifying-glass')
                ->color('info')
                ->modalHeading('Invoice Comparison')
                ->modalWidth('5xl')
                ->visible(function () {
                    return InvoiceCompareH::where('sales_order_number', $this->record->sales_order_number)->exists();
                })
                ->modalContent(function () {
                    $service = new InvoiceReconciliationService();
                    $comparison = $service->getComparisonData($this->record);
                    
                    if (!$comparison) {
                        return view('filament.components.no-comparison');
                    }
                    
                    return view('filament.components.invoice-comparison', [
                        'staging' => $this->record,
                        'compare' => $comparison['compare_header'],
                        'stagingDetails' => $this->record->details,
                        'compareDetails' => $comparison['compare_details'],
                    ]);
                }),
            
            // EditAction::make(),
        ];
    }
}
