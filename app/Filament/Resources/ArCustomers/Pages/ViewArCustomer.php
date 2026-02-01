<?php

namespace App\Filament\Resources\ArCustomers\Pages;

use App\Filament\Resources\ArCustomers\ArCustomerResource;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class ViewArCustomer extends Page implements HasTable
{
    use InteractsWithTable;
    
    protected static string $resource = ArCustomerResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    public string $record;

    public function getView(): string
    {
        return 'filament.resources.ar-customers.pages.view-ar-customer';
    }

    public function mount(string $record): void
    {
        $this->record = $record;
    }

    public function getTitle(): string|Htmlable
    {
        return "AR Detail: {$this->record}";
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
                DB::raw("ISNULL(invsales_from, 'Other') as source"),
                DB::raw('COUNT(*) as payment_count'),
                DB::raw('SUM(value_faktur_cash + inv_value_giro) as total_paid'),
            ])
            ->where('inv_retailer_code', $this->record)
            ->groupBy('invsales_from')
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

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d')
                ->where('inv_retailer_code', $this->record)
                ->orderBy('inv_invoice_date', 'desc')
            )
            ->columns([
                TextColumn::make('inv_invoice_number')
                    ->label('Invoice')
                    ->searchable(),
                    
                TextColumn::make('inv_invoice_date')
                    ->label('Date')
                    ->date('d M Y')
                    ->sortable(),
                    
                TextColumn::make('invsales_from')
                    ->label('From')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Driver' => 'success',
                        'Sales' => 'info',
                        default => 'gray',
                    }),
                    
                TextColumn::make('inv_type')
                    ->label('Method')
                    ->badge(),
                    
                TextColumn::make('value_faktur_cash')
                    ->label('Cash')
                    ->money('IDR'),
                    
                TextColumn::make('inv_value_giro')
                    ->label('Giro')
                    ->money('IDR'),
                    
                TextColumn::make('inv_closingcode')
                    ->label('Closing Code')
                    ->limit(20),
            ])
            ->striped()
            ->paginated([10, 25, 50]);
    }
}
