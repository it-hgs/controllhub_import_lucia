<?php

namespace App\Filament\Resources\SalesInvoiceDetails\Schemas;

use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

class SalesInvoiceDetailInfolist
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
                                    ->label('Invoice No'),

                                TextEntry::make('site_code')
                                    ->label('Site Code'),

                                TextEntry::make('type')
                                    ->label('Type'),
                            ]),

                        Section::make('Detail Item')
                            ->icon('heroicon-o-cube')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextEntry::make('line_number')
                                    ->label('Line Number'),

                                TextEntry::make('distributor_stock_keeping_unit')
                                    ->label('SKU'),

                                TextEntry::make('unit')
                                    ->label('Unit')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),

                Group::make()
                    ->schema([
                        Section::make('Kuantitas & Harga')
                            ->icon('heroicon-o-currency-dollar')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextEntry::make('unit_quantity')
                                    ->label('Qty Unit')
                                    ->numeric(2),

                                TextEntry::make('eaches_quantity')
                                    ->label('Qty Eaches')
                                    ->numeric(2),

                                TextEntry::make('unit_price')
                                    ->label('Harga Satuan')
                                    ->numeric(2)
                                    ->prefix('Rp'),

                                TextEntry::make('gross_value')
                                    ->label('Gross Value')
                                    ->numeric(2)
                                    ->prefix('Rp'),
                            ]),

                        Section::make('Diskon & Net')
                            ->icon('heroicon-o-percent-badge')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextEntry::make('discount_percentage')
                                    ->label('Disc %')
                                    ->numeric(2)
                                    ->suffix('%'),

                                TextEntry::make('net_value')
                                    ->label('Net Value')
                                    ->numeric(2)
                                    ->prefix('Rp'),

                                TextEntry::make('last_updated_at')
                                    ->label('Last Updated')
                                    ->dateTime()
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(2);
    }
}
