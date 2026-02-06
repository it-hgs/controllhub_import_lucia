<?php

namespace App\Filament\Resources\InvoiceStagingHS\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class InvoiceStagingHForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('vendor_so_code')
                    ->required(),
                TextInput::make('vendor_so_number'),
                TextInput::make('invimp_code'),
                TextInput::make('invoice_number'),
                TextInput::make('sales_order_number'),
                TextInput::make('retailer_code'),
                TextInput::make('business_name'),
                DateTimePicker::make('header_order_date'),
                DateTimePicker::make('header_request_delivery_date'),
                DateTimePicker::make('invoice_date'),
                DateTimePicker::make('delivered_date'),
                TextInput::make('gross_value')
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
                TextInput::make('net_value')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('line_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('rec_comcode'),
                TextInput::make('rec_areacode'),
                TextInput::make('site_code'),
                TextInput::make('payment_method'),
                TextInput::make('order_type'),
                Select::make('status')
                    ->options(['draft' => 'Draft', 'ready' => 'Ready', 'sent' => 'Sent', 'error' => 'Error'])
                    ->default('draft')
                    ->required(),
                Textarea::make('error_message')
                    ->columnSpanFull(),
                DateTimePicker::make('sent_at'),
                TextInput::make('created_by'),
                TextInput::make('updated_by'),
            ]);
    }
}
