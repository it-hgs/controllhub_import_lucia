<?php

namespace App\Filament\Resources\Retailers\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class PaymentHistoryWidget extends Widget
{
    public ?Model $record = null;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.payment-history-widget';

    #[Computed]
    public function paymentHistory(): \Illuminate\Support\Collection
    {
        if (!$this->record) {
            return collect([]);
        }

        try {
            return DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d')
                ->where('inv_retailer_code', $this->record->code)
                ->select([
                    'inv_code',
                    'inv_invoice_number as inv_number',
                    'inv_invoice_date as inv_date',
                    'inv_value',
                    'inv_valuepay',
                    'inv_statuspay',
                    'inv_checkdate as inv_datepay',
                ])
                ->selectRaw('ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) as remaining')
                ->orderByDesc('inv_invoice_date')
                ->limit(50)
                ->get();
        } catch (\Throwable $e) {
            return collect([]);
        }
    }
}

