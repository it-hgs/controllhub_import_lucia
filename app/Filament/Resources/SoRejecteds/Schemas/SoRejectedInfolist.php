<?php

namespace App\Filament\Resources\SoRejecteds\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Split;
use Filament\Schemas\Schema;

class SoRejectedInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Rejection')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('rejected_at')
                                    ->label('Rejected At')
                                    ->dateTime('d F Y H:i:s')
                                    ->icon('heroicon-o-clock')
                                    ->badge()
                                    ->color('danger'),

                                TextEntry::make('rejectedBy.name')
                                    ->label('Rejected By')
                                    ->placeholder('SYSTEM')
                                    ->icon('heroicon-o-user')
                                    ->badge(),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextEntry::make('rejection_type')
                                    ->label('Jenis Rejection')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'sku_invalid' => 'danger',
                                        'sku_deprecated' => 'warning',
                                        'sku_duplicate' => 'warning',
                                        'stock_insufficient' => 'info',
                                        'manual_reject' => 'gray',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'sku_invalid' => 'SKU Tidak Valid',
                                        'sku_deprecated' => 'SKU Deprecated',
                                        'sku_duplicate' => 'SKU Duplicate',
                                        'stock_insufficient' => 'Stock Kurang',
                                        'manual_reject' => 'Manual Reject',
                                        default => $state,
                                    }),

                                TextEntry::make('rejection_reason')
                                    ->label('Alasan Rejection')
                                    ->placeholder('Tidak ada alasan'),
                            ]),
                    ])
                    ->columns(1),

                Section::make('Data Sales Order')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('sales_order_number')
                                    ->label('SO Number')
                                    ->copyable()
                                    ->icon('heroicon-o-document-text')
                                    ->weight('bold'),

                                TextEntry::make('site_code')
                                    ->label('Site Code')
                                    ->placeholder('-'),

                                TextEntry::make('line_number')
                                    ->label('Line Number')
                                    ->numeric(),

                                TextEntry::make('type')
                                    ->label('Type')
                                    ->badge(),
                            ]),
                    ])
                    ->columns(1),

                Section::make('Semua SKU Rejected dari SO ini')
                    ->description(function ($record) {
                        $total = \App\Models\VendorSalesOrderDRejected::where('sales_order_number', $record->sales_order_number)->count();
                        return "Total {$total} SKU yang di-reject dari SO: {$record->sales_order_number}";
                    })
                    ->icon('heroicon-o-list-bullet')
                    ->collapsible()
                    ->collapsed(false)
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('rejected_items_list')
                            ->label('')
                            ->view('filament.resources.so-rejecteds.components.rejected-items-list')
                            ->columnSpanFull(),
                    ]),

                Section::make('Informasi SKU & Produk')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('stock_keeping_unit')
                                    ->label('SKU')
                                    ->copyable()
                                    ->icon('heroicon-o-cube')
                                    ->weight('bold')
                                    ->color('danger'),

                                TextEntry::make('product_name_from_master')
                                    ->label('Nama Produk dari Master')
                                    ->placeholder('Tidak ditemukan di master')
                                    ->columnSpan(2),
                            ]),

                        Grid::make(3)
                            ->schema([
                                TextEntry::make('is_sku_valid')
                                    ->label('Status Validasi SKU')
                                    ->badge()
                                    ->formatStateUsing(fn ($state) => $state ? 'Valid' : 'Tidak Valid')
                                    ->color(fn ($state) => $state ? 'success' : 'danger'),

                                TextEntry::make('is_duplicate_sku_by_name')
                                    ->label('Duplicate SKU')
                                    ->badge()
                                    ->formatStateUsing(fn ($state) => $state ? 'Ya' : 'Tidak')
                                    ->color(fn ($state) => $state ? 'warning' : 'success'),

                                TextEntry::make('suggested_correct_sku')
                                    ->label('Saran SKU yang Benar')
                                    ->placeholder('Tidak ada saran')
                                    ->copyable()
                                    ->icon('heroicon-o-arrow-path')
                                    ->color('success')
                                    ->weight('bold'),
                            ]),

                        TextEntry::make('validation_message')
                            ->label('Pesan Validasi')
                            ->placeholder('Tidak ada pesan'),
                    ])
                    ->columns(1),

                Section::make('Detail Toko')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('retailer_code')
                                    ->label('Kode Toko')
                                    ->copyable()
                                    ->icon('heroicon-o-building-storefront'),

                                TextEntry::make('retailer_name')
                                    ->label('Nama Toko')
                                    ->placeholder('-'),

                                TextEntry::make('area_code')
                                    ->label('Area')
                                    ->badge()
                                    ->placeholder('-'),

                                TextEntry::make('unit_bisnis')
                                    ->label('Unit Bisnis')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'Heinz' => 'danger',
                                        'Kraft' => 'warning',
                                        'ABC' => 'info',
                                        default => 'gray',
                                    }),
                            ]),
                    ])
                    ->columns(1),

                Section::make('Detail Quantity & Harga')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('unit_quantity')
                                    ->label('Quantity')
                                    ->numeric(2)
                                    ->icon('heroicon-o-calculator'),

                                TextEntry::make('unit')
                                    ->label('Unit')
                                    ->badge(),

                                TextEntry::make('eaches_quantity')
                                    ->label('Eaches')
                                    ->numeric(2)
                                    ->placeholder('-'),

                                TextEntry::make('unit_price')
                                    ->label('Harga Satuan')
                                    ->money('IDR'),
                            ]),

                        Grid::make(4)
                            ->schema([
                                TextEntry::make('gross_value')
                                    ->label('Gross Value')
                                    ->money('IDR'),

                                TextEntry::make('discount_percentage')
                                    ->label('Diskon')
                                    ->suffix('%')
                                    ->badge()
                                    ->color('warning'),

                                TextEntry::make('line_net_value')
                                    ->label('Net Value')
                                    ->money('IDR')
                                    ->weight('bold')
                                    ->color('success'),

                                TextEntry::make('available_stock')
                                    ->label('Stock Tersedia')
                                    ->numeric(2)
                                    ->placeholder('Tidak diketahui')
                                    ->icon('heroicon-o-archive-box'),
                            ]),
                    ])
                    ->columns(1),

                Section::make('Metadata')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('vendor_last_updated_at')
                                    ->label('Last Updated Vendor')
                                    ->dateTime('d F Y H:i:s')
                                    ->placeholder('-'),

                                TextEntry::make('created_at')
                                    ->label('Created At')
                                    ->dateTime('d F Y H:i:s'),

                                TextEntry::make('updated_at')
                                    ->label('Updated At')
                                    ->dateTime('d F Y H:i:s'),
                            ]),
                    ])
                    ->columns(1)
                    ->collapsible(),
            ]);
    }
}
