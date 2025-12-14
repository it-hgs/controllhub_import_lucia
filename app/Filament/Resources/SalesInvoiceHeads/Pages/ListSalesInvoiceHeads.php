<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Pages;

use App\Filament\Resources\SalesInvoiceHeads\SalesInvoiceHeadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListSalesInvoiceHeads extends ListRecords
{
    protected static string $resource = SalesInvoiceHeadResource::class;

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
        return [
            'all' => Tab::make('All'),
            'invalid_retailer' => Tab::make('Invalid Shop')
                ->query(fn ($query) => $query->where('is_retailer_valid', false))
                ->badge(SalesInvoiceHeadResource::getEloquentQuery()->where('user_id', auth()->id())->where('is_retailer_valid', false)->count())
                ->badgeColor('danger'),
            'invalid_terms' => Tab::make('Invalid Terms')
                ->query(fn ($query) => $query->where('is_terms_valid', false))
                ->badge(SalesInvoiceHeadResource::getEloquentQuery()->where('user_id', auth()->id())->where('is_terms_valid', false)->count())
                ->badgeColor('warning'),
            'duplicate' => Tab::make('Duplicate')
                ->query(fn ($query) => $query->where('is_invoice_unique', false))
                ->badge(SalesInvoiceHeadResource::getEloquentQuery()->where('user_id', auth()->id())->where('is_invoice_unique', false)->count())
                ->badgeColor('danger'),
            'integrity_error' => Tab::make('Empty Details')
                ->query(fn ($query) => $query->doesntHave('details'))
                ->badge(SalesInvoiceHeadResource::getEloquentQuery()->where('user_id', auth()->id())->doesntHave('details')->count())
                ->badgeColor('danger'),
        ];
    }
}
