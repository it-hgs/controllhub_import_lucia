<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Schemas;

use App\Models\SalesInvoiceHead;
use Filament\Schemas\Schema;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Group;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class SalesInvoiceHeadForm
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
                                TextInput::make('invoice_number')
                                    ->label('Invoice Number')
                                    ->maxLength(100)
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->readOnly()
                                    ->helperText('Otomatis digenerate')
                                    ->default(function () {
                                        $last = SalesInvoiceHead::query()
                                            ->orderByDesc('id')
                                            ->value('invoice_number');

                                        if (! $last) {
                                            return 'IN/CRC/20/000001';
                                        }

                                        $parts = explode('/', $last);
                                        $lastNumberPart = array_pop($parts);
                                        $nextNumber = (int) $lastNumberPart + 1;
                                        $prefix = implode('/', $parts);
                                        $length = strlen($lastNumberPart);
                                        $nextNumberPadded = str_pad((string) $nextNumber, $length, '0', STR_PAD_LEFT);

                                        return $prefix . '/' . $nextNumberPadded;
                                    }),

                                TextInput::make('site_code')
                                    ->label('Site Code')
                                    ->maxLength(50)
                                    ->required()
                                    ->placeholder('Contoh: TGU01'),

                                TextInput::make('sales_order_number')
                                    ->label('Sales Order No')
                                    ->maxLength(100)
                                    ->placeholder('Nomor SO'),
                                
                                TextInput::make('customer_purchase_order_number')
                                    ->label('Customer PO No')
                                    ->maxLength(100)
                                    ->placeholder('Nomor PO Customer'),
                            ]),

                        Section::make('Detail Toko & Sales')
                            ->icon('heroicon-o-building-storefront')
                            ->collapsible()
                            ->columns(2)
                            ->schema([
                                TextInput::make('retailer_code')
                                    ->label('Kode Toko')
                                    ->maxLength(100),

                                TextInput::make('retailer_name')
                                    ->label('Nama Toko')
                                    ->maxLength(255),

                                TextInput::make('sales_representative_code')
                                    ->label('Kode Sales')
                                    ->maxLength(100),
                                
                                TextInput::make('terms')
                                    ->label('Terms')
                                    ->maxLength(100),

                                Textarea::make('remarks')
                                    ->label('Catatan (Remarks)')
                                    ->helperText('0 = Cash, 1-12 = Credit/Debit/Lain-lain')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Group::make()
                    ->schema([
                        Section::make('Tanggal Penting')
                            ->icon('heroicon-o-calendar')
                            ->collapsible()
                            ->schema([
                                DatePicker::make('invoice_date')
                                    ->label('Tanggal Invoice')
                                    ->required()
                                    ->native(false),

                                DatePicker::make('sales_order_date')
                                    ->label('Tanggal SO')
                                    ->native(false),

                                DatePicker::make('delivered_date')
                                    ->label('Tanggal Kirim')
                                    ->native(false),

                                DatePicker::make('proof_of_delivery_date')
                                    ->label('Tanggal POD')
                                    ->native(false),
                            ]),

                        Section::make('Keuangan')
                            ->icon('heroicon-o-currency-dollar')
                            ->collapsible()
                            ->schema([
                                TextInput::make('invoice_discount')
                                    ->label('Diskon Invoice')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),

                                TextInput::make('invoice_discrepancy')
                                    ->label('Selisih (Discrepancy)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),

                                TextInput::make('promotional_discount')
                                    ->label('Diskon Promo')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0),

                                TextInput::make('net_value')
                                    ->label('Total Net')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0)
                                    ->readOnly(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),

                Section::make('Detail Item Barang')
                    ->icon('heroicon-o-shopping-cart')
                    ->description('Daftar barang yang termasuk dalam invoice ini.')
                    ->collapsible()
                    ->schema([
                        Repeater::make('details')
                            ->hiddenLabel()
                            ->relationship('details')
                            ->schema([
                                Group::make()
                                    ->columns(6)
                                    ->schema([
                                        TextInput::make('line_number')
                                            ->label('Line')
                                            ->numeric()
                                            ->default(1)
                                            ->required()
                                            ->columnSpan(1),

                                        TextInput::make('distributor_stock_keeping_unit')
                                            ->label('SKU')
                                            ->required()
                                            ->columnSpan(2),

                                        TextInput::make('unit')
                                            ->label('Satuan')
                                            ->columnSpan(1),
                                        
                                        TextInput::make('unit_price')
                                            ->label('Harga')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->columnSpan(2),
                                    ]),
                                
                                Group::make()
                                    ->columns(6)
                                    ->schema([
                                        TextInput::make('unit_quantity')
                                            ->label('Qty Unit')
                                            ->numeric()
                                            ->default(0)
                                            ->columnSpan(1),

                                        TextInput::make('eaches_quantity')
                                            ->label('Qty Pcs')
                                            ->numeric()
                                            ->default(0)
                                            ->columnSpan(1),

                                        TextInput::make('gross_value')
                                            ->label('Gross')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->columnSpan(2),

                                        TextInput::make('discount_percentage')
                                            ->label('Disc %')
                                            ->numeric()
                                            ->suffix('%')
                                            ->columnSpan(1),

                                        TextInput::make('net_value')
                                            ->label('Net')
                                            ->numeric()
                                            ->prefix('Rp')
                                            ->columnSpan(1),
                                    ]),
                            ])
                            ->defaultItems(0)
                            ->createItemButtonLabel('Tambah Barang')
                            ->columnSpanFull()
                            ->grid(1)
                            ->itemLabel(fn (array $state): ?string => $state['distributor_stock_keeping_unit'] ?? null),
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(3);
    }
}
