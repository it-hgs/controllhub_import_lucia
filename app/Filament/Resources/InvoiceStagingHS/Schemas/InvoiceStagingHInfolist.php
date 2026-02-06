<?php

namespace App\Filament\Resources\InvoiceStagingHS\Schemas;

use App\Models\InvoiceStagingH;
use App\Models\InvoiceCompareH;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceStagingHInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('vendor_so_code')
                            ->label('Vendor SO Code'),
                        TextEntry::make('vendor_so_number')
                            ->label('Vendor SO Number')
                            ->placeholder('-'),
                        TextEntry::make('invimp_code')
                            ->label('Import Code')
                            ->placeholder('-'),
                        TextEntry::make('invoice_number')
                            ->label('Invoice Number')
                            ->weight('bold')
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('sales_order_number')
                            ->label('Sales Order Number')
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('retailer_code')
                            ->label('Retailer Code')
                            ->placeholder('-'),
                        TextEntry::make('business_name')
                            ->label('Business Name')
                            ->placeholder('-'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'draft' => 'gray',
                                'ready' => 'warning',
                                'sent' => 'success',
                                'error' => 'danger',
                                default => 'gray',
                            }),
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
                    ]),
                
                Section::make('Dates')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('header_order_date')
                            ->label('Order Date')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('header_request_delivery_date')
                            ->label('Request Delivery')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('invoice_date')
                            ->label('Invoice Date')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('delivered_date')
                            ->label('Delivered Date')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('sent_at')
                            ->label('Sent to RCM')
                            ->dateTime()
                            ->placeholder('Not sent yet'),
                    ]),
                
                Section::make('Financial Details')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('gross_value')
                            ->label('Gross Value')
                            ->money('IDR'),
                        TextEntry::make('discount_value')
                            ->label('Discount')
                            ->money('IDR')
                            ->color('warning'),
                        TextEntry::make('ppn_value')
                            ->label('PPN (Tax)')
                            ->money('IDR'),
                        TextEntry::make('net_value')
                            ->label('Net Value')
                            ->money('IDR')
                            ->weight('bold')
                            ->color('success'),
                        TextEntry::make('line_count')
                            ->label('Total Items')
                            ->numeric()
                            ->suffix(' items'),
                    ]),
                
                Section::make('Comparison Status')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('compare_status')
                            ->label('Compare Status')
                            ->badge()
                            ->getStateUsing(function (InvoiceStagingH $record) {
                                $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                                
                                if (!$compare) {
                                    return 'Not Found';
                                }
                                
                                if (!$compare->is_matched) {
                                    return 'Not Matched';
                                }
                                
                                if ($compare->has_discrepancy) {
                                    return 'Discrepancy';
                                }
                                
                                return 'Matched';
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'Matched' => 'success',
                                'Discrepancy' => 'warning',
                                'Not Matched' => 'info',
                                'Not Found' => 'gray',
                                default => 'gray',
                            })
                            ->icon(fn (string $state): string => match ($state) {
                                'Matched' => 'heroicon-o-check-circle',
                                'Discrepancy' => 'heroicon-o-exclamation-triangle',
                                'Not Matched' => 'heroicon-o-question-mark-circle',
                                'Not Found' => 'heroicon-o-x-circle',
                                default => 'heroicon-o-x-circle',
                            }),
                        
                        TextEntry::make('comparison_details')
                            ->label('Discrepancy Details')
                            ->getStateUsing(function (InvoiceStagingH $record) {
                                $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                                
                                if (!$compare || !$compare->has_discrepancy) {
                                    return '-';
                                }
                                
                                return $compare->discrepancy_notes;
                            })
                            ->columnSpanFull()
                            ->color('warning'),
                    ])
                    ->visible(function (InvoiceStagingH $record) {
                        return InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->exists();
                    }),
                
                Section::make('Additional Information')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('rec_comcode')
                            ->label('Company Code')
                            ->placeholder('-'),
                        TextEntry::make('rec_areacode')
                            ->label('Area Code')
                            ->placeholder('-'),
                        TextEntry::make('site_code')
                            ->label('Site Code')
                            ->placeholder('-'),
                        TextEntry::make('order_type')
                            ->label('Order Type')
                            ->placeholder('-'),
                        TextEntry::make('error_message')
                            ->label('Error Message')
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->color('danger'),
                    ]),
                
                Section::make('Audit Trail')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('created_by')
                            ->label('Created By')
                            ->placeholder('-'),
                        TextEntry::make('updated_by')
                            ->label('Updated By')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Created At')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->label('Updated At')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('deleted_at')
                            ->label('Deleted At')
                            ->dateTime()
                            ->visible(fn (InvoiceStagingH $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
