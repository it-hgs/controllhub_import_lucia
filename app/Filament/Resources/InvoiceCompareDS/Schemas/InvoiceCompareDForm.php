<?php

namespace App\Filament\Resources\InvoiceCompareDS\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InvoiceCompareDForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('invoice_number')
                    ->required(),
                TextInput::make('line_number')
                    ->required()
                    ->numeric(),
                TextInput::make('distributor_stock_keeping_unit'),
                TextInput::make('product_description'),
                TextInput::make('quantity')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('unit_of_measure'),
                TextInput::make('unit_price')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('$'),
                TextInput::make('subtotal')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('tax')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('net_value')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('discount_percentage'),
                Toggle::make('is_matched')
                    ->required(),
                Toggle::make('has_discrepancy')
                    ->required(),
                Select::make('matched_staging_detail_id')
                    ->relationship('matchedStagingDetail', 'id'),
                Textarea::make('discrepancy_notes')
                    ->columnSpanFull(),
            ]);
    }
}
