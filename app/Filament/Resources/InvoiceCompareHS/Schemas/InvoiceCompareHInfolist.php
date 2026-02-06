<?php

namespace App\Filament\Resources\InvoiceCompareHS\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class InvoiceCompareHInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('invoice_number'),
                TextEntry::make('sales_order_number'),
                TextEntry::make('retailer_code')
                    ->placeholder('-'),
                TextEntry::make('retailer_name')
                    ->placeholder('-'),
                TextEntry::make('distributor_code')
                    ->placeholder('-'),
                TextEntry::make('bill_to')
                    ->placeholder('-'),
                TextEntry::make('payer')
                    ->placeholder('-'),
                TextEntry::make('ship_to')
                    ->placeholder('-'),
                TextEntry::make('invoice_date')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('delivery_date')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('sold_to')
                    ->placeholder('-'),
                TextEntry::make('subtotal')
                    ->numeric(),
                TextEntry::make('tax')
                    ->numeric(),
                TextEntry::make('net_value')
                    ->numeric(),
                TextEntry::make('discount_format')
                    ->placeholder('-'),
                IconEntry::make('is_matched')
                    ->boolean(),
                IconEntry::make('has_discrepancy')
                    ->boolean(),
                TextEntry::make('matchedStaging.id')
                    ->label('Matched staging')
                    ->placeholder('-'),
                TextEntry::make('discrepancy_notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('imported_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
