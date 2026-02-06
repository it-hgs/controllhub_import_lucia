<?php

namespace App\Filament\Resources\InvoiceCompareDS\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class InvoiceCompareDInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('invoice_number'),
                TextEntry::make('line_number')
                    ->numeric(),
                TextEntry::make('distributor_stock_keeping_unit')
                    ->placeholder('-'),
                TextEntry::make('product_description')
                    ->placeholder('-'),
                TextEntry::make('quantity')
                    ->numeric(),
                TextEntry::make('unit_of_measure')
                    ->placeholder('-'),
                TextEntry::make('unit_price')
                    ->money(),
                TextEntry::make('subtotal')
                    ->numeric(),
                TextEntry::make('tax')
                    ->numeric(),
                TextEntry::make('net_value')
                    ->numeric(),
                TextEntry::make('discount_percentage')
                    ->placeholder('-'),
                IconEntry::make('is_matched')
                    ->boolean(),
                IconEntry::make('has_discrepancy')
                    ->boolean(),
                TextEntry::make('matchedStagingDetail.id')
                    ->label('Matched staging detail')
                    ->placeholder('-'),
                TextEntry::make('discrepancy_notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
