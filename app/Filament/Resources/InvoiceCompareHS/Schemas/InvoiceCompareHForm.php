<?php

namespace App\Filament\Resources\InvoiceCompareHS\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InvoiceCompareHForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('invoice_number')
                    ->required(),
                TextInput::make('sales_order_number')
                    ->required(),
                TextInput::make('retailer_code'),
                TextInput::make('retailer_name'),
                TextInput::make('distributor_code'),
                TextInput::make('bill_to'),
                TextInput::make('payer'),
                TextInput::make('ship_to'),
                DatePicker::make('invoice_date'),
                DatePicker::make('delivery_date'),
                TextInput::make('sold_to'),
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
                TextInput::make('discount_format'),
                Toggle::make('is_matched')
                    ->required(),
                Toggle::make('has_discrepancy')
                    ->required(),
                Select::make('matched_staging_id')
                    ->relationship('matchedStaging', 'id'),
                Textarea::make('discrepancy_notes')
                    ->columnSpanFull(),
                DateTimePicker::make('imported_at'),
            ]);
    }
}
