<?php

namespace App\Filament\Resources\StockSummaries\Pages;

use App\Filament\Resources\StockSummaries\StockSummaryResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

class ViewStockSummary extends ViewRecord
{
    protected static string $resource = StockSummaryResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Row 1: Informasi Stock (Full Width)
                Section::make('Informasi Stock')
                    ->icon('heroicon-o-cube')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('product_code')
                            ->label('SKU Code')
                            ->weight('bold')
                            ->copyable(),

                        TextEntry::make('product.sku_description')
                            ->label('Nama Produk')
                            ->weight('bold')
                            ->columnSpan(2),

                        TextEntry::make('area_name')
                            ->label('Area')
                            ->badge()
                            ->color('info'),

                        TextEntry::make('area_code')
                            ->label('Area Code')
                            ->badge()
                            ->color('gray'),

                        TextEntry::make('warehouse.name')
                            ->label('Warehouse')
                            ->badge()
                            ->color('primary'),

                        TextEntry::make('current_stock')
                            ->label('Current Stock')
                            ->numeric()
                            ->weight('bold'),

                        TextEntry::make('reserved_stock')
                            ->label('Reserved')
                            ->numeric()
                            ->color(fn ($state) => $state > 0 ? 'warning' : 'gray'),

                        TextEntry::make('available_stock')
                            ->label('Available')
                            ->numeric()
                            ->weight('bold')
                            ->color(fn ($state) => $state <= 0 ? 'danger' : 'success'),

                        TextEntry::make('status')
                            ->badge()
                            ->color(fn ($record) => $record->status_color),

                        TextEntry::make('last_sync_at')
                            ->label('Last Sync')
                            ->since(),
                    ]),

                // Row 2: Riwayat Mutasi Stock (Full Width)
                Section::make('Riwayat Mutasi Stock')
                    ->icon('heroicon-o-arrow-path')
                    ->description('50 transaksi terakhir')
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('stock_movements')
                            ->view('filament.infolists.components.stock-movements')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
