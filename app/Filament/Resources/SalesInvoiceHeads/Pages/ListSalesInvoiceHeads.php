<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Pages;

use App\Filament\Resources\SalesInvoiceHeads\SalesInvoiceHeadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Filament\Support\Enums\Width;
class ListSalesInvoiceHeads extends ListRecords
{
    protected static string $resource = SalesInvoiceHeadResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\SalesInvoiceHeads\Widgets\SalesInvoiceHeadStats::class,
            \App\Filament\Resources\SalesInvoiceHeads\Widgets\ImportProgressWidget::class,
        ];
    }

    public function getTabs(): array
    {
        $userId = Auth::id();
        
        // Cache badge counts for 30 seconds to reduce queries
        $counts = Cache::remember("invoice_tabs_counts_{$userId}", 30, function () use ($userId) {
            $baseQuery = SalesInvoiceHeadResource::getEloquentQuery()
                ->where('user_id', $userId)
                ->where('upload_status', '!=', 'sent');
            
            return [
                'invalid_retailer' => (clone $baseQuery)->where('is_retailer_valid', false)->count(),
                'invalid_terms' => (clone $baseQuery)->where('is_terms_valid', false)->count(),
                'duplicate' => (clone $baseQuery)->where('is_invoice_unique', false)->count(),
                'empty_details' => (clone $baseQuery)->whereNotExists(function ($subquery) {
                    $subquery->select(DB::raw(1))
                        ->from('sales_invoice_details')
                        ->whereColumn('sales_invoice_details.invoice_number', 'sales_invoice_heads.invoice_number')
                        ->whereColumn('sales_invoice_details.user_id', 'sales_invoice_heads.user_id')
                        ->whereNull('sales_invoice_details.deleted_at');
                })->count(),
            ];
        });

        return [
            'all' => Tab::make('All'),
            'invalid_retailer' => Tab::make('Invalid Shop')
                ->query(fn ($query) => $query->where('is_retailer_valid', false))
                ->badge($counts['invalid_retailer'])
                ->badgeColor('danger'),
            'invalid_terms' => Tab::make('Invalid Terms')
                ->query(fn ($query) => $query->where('is_terms_valid', false))
                ->badge($counts['invalid_terms'])
                ->badgeColor('warning'),
            'duplicate' => Tab::make('Duplicate')
                ->query(fn ($query) => $query->where('is_invoice_unique', false))
                ->badge($counts['duplicate'])
                ->badgeColor('danger'),
            'integrity_error' => Tab::make('Empty Details')
                ->query(fn ($query) => $query->whereNotExists(function ($subquery) {
                    $subquery->select(DB::raw(1))
                        ->from('sales_invoice_details')
                        ->whereColumn('sales_invoice_details.invoice_number', 'sales_invoice_heads.invoice_number')
                        ->whereColumn('sales_invoice_details.user_id', 'sales_invoice_heads.user_id')
                        ->whereNull('sales_invoice_details.deleted_at');
                }))
                ->badge($counts['empty_details'])
                ->badgeColor('danger'),
        ];
    }
}
