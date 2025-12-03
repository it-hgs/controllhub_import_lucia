<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Schemas;

use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

class SalesInvoiceHeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Section::make('Informasi Utama')
                            ->icon('heroicon-o-document-text')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextEntry::make('invoice_number')
                                    ->label('Invoice Number'),

                                TextEntry::make('site_code')
                                    ->label('Site Code'),

                                TextEntry::make('sales_order_number')
                                    ->label('Sales Order No')
                                    ->placeholder('-'),

                                TextEntry::make('customer_purchase_order_number')
                                    ->label('Customer PO No')
                                    ->placeholder('-'),
                            ]),

                        Section::make('Detail Toko & Sales')
                            ->icon('heroicon-o-building-storefront')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextEntry::make('retailer_code')
                                    ->label('Kode Toko')
                                    ->placeholder('-'),

                                TextEntry::make('retailer_name')
                                    ->label('Nama Toko')
                                    ->placeholder('-'),

                                TextEntry::make('sales_representative_code')
                                    ->label('Kode Sales')
                                    ->placeholder('-'),
                                
                                TextEntry::make('terms')
                                    ->label('Terms')
                                    ->placeholder('-'),

                                TextEntry::make('remarks')
                                    ->label('Catatan (Remarks)')
                                    ->helperText('0 = Cash, 1-12 = Credit/Debit/Lain-lain')
                                    ->columnSpanFull()
                                    ->placeholder('-'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Group::make()
                    ->schema([
                        Section::make('Tanggal Penting')
                            ->icon('heroicon-o-calendar')
                            ->collapsible()
                            ->schema([
                                TextEntry::make('invoice_date')
                                    ->label('Tanggal Invoice')
                                    ->date(),

                                TextEntry::make('sales_order_date')
                                    ->label('Tanggal SO')
                                    ->date()
                                    ->placeholder('-'),

                                TextEntry::make('delivered_date')
                                    ->label('Tanggal Kirim')
                                    ->date()
                                    ->placeholder('-'),

                                TextEntry::make('proof_of_delivery_date')
                                    ->label('Tanggal POD')
                                    ->date()
                                    ->placeholder('-'),
                            ]),

                        Section::make('Keuangan')
                            ->icon('heroicon-o-currency-dollar')
                            ->collapsible()
                            ->schema([
                                TextEntry::make('invoice_discount')
                                    ->label('Diskon Invoice')
                                    ->numeric(2)
                                    ->prefix('Rp'),

                                TextEntry::make('invoice_discrepancy')
                                    ->label('Selisih (Discrepancy)')
                                    ->numeric(2)
                                    ->prefix('Rp'),

                                TextEntry::make('promotional_discount')
                                    ->label('Diskon Promo')
                                    ->numeric(2)
                                    ->prefix('Rp'),

                                TextEntry::make('net_value')
                                    ->label('Total Net')
                                    ->numeric(2)
                                    ->prefix('Rp'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),

                Section::make('Detail Item Barang')
                    ->icon('heroicon-o-shopping-cart')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('details')
                            ->hiddenLabel()
                            ->columns(8)
                            ->schema([
                                TextEntry::make('line_number')
                                    ->label('Line'),

                                TextEntry::make('distributor_stock_keeping_unit')
                                    ->label('SKU')
                                    ->columnSpan(2),

                                TextEntry::make('unit_quantity')
                                    ->label('Qty Unit')
                                    ->numeric(2),

                                TextEntry::make('unit')
                                    ->label('Unit'),

                                TextEntry::make('eaches_quantity')
                                    ->label('Qty Pcs')
                                    ->numeric(2),

                                TextEntry::make('unit_price')
                                    ->label('Harga / Unit')
                                    ->numeric(2)
                                    ->prefix('Rp'),

                                TextEntry::make('gross_value')
                                    ->label('Gross')
                                    ->numeric(2)
                                    ->prefix('Rp'),

                                TextEntry::make('discount_percentage')
                                    ->label('Disc %')
                                    ->numeric(2)
                                    ->suffix('%'),

                                TextEntry::make('net_value')
                                    ->label('Net')
                                    ->numeric(2)
                                    ->prefix('Rp'),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(3);
    }
}
