<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class ArCustomerDetail extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-user';
    protected static ?string $navigationLabel = 'AR Customer Detail';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $slug = 'ar-customer-detail/{record}';
    
    protected Width|string|null $maxContentWidth = Width::Full;

    public ?string $record = null;

    public function mount(string $record): void
    {
        $this->record = $record;
    }

    public function getView(): string
    {
        return 'filament.pages.ar-customer-detail';
    }

    public function getTitle(): string
    {
        return $this->record ? "AR Detail: {$this->record}" : 'AR Customer Detail';
    }

    #[Computed]
    public function customerInfo(): ?object
    {
        return DB::connection('sqlsrv_tgu')->table('tgu_ms_retailer')
            ->where('code', $this->record)
            ->first();
    }

    #[Computed]
    public function arSummary(): ?object
    {
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d')
            ->select([
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('SUM(inv_value) as total_invoice'),
                DB::raw('SUM(inv_valuepay) as total_paid'),
                DB::raw('SUM(inv_value - ISNULL(inv_valuepay, 0)) as outstanding'),
            ])
            ->where('inv_retailer_code', $this->record)
            ->where('inv_statuspay', '01')
            ->first();
    }

    #[Computed]
    public function paymentSummary(): array
    {
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d')
            ->select([
                DB::raw("CASE 
                    WHEN invsales_from IS NULL OR invsales_from = '' THEN 'Other'
                    WHEN invsales_from = 'NONE' THEN 'Other'
                    ELSE invsales_from 
                END as source"),
                DB::raw('COUNT(*) as payment_count'),
                DB::raw('SUM(value_faktur_cash + ISNULL(inv_value_giro, 0)) as total_paid'),
            ])
            ->where('inv_retailer_code', $this->record)
            ->groupBy(DB::raw("CASE 
                WHEN invsales_from IS NULL OR invsales_from = '' THEN 'Other'
                WHEN invsales_from = 'NONE' THEN 'Other'
                ELSE invsales_from 
            END"))
            ->get()
            ->toArray();
    }

    #[Computed]
    public function outstandingInvoices(): array
    {
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d')
            ->select([
                'inv_invoice_number',
                'inv_invoice_date',
                'inv_value',
                'inv_valuepay',
                DB::raw('inv_value - ISNULL(inv_valuepay, 0) as sisa'),
            ])
            ->where('inv_retailer_code', $this->record)
            ->where('inv_statuspay', '01')
            ->orderBy('inv_invoice_date', 'desc')
            ->get()
            ->toArray();
    }

    #[Computed]
    public function paymentHistory(): array
    {
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d')
            ->select([
                'inv_invoice_number',
                'inv_invoice_date',
                'invsales_from',
                'inv_type',
                'value_faktur_cash',
                'inv_value_giro',
                'inv_closingcode',
            ])
            ->where('inv_retailer_code', $this->record)
            ->orderBy('inv_invoice_date', 'desc')
            ->limit(50)
            ->get()
            ->toArray();
    }

    public function getBreadcrumbs(): array
    {
        return [
            route('filament.admin.pages.ar-customers') => 'AR per Customer',
            '#' => $this->record,
        ];
    }
}
