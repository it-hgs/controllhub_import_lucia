<?php

namespace App\Filament\Resources\InvoiceReadyHS\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceReadyHInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Invoice')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('invoice_number')
                                    ->label('Invoice Number')
                                    ->weight('bold')
                                    ->copyable()
                                    ->color('primary'),
                                
                                TextEntry::make('vendor_so_code')
                                    ->label('Vendor SO Code')
                                    ->copyable(),
                                
                                TextEntry::make('status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'draft' => 'gray',
                                        'ready' => 'warning',
                                        'sent' => 'success',
                                        'error' => 'danger',
                                    }),
                            ]),
                        
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('invoice_date')
                                    ->label('Invoice Date')
                                    ->date('d M Y'),
                                
                                TextEntry::make('delivered_date')
                                    ->label('Delivery Date')
                                    ->date('d M Y'),
                                
                                TextEntry::make('header_order_date')
                                    ->label('Order Date')
                                    ->date('d M Y'),
                            ]),
                    ])
                    ->columns(1),
                
                Section::make('Informasi Toko & Pengiriman')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('retailer_code')
                                    ->label('Kode Toko')
                                    ->copyable(),
                                
                                TextEntry::make('business_name')
                                    ->label('Nama Toko')
                                    ->weight('bold'),
                            ]),
                        
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('rec_areacode')
                                    ->label('Area Code')
                                    ->badge()
                                    ->color('info'),
                                
                                TextEntry::make('rec_comcode')
                                    ->label('Area Name'),
                                
                                TextEntry::make('site_code')
                                    ->label('Site Code'),
                            ]),
                        
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('payment_method')
                                    ->label('Payment Method')
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        '0' => 'CASH',
                                        '1' => 'CREDIT',
                                        default => $state,
                                    })
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        '0' => 'success',
                                        '1' => 'info',
                                        default => 'gray',
                                    }),
                                
                                TextEntry::make('terms')
                                    ->label('Terms')
                                    ->suffix(' hari')
                                    ->default('0'),
                                
                                TextEntry::make('order_type')
                                    ->badge(),
                            ]),
                    ])
                    ->columns(1),
                
                Section::make('Ringkasan Finansial')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('gross_value')
                                    ->label('Gross Value')
                                    ->money('IDR')
                                    ->weight('bold'),
                                
                                TextEntry::make('discount_value')
                                    ->label('Discount')
                                    ->money('IDR')
                                    ->color('warning'),
                                
                                TextEntry::make('ppn_value')
                                    ->label('PPN (11%)')
                                    ->money('IDR')
                                    ->color('info'),
                                
                                TextEntry::make('net_value')
                                    ->label('Net Value (Total)')
                                    ->money('IDR')
                                    ->weight('bold')
                                    ->color('success')
                                    ->size('lg'),
                            ]),
                        
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('line_count')
                                    ->label('Total Items')
                                    ->badge()
                                    ->suffix(' SKU'),
                                
                                TextEntry::make('invoice_discount')
                                    ->label('Invoice Discount')
                                    ->money('IDR')
                                    ->default(0),
                            ]),
                    ])
                    ->columns(1),
                
                Section::make('📦 Detail Items')
                    ->description(fn($record) => 'Detail items dalam invoice: ' . $record->invoice_number . ' (' . $record->details->count() . ' items)')
                    ->icon('heroicon-o-shopping-cart')
                    ->collapsible()
                    ->collapsed(false)
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('invoice_ready_items')
                            ->label('')
                            ->view('filament.resources.invoice-ready-h-s.components.invoice-ready-items-list')
                            ->columnSpanFull(),
                    ]),
                
                Section::make('Informasi Approval & Pengiriman')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('approved_for_sending')
                                    ->label('Approval Status')
                                    ->formatStateUsing(fn ($state) => $state ? 'Approved & Locked' : 'Pending Approval')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'success' : 'warning')
                                    ->icon(fn ($state) => $state ? 'heroicon-o-lock-closed' : 'heroicon-o-clock'),
                                
                                TextEntry::make('approved_by')
                                    ->label('Approved By')
                                    ->placeholder('Not yet approved')
                                    ->visible(fn ($record) => $record->approved_for_sending),
                                
                                TextEntry::make('approved_at')
                                    ->label('Approved At')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-')
                                    ->visible(fn ($record) => $record->approved_for_sending),
                            ]),
                        
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('sent_at')
                                    ->label('Sent to RCM')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('Not sent yet')
                                    ->badge()
                                    ->color('success')
                                    ->icon('heroicon-o-paper-airplane')
                                    ->visible(fn ($record) => $record->status === 'sent'),
                                
                                TextEntry::make('error_message')
                                    ->label('Error Message')
                                    ->color('danger')
                                    ->visible(fn ($record) => $record->status === 'error'),
                            ]),
                    ])
                    ->columns(1)
                    ->collapsible(),
                
                Section::make('Metadata')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('created_by')
                                    ->label('Created By'),
                                
                                TextEntry::make('created_at')
                                    ->label('Created At')
                                    ->dateTime('d M Y H:i'),
                                
                                TextEntry::make('updated_by')
                                    ->label('Updated By'),
                                
                                TextEntry::make('updated_at')
                                    ->label('Updated At')
                                    ->dateTime('d M Y H:i'),
                            ]),
                    ])
                    ->collapsed()
                    ->columns(1),
            ]);
    }
}
