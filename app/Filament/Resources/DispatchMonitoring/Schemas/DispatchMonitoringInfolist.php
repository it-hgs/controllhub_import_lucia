<?php

namespace App\Filament\Resources\DispatchMonitoring\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class DispatchMonitoringInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // =====================================================
                // SECTION: TRIP INFORMATION
                // =====================================================
                Section::make('🚚 Trip Information')
                    ->description('Detail dispatch trip assignment')
                    ->icon('heroicon-o-truck')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('Dpcth_code_h')
                            ->label('Dispatch Code')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->icon('heroicon-o-document-duplicate'),

                        TextEntry::make('Dptch_date')
                            ->label('Date')
                            ->date('d M Y')
                            ->icon('heroicon-o-calendar'),

                        TextEntry::make('rec_areacode')
                            ->label('Area')
                            ->badge()
                            ->color('info'),

                        TextEntry::make('Dpch_status')
                            ->label('Status')
                            ->badge()
                            ->color(fn ($state) => match(strtolower($state ?? '')) {
                                'close' => 'success',
                                'open' => 'warning',
                                'planing' => 'info',
                                default => 'gray',
                            }),

                        TextEntry::make('Dpcth_Drv_code')
                            ->label('Driver')
                            ->icon('heroicon-o-user'),

                        TextEntry::make('Dpcth_Vhcl_code')
                            ->label('Vehicle')
                            ->icon('heroicon-o-truck'),

                        TextEntry::make('Dpch_type')
                            ->label('Business')
                            ->badge()
                            ->color(fn ($state) => $state === 'Heinz' ? 'danger' : 'success'),

                        TextEntry::make('Dpch_value')
                            ->label('Total Value')
                            ->money('IDR'),
                    ]),

                // =====================================================
                // SECTION: DELIVERY SUMMARY
                // =====================================================
                Section::make('📊 Delivery Summary')
                    ->description('Ringkasan hasil pengiriman')
                    ->icon('heroicon-o-chart-bar')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(5)
                    ->schema([
                        TextEntry::make('Dpch_dispach_inv_total')
                            ->label('Total Invoice')
                            ->badge()
                            ->size('lg')
                            ->color('primary'),

                        TextEntry::make('Dpch_dispach_inv_cash')
                            ->label('✅ Delivered')
                            ->badge()
                            ->size('lg')
                            ->color('success'),

                        TextEntry::make('Dpch_dispach_inv_cancel')
                            ->label('❌ Cancel')
                            ->badge()
                            ->size('lg')
                            ->color(fn ($state) => $state > 0 ? 'danger' : 'gray'),

                        TextEntry::make('Dpch_dispach_inv_partial')
                            ->label('🟡 Partial')
                            ->badge()
                            ->size('lg')
                            ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),

                        TextEntry::make('Dpch_dispach_inv_reschedule')
                            ->label('🔄 Reschedule')
                            ->badge()
                            ->size('lg')
                            ->color(fn ($state) => $state > 0 ? 'info' : 'gray'),
                    ]),

                // =====================================================
                // SECTION: INVOICE LIST
                // =====================================================
                Section::make('📄 Invoice List')
                    ->description('Daftar invoice dalam dispatch ini')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('invoices')
                            ->view('filament.resources.dispatch-monitoring.invoice-table')
                            ->state(fn ($record) => $record->Dpcth_code_h),
                    ]),

                // =====================================================
                // SECTION: SERAH TERIMA DRIVER
                // =====================================================
                Section::make('📋 Serah Terima Dispatching')
                    ->description('Status pengiriman per invoice - Driver sudah kembali')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('driver_handover')
                            ->view('filament.resources.dispatch-monitoring.driver-handover-table')
                            ->state(fn ($record) => $record->Dpcth_code_h),
                    ]),

                // =====================================================
                // SECTION: SERAH TERIMA KASIR
                // =====================================================
                Section::make('💰 Serah Terima Kasir')
                    ->description('Status pembayaran - Driver menyerahkan uang/invoice ke kasir')
                    ->icon('heroicon-o-banknotes')
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('kasir_handover')
                            ->view('filament.resources.dispatch-monitoring.kasir-handover-table')
                            ->state(fn ($record) => $record->Dpcth_code_h),
                    ]),

                // =====================================================
                // SECTION: SERAH TERIMA GUDANG
                // =====================================================
                Section::make('📦 Serah Terima Gudang')
                    ->description('Barang yang tidak terkirim dikembalikan ke gudang')
                    ->icon('heroicon-o-building-storefront')
                    ->collapsible()
                    ->collapsed()
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('gudang_handover')
                            ->view('filament.resources.dispatch-monitoring.gudang-handover-table')
                            ->state(fn ($record) => $record->Dpcth_code_h),
                    ]),
            ]);
    }
}
