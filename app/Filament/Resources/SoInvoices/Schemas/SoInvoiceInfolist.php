<?php

namespace App\Filament\Resources\SoInvoices\Schemas;

use Filament\Infolists\Components\Group;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class SoInvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Header Section
                Section::make('📄 Invoice Information')
                    ->description('Invoice details and status')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('invoice_number')
                            ->label('Invoice Number')
                            ->copyable()
                            ->weight(FontWeight::Bold)
                            ->icon('heroicon-o-document-text')
                            ->color('primary'),
                            
                        TextEntry::make('order_code_h')
                            ->label('Order Code')
                            ->copyable()
                            ->badge()
                            ->color('gray'),
                            
                        TextEntry::make('so_number')
                            ->label('SO Number')
                            ->copyable()
                            ->badge(),
                            
                        TextEntry::make('invoice_date')
                            ->label('Invoice Date')
                            ->date('d F Y')
                            ->icon('heroicon-o-calendar'),
                            
                        TextEntry::make('invoice_status')
                            ->label('Invoice Status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'NOT_GENERATED' => 'gray',
                                'GENERATED' => 'success',
                                'SENT' => 'info',
                                'FAILED' => 'danger',
                                default => 'gray',
                            }),
                            
                        TextEntry::make('approval_status')
                            ->label('Approval')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'PENDING' => 'warning',
                                'APPROVED' => 'success',
                                'REJECTED' => 'danger',
                                default => 'gray',
                            }),
                            
                        TextEntry::make('sync_status')
                            ->label('Sync Status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'NOT_SYNCED' => 'gray',
                                'SYNCED' => 'success',
                                'FAILED' => 'danger',
                                default => 'gray',
                            }),
                    ]),
                    
                // Customer Section
                Section::make('👤 Customer Information')
                    ->description('Customer and location details')
                    ->icon('heroicon-o-user-circle')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('retailer_code')
                            ->label('Retailer Code')
                            ->copyable()
                            ->icon('heroicon-o-user-circle'),
                            
                        TextEntry::make('business_name')
                            ->label('Business Name')
                            ->weight(FontWeight::Bold)
                            ->columnSpan(2),
                            
                        TextEntry::make('rec_areacode')
                            ->label('Area Code')
                            ->badge()
                            ->color('info'),
                            
                        TextEntry::make('branch')
                            ->label('Branch')
                            ->placeholder('N/A'),
                            
                        TextEntry::make('payment_method')
                            ->label('Payment Method')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                '0' => 'Cash',
                                '1' => 'Credit',
                                default => $state,
                            })
                            ->color(fn (string $state): string => $state === '0' ? 'success' : 'warning'),
                    ]),
                    
                // Sales Info
                Section::make('📊 Sales Information')
                    ->description('Sales representative and order details')
                    ->icon('heroicon-o-user')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('sr_code')
                            ->label('SR Code')
                            ->icon('heroicon-o-user'),
                            
                        TextEntry::make('sr_name')
                            ->label('Sales Rep')
                            ->columnSpan(2),
                            
                        TextEntry::make('so_date')
                            ->label('SO Date')
                            ->date('d F Y'),
                            
                        TextEntry::make('cat1')
                            ->label('Category 1')
                            ->badge(),
                            
                        TextEntry::make('cat2')
                            ->label('Category 2')
                            ->badge(),
                            
                        TextEntry::make('preferred_unit_bisnis')
                            ->label('Unit Bisnis')
                            ->badge()
                            ->color('primary'),
                    ]),
                    
                // Financial Summary
                Section::make('💰 Financial Summary')
                    ->description('Order totals and calculations')
                    ->icon('heroicon-o-currency-dollar')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('total_items')
                            ->label('Total Items')
                            ->numeric()
                            ->icon('heroicon-o-cube')
                            ->color('info'),
                            
                        TextEntry::make('total_quantity')
                            ->label('Total Quantity')
                            ->numeric()
                            ->icon('heroicon-o-squares-plus')
                            ->color('info'),
                            
                        TextEntry::make('total_amount')
                            ->label('Subtotal')
                            ->money('IDR')
                            ->color('success'),
                            
                        TextEntry::make('tax_amount')
                            ->label('Tax (11%)')
                            ->money('IDR')
                            ->color('warning'),
                            
                        TextEntry::make('grand_total')
                            ->label('Grand Total')
                            ->money('IDR')
                            ->weight(FontWeight::Bold)
                            ->color('primary')
                            ->columnSpan(4),
                    ]),
                    
                // Invoice Details
                Section::make('📦 Invoice Line Items')
                    ->description('Product details for this invoice')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('details')
                            ->label('')
                            ->schema([
                                Grid::make(8)
                                    ->schema([
                                        TextEntry::make('line_number')
                                            ->label('#')
                                            ->badge()
                                            ->columnSpan(1),
                                            
                                        TextEntry::make('sku')
                                            ->label('SKU')
                                            ->copyable()
                                            ->columnSpan(1),
                                            
                                        TextEntry::make('description')
                                            ->label('Product')
                                            ->columnSpan(2),
                                            
                                        TextEntry::make('quantity')
                                            ->label('Qty')
                                            ->numeric(decimalPlaces: 0)
                                            ->columnSpan(1),
                                            
                                        TextEntry::make('unit_price')
                                            ->label('Unit Price')
                                            ->money('IDR')
                                            ->columnSpan(1),
                                            
                                        TextEntry::make('discount')
                                            ->label('Discount')
                                            ->money('IDR')
                                            ->color('danger')
                                            ->columnSpan(1),
                                            
                                        TextEntry::make('line_total')
                                            ->label('Total')
                                            ->money('IDR')
                                            ->weight(FontWeight::Bold)
                                            ->color('success')
                                            ->columnSpan(1),
                                    ]),
                            ])
                            ->contained(false)
                            ->columnSpanFull(),
                    ]),
                    
                // Approval Info
                Section::make('✅ Approval Information')
                    ->description('Approval history and notes')
                    ->icon('heroicon-o-check-circle')
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('approver.name')
                            ->label('Approved By')
                            ->icon('heroicon-o-user')
                            ->placeholder('Not approved yet'),
                            
                        TextEntry::make('approved_at')
                            ->label('Approved At')
                            ->dateTime('d F Y H:i')
                            ->icon('heroicon-o-clock')
                            ->placeholder('N/A'),
                            
                        TextEntry::make('approval_notes')
                            ->label('Notes')
                            ->placeholder('No notes')
                            ->columnSpanFull(),
                    ]),
                    
                // Sync Info
                Section::make('🔄 Synchronization Details')
                    ->description('External system sync status')
                    ->icon('heroicon-o-arrow-path')
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('synced_at')
                            ->label('Synced At')
                            ->dateTime('d F Y H:i')
                            ->placeholder('Not synced'),
                            
                        TextEntry::make('sync_attempts')
                            ->label('Sync Attempts')
                            ->numeric()
                            ->badge()
                            ->color(fn (int $state): string => $state > 3 ? 'danger' : 'gray'),
                            
                        TextEntry::make('external_reference')
                            ->label('External Reference')
                            ->copyable()
                            ->placeholder('N/A')
                            ->columnSpan(2),
                            
                        TextEntry::make('sync_message')
                            ->label('Sync Message')
                            ->placeholder('No message')
                            ->columnSpanFull()
                            ->color(fn ($record) => $record?->sync_status === 'FAILED' ? 'danger' : 'gray'),
                    ]),
                    
                // Timestamps
                Section::make('🕐 System Information')
                    ->description('Record timestamps')
                    ->icon('heroicon-o-clock')
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('invoice_generated_at')
                            ->label('Invoice Generated')
                            ->dateTime('d F Y H:i')
                            ->icon('heroicon-o-document-check')
                            ->placeholder('Not generated'),
                            
                        TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime('d F Y H:i')
                            ->icon('heroicon-o-clock'),
                            
                        TextEntry::make('updated_at')
                            ->label('Last Updated')
                            ->dateTime('d F Y H:i')
                            ->icon('heroicon-o-arrow-path'),
                    ]),
            ]);
    }
}

