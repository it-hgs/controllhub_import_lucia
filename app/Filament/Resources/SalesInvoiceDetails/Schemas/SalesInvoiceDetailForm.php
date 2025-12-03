<?php

namespace App\Filament\Resources\SalesInvoiceDetails\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Group;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SalesInvoiceDetailForm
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
                                Select::make('invoice_number')
                                    ->label('Invoice')
                                    ->relationship('head', 'invoice_number')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->getOptionLabelFromRecordUsing(fn ($record) =>
                                        $record->invoice_number . ' - ' . ($record->retailer_name ?? '')
                                    )
                                    ->columnSpanFull(),

                                TextInput::make('site_code')
                                    ->label('Site Code')
                                    ->required()
                                    ->maxLength(50),

                                TextInput::make('type')
                                    ->label('Type')
                                    ->maxLength(50),
                            ]),

                        Section::make('Detail Item')
                            ->icon('heroicon-o-cube')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextInput::make('line_number')
                                    ->label('Line Number')
                                    ->numeric()
                                    ->default(1),

                                TextInput::make('distributor_stock_keeping_unit')
                                    ->label('SKU')
                                    ->maxLength(100),

                                TextInput::make('unit')
                                    ->label('Unit')
                                    ->maxLength(50)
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
                                TextInput::make('unit_quantity')
                                    ->label('Qty Unit')
                                    ->numeric()
                                    ->default(0),

                                TextInput::make('eaches_quantity')
                                    ->label('Qty Eaches')
                                    ->numeric()
                                    ->default(0),

                                TextInput::make('unit_price')
                                    ->label('Harga Satuan')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),

                                TextInput::make('gross_value')
                                    ->label('Gross Value')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),
                            ]),

                        Section::make('Diskon & Net')
                            ->icon('heroicon-o-percent-badge')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextInput::make('discount_percentage')
                                    ->label('Disc %')
                                    ->numeric()
                                    ->suffix('%')
                                    ->default(0),

                                TextInput::make('net_value')
                                    ->label('Net Value')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),

                                DateTimePicker::make('last_updated_at')
                                    ->label('Last Updated')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(2);
    }
}
