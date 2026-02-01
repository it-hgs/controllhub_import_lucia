<?php

namespace App\Filament\Resources\Retailers\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class RetailerInvoicesWidget extends Widget
{
    public ?Model $record = null;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.retailer-invoices-widget';

    public ?string $retailerCode = null;

    public function mount(): void
    {
        $this->retailerCode = $this->record?->code;
    }

    #[Computed]
    public function outstandingInvoices(): \Illuminate\Support\Collection
    {
        $retailerCode = $this->retailerCode ?? $this->record?->code;
        
        if (!$retailerCode) {
            return collect([]);
        }

        try {
            $invoices = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d')
                ->where('inv_retailer_code', $retailerCode)
                ->where('inv_statuspay', '01')
                ->select([
                    'inv_code',
                    'inv_invoice_number as inv_number',
                    'inv_invoice_date as inv_date',
                    'inv_value',
                    'inv_valuepay',
                ])
                ->selectRaw('ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) as outstanding')
                ->orderByDesc('inv_invoice_date')
                ->limit(50)
                ->get();

            // Get gantungan detail for each invoice
            foreach ($invoices as $invoice) {
                $gantungan = DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_d')
                    ->where('inv_invoice_number', $invoice->inv_number)
                    ->where('inv_statuspay', '01')
                    ->select([
                        'inv_product_code',
                        'inv_product_name',
                        'inv_value',
                        'inv_valuepay',
                    ])
                    ->selectRaw('ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) as item_outstanding')
                    ->get();
                
                $invoice->gantungan = $gantungan;
            }

            return $invoices;
        } catch (\Throwable $e) {
            return collect([]);
        }
    }
}

