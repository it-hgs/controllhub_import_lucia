<?php

namespace App\Filament\Resources\SoHeads\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SoHeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Sales Order Info')
                    ->columns(3)
                    ->schema([
                        DatePicker::make('so_date')
                            ->label('SO Date')
                            ->displayFormat('d/m/Y'),

                        TextInput::make('so_number')
                            ->label('SO Number')
                            ->required()
                            ->maxLength(100),

                        Select::make('so_status')
                            ->label('Status')
                            ->options([
                                'Credit Checked' => 'Credit Checked',
                                'Pending' => 'Pending',
                                'Cancelled' => 'Cancelled',
                            ]),
                    ]),

                Section::make('Retailer Info')
                    ->columns(2)
                    ->schema([
                        TextInput::make('retailer_code')
                            ->label('Retailer Code')
                            ->maxLength(100),

                        TextInput::make('business_name')
                            ->label('Business Name')
                            ->maxLength(255),

                        Select::make('cat1')
                            ->label('Category 1')
                            ->options([
                                'RT' => 'RT',
                                'MT' => 'MT',
                            ]),

                        Select::make('cat2')
                            ->label('Category 2')
                            ->options([
                                'BZ1' => 'BZ1',
                                'BZ2' => 'BZ2',
                            ]),

                        TextInput::make('route')
                            ->label('Route')
                            ->maxLength(100),

                        TextInput::make('name')
                            ->label('Name')
                            ->maxLength(255),
                    ]),

                Section::make('Sales Rep')
                    ->columns(2)
                    ->schema([
                        TextInput::make('sr_code')
                            ->label('SR Code')
                            ->maxLength(100),

                        TextInput::make('sr_name')
                            ->label('SR Name')
                            ->maxLength(255),
                    ]),

                Section::make('Product Info')
                    ->columns(2)
                    ->schema([
                        TextInput::make('product_business_group')
                            ->label('Product Business Group')
                            ->maxLength(100),

                        TextInput::make('principal_stock_keeping_unit')
                            ->label('SKU')
                            ->maxLength(100),

                        Textarea::make('description')
                            ->label('Description')
                            ->columnSpanFull(),
                    ]),

                Section::make('Quantities & Amounts')
                    ->columns(4)
                    ->schema([
                        TextInput::make('order_quantity')
                            ->label('Order Qty')
                            ->numeric(),

                        TextInput::make('order_amt')
                            ->label('Order Amt')
                            ->numeric()
                            ->prefix('Rp'),

                        TextInput::make('confirmed_quantity')
                            ->label('Confirmed Qty')
                            ->numeric(),

                        TextInput::make('confirmed_amt')
                            ->label('Confirmed Amt')
                            ->numeric()
                            ->prefix('Rp'),

                        TextInput::make('picked_quantity')
                            ->label('Picked Qty')
                            ->numeric(),

                        TextInput::make('picked_amt')
                            ->label('Picked Amt')
                            ->numeric()
                            ->prefix('Rp'),

                        TextInput::make('packed_quantity')
                            ->label('Packed Qty')
                            ->numeric(),

                        TextInput::make('packed_amt')
                            ->label('Packed Amt')
                            ->numeric()
                            ->prefix('Rp'),

                        TextInput::make('delivered_quantity')
                            ->label('Delivered Qty')
                            ->numeric(),

                        TextInput::make('invoice_amt')
                            ->label('Invoice Amt')
                            ->numeric()
                            ->prefix('Rp'),

                        TextInput::make('sales_before_tax_amt')
                            ->label('Sales Before Tax')
                            ->numeric()
                            ->prefix('Rp'),

                        TextInput::make('tax_amt')
                            ->label('Tax Amt')
                            ->numeric()
                            ->prefix('Rp'),
                    ]),

                Section::make('Additional')
                    ->columns(3)
                    ->schema([
                        TextInput::make('category')
                            ->label('Category')
                            ->maxLength(50),

                        TextInput::make('invoice_discount')
                            ->label('Invoice Discount')
                            ->numeric()
                            ->prefix('Rp'),

                        Select::make('upload_status')
                            ->label('Upload Status')
                            ->options([
                                'pending' => 'Pending',
                                'sent' => 'Sent',
                                'failed' => 'Failed',
                            ])
                            ->disabled(),

                        Textarea::make('upload_message')
                            ->label('Upload Message')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
