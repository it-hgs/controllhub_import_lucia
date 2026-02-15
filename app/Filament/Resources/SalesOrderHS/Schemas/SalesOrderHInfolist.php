<?php

namespace App\Filament\Resources\SalesOrderHS\Schemas;

use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Infolists\Components\ViewEntry;
use Filament\Support\Enums\FontWeight;

class SalesOrderHInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // =====================================================
                // SECTION: INFORMASI SO
                // =====================================================
                Section::make('📋 Informasi Sales Order')
                    ->description('Detail informasi SO dari Vendor CSV')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('sales_order_number')
                            ->label('Nomor SO')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->icon('heroicon-o-document-duplicate'),
                        
                        TextEntry::make('order_date')
                            ->label('Tanggal SO')
                            ->date('d/m/Y')
                            ->icon('heroicon-o-calendar'),
                        
                        TextEntry::make('vendor_status')
                            ->label('Status Vendor')
                            ->badge()
                            ->color(fn(string $state): string => match ($state) {
                                'Credit checked' => 'success',
                                'Draft' => 'warning',
                                'Cancelled' => 'danger',
                                default => 'gray',
                            }),
                        
                        TextEntry::make('invoice_status')
                            ->label('Status Invoice')
                            ->badge()
                            ->color(fn(?string $state): string => match ($state) {
                                'PENDING' => 'warning',
                                'GENERATED' => 'success',
                                'FAILED' => 'danger',
                                default => 'gray',
                            }),
                        
                        TextEntry::make('approval_status')
                            ->label('Status Approval')
                            ->badge()
                            ->color(fn(?string $state): string => match ($state) {
                                'PENDING' => 'warning',
                                'APPROVED' => 'success',
                                'REJECTED' => 'danger',
                                default => 'gray',
                            }),
                        
                        TextEntry::make('sync_status')
                            ->label('Status Sync')
                            ->badge()
                            ->color(fn(?string $state): string => match ($state) {
                                'PENDING' => 'gray',
                                'SYNCED' => 'success',
                                'FAILED' => 'danger',
                                default => 'gray',
                            }),
                        
                        TextEntry::make('site_code')
                            ->label('Site Code')
                            ->badge()
                            ->color('info')
                            ->icon('heroicon-o-building-office-2'),
                        
                        TextEntry::make('type')
                            ->label('Type')
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),
                        
                        TextEntry::make('upload_batch')
                            ->label('Batch Import')
                            ->placeholder('-')
                            ->columnSpan(1),
                        
                        TextEntry::make('import_filename')
                            ->label('File Import')
                            ->placeholder('Manual Entry')
                            ->icon('heroicon-o-document-arrow-up')
                            ->badge()
                            ->color('info')
                            ->copyable()
                            ->columnSpan(2),
                    ]),

                // =====================================================
                // SECTION: DAFTAR ITEM SO
                // =====================================================
                Section::make('📦 Daftar Item SO')
                    ->description(fn($record) => 'Detail items dalam SO: ' . $record->sales_order_number . ' (' . $record->details->count() . ' items)')
                    ->icon('heroicon-o-shopping-cart')
                    ->collapsible()
                    ->collapsed(false)
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('vendor_so_items')
                            ->label('')
                            ->view('filament.resources.sales-order-h-s.components.vendor-so-items-list')
                            ->columnSpanFull(),
                    ]),

                // =====================================================
                // SECTION: INFORMASI TOKO & VALIDASI
                // =====================================================
                Section::make('🏪 Informasi Toko & Validasi')
                    ->description('Data retailer dan hasil validasi')
                    ->icon('heroicon-o-building-storefront')
                    ->collapsible()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('retailer_code')
                            ->label('Kode Retailer')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->icon('heroicon-o-identification'),
                        
                        TextEntry::make('billing_retailer_code')
                            ->label('Billing Retailer')
                            ->copyable()
                            ->placeholder('-')
                            ->columnSpan(1),
                        
                        TextEntry::make('sales_representative_code')
                            ->label('Kode Sales')
                            ->copyable()
                            ->placeholder('-')
                            ->icon('heroicon-o-user'),
                        
                        IconEntry::make('is_retailer_valid')
                            ->label('Retailer Valid')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('danger'),
                        
                        IconEntry::make('is_duplicate')
                            ->label('SO Duplikat')
                            ->boolean()
                            ->trueIcon('heroicon-o-exclamation-circle')
                            ->falseIcon('heroicon-o-check-circle')
                            ->trueColor('warning')
                            ->falseColor('success')
                            ->getStateUsing(fn($record) => $record->is_duplicate ? true : false),
                        
                        IconEntry::make('is_terms_valid')
                            ->label('Terms Valid')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-exclamation-circle')
                            ->trueColor('success')
                            ->falseColor('warning'),
                        
                        IconEntry::make('is_sku_valid')
                            ->label('SKU Valid')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('danger'),
                        
                        IconEntry::make('is_stock_valid')
                            ->label('Stock Valid')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('danger')
                            ->placeholder('-'),
                        
                        TextEntry::make('validated_at')
                            ->label('Validasi Terakhir')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-')
                            ->icon('heroicon-o-clock'),
                    ]),

                // =====================================================
                // SECTION: PAYMENT & TERMS
                // =====================================================
                Section::make('💰 Informasi Payment')
                    ->description('Detail pembayaran dan terms')
                    ->icon('heroicon-o-banknotes')
                    ->collapsible()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('terms')
                            ->label('Terms')
                            ->badge()
                            ->color(fn ($state) => $state == 0 ? 'success' : 'info')
                            ->suffix(' hari')
                            ->icon('heroicon-o-calendar-days'),
                        
                        TextEntry::make('payment_type')
                            ->label('Tipe Pembayaran')
                            ->badge()
                            ->state(fn ($record) => $record->terms == 0 ? 'CASH' : 'CREDIT')
                            ->color(fn ($record) => $record->terms == 0 ? 'success' : 'info')
                            ->icon(fn ($record) => $record->terms == 0 ? 'heroicon-o-banknotes' : 'heroicon-o-credit-card'),
                        
                        TextEntry::make('invoice_discount')
                            ->label('Diskon Invoice')
                            ->money('IDR')
                            ->placeholder('Rp 0'),
                        
                        TextEntry::make('line_count')
                            ->label('Jumlah Lines')
                            ->numeric()
                            ->badge()
                            ->color('info')
                            ->icon('heroicon-o-list-bullet'),
                        
                        TextEntry::make('net_value')
                            ->label('Total Net Value')
                            ->money('IDR')
                            ->weight(FontWeight::Bold)
                            ->color('success')
                            ->icon('heroicon-o-currency-dollar'),
                        
                        TextEntry::make('remarks')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpan(1),
                    ]),

                // =====================================================
                // SECTION: INVOICE TRACKING
                // =====================================================
                Section::make('📄 Tracking Invoice & Approval')
                    ->description('Status generate invoice dan approval')
                    ->icon('heroicon-o-document-check')
                    ->collapsible()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('invoice_number')
                            ->label('Nomor Invoice')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->icon('heroicon-o-document-text')
                            ->placeholder('Belum di-generate'),
                        
                        TextEntry::make('invoice_date')
                            ->label('Tanggal Invoice')
                            ->date('d/m/Y')
                            ->icon('heroicon-o-calendar')
                            ->placeholder('-'),
                        
                        TextEntry::make('invoice_generated_at')
                            ->label('Waktu Generate')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-')
                            ->icon('heroicon-o-clock'),
                        
                        TextEntry::make('approved_by')
                            ->label('Approved By')
                            ->getStateUsing(function ($record) {
                                if (!$record->approved_by) return '-';
                                $user = \App\Models\User::find($record->approved_by);
                                return $user ? $user->name : "User #{$record->approved_by}";
                            })
                            ->icon('heroicon-o-user-circle')
                            ->placeholder('-'),
                        
                        TextEntry::make('approved_at')
                            ->label('Waktu Approve')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-')
                            ->icon('heroicon-o-check-badge'),
                        
                        TextEntry::make('synced_at')
                            ->label('Waktu Sync')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-')
                            ->icon('heroicon-o-arrow-path'),
                    ]),

                // =====================================================
                // SECTION: METADATA & TIMESTAMPS
                // =====================================================
                Section::make('🕐 Metadata & Timestamps')
                    ->description('Informasi upload dan tracking')
                    ->icon('heroicon-o-clock')
                    ->collapsible()
                    ->collapsed(true)
                    ->columns(3)
                    ->schema([
                        TextEntry::make('company_code')
                            ->label('Company Code')
                            ->badge()
                            ->placeholder('-'),
                        
                        TextEntry::make('customer_purchase_order_number')
                            ->label('Customer PO Number')
                            ->placeholder('-')
                            ->columnSpan(1),
                        
                        TextEntry::make('auxiliary_number')
                            ->label('Auxiliary Number')
                            ->placeholder('-'),
                        
                        TextEntry::make('van_eod_number')
                            ->label('Van EOD Number')
                            ->placeholder('-'),
                        
                        TextEntry::make('cashbill_number')
                            ->label('Cashbill Number')
                            ->placeholder('-'),
                        
                        TextEntry::make('vendor_last_updated_at')
                            ->label('Vendor Last Update')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-'),
                        
                        TextEntry::make('uploaded_at')
                            ->label('Waktu Upload')
                            ->dateTime('d/m/Y H:i')
                            ->icon('heroicon-o-arrow-up-tray'),
                        
                        TextEntry::make('created_at')
                            ->label('Created At')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-'),
                        
                        TextEntry::make('updated_at')
                            ->label('Updated At')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('-'),
                        
                        TextEntry::make('sync_error')
                            ->label('Sync Error')
                            ->placeholder('Tidak ada error')
                            ->columnSpan(3)
                            ->color('danger'),
                    ]),

                // =====================================================
                // SECTION: HISTORY PEMESANAN TOKO
                // =====================================================
                Section::make('📜 History Pemesanan Toko')
                    ->description('Riwayat SO dari retailer yang sama')
                    ->icon('heroicon-o-clock')
                    ->collapsible()
                    ->collapsed(false)
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('history_pemesanan')
                            ->view('filament.resources.sales-order-h-s.components.retailer-order-history')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
