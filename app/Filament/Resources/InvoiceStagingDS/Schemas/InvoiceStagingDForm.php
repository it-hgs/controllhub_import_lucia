<?php

namespace App\Filament\Resources\InvoiceStagingDS\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceStagingDForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('invoice_staging_h_id')
                    ->required()
                    ->numeric(),
                TextInput::make('vendor_so_code')
                    ->required(),
                TextInput::make('vendor_so_detail_id')
                    ->numeric(),
                TextInput::make('invimp_no')
                    ->required()
                    ->numeric(),
                TextInput::make('line_number')
                    ->numeric(),
                TextInput::make('distributor_stock_keeping_unit'),
                TextInput::make('principal_stock_keeping_unit'),
                TextInput::make('product_name'),
                TextInput::make('unit'),
                TextInput::make('unit_quantity')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('eaches_quantity'),
                TextInput::make('unit_price')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('$'),
                TextInput::make('gross_value')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('discount_percentage')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('discount_value')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('ppn_value')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('subtotal_after_discount')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('net_value')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('harga_beli')
                    ->numeric(),
                TextInput::make('cogs')
                    ->numeric(),
                TextInput::make('margin')
                    ->numeric(),
                TextInput::make('rec_comcode'),
                TextInput::make('rec_areacode'),
            ]);
    }
}
