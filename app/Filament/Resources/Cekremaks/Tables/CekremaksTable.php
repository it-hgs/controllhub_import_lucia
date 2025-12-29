<?php

namespace App\Filament\Resources\Cekremaks\Tables;

use App\Models\SalesInvoiceHead;
use App\Models\SqlServer\SqlServerSalesInvoiceHead;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CekremaksTable
{
    // Cache untuk data SQL Server net_value
    private static ?array $sqlServerNetValueCache = null;

    public static function configure(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultPaginationPageOption(50)
            ->modifyQueryUsing(fn ($query) => $query
                ->where('user_id', Auth::id())
                ->orderBy('site_code', 'asc')
                ->orderBy('invoice_date', 'desc'))
            ->columns([
                TextColumn::make('site_code')
                    ->searchable()
                    ->sortable()
                    ->label('Site Code'),

                TextColumn::make('invoice_number')
                    ->searchable()
                    ->sortable()
                    ->label('Invoice No')
                    ->copyable(),

                TextColumn::make('invoice_date')
                    ->date()
                    ->sortable()
                    ->label('Tanggal'),

                TextColumn::make('retailer_code')
                    ->searchable()
                    ->label('Kode Toko'),

                TextColumn::make('retailer_name')
                    ->limit(20)
                    ->label('Nama Toko')
                    ->toggleable(),

                // Nilai dari CSV yang diimport (nilai BENAR/referensi)
                TextColumn::make('net_value')
                    ->numeric(2)
                    ->sortable()
                    ->label('Net Value (CSV)')
                    ->description('Nilai dari file CSV')
                    ->weight('bold'),

                // Nilai dari SQL Server (nilai yang sudah terupload, mungkin salah)
                TextColumn::make('sql_net_value')
                    ->label('Net Value (SQL Server)')
                    ->description('Nilai di database')
                    ->numeric(2)
                    ->getStateUsing(fn ($record) => self::getSqlServerNetValue($record->invoice_number))
                    ->color(fn ($record) => match (self::getMatchStatus($record)) {
                        true => 'success',  // Match = hijau
                        false => 'danger',  // Tidak match = merah
                        default => 'gray',  // Belum ada di SQL Server
                    }),

                // Selisih = CSV - SQL Server
                TextColumn::make('difference')
                    ->label('Selisih')
                    ->getStateUsing(function ($record) {
                        $sqlValue = self::getSqlServerNetValue($record->invoice_number);
                        if ($sqlValue === null) return 'N/A';
                        $diff = (float)$record->net_value - (float)$sqlValue;
                        return $diff;
                    })
                    ->numeric(2)
                    ->color(fn ($state) => $state != 0 && $state !== 'N/A' ? 'danger' : 'success')
                    ->description('CSV - SQL Server'),

                // Status Match
                IconColumn::make('is_match')
                    ->label('Status')
                    ->getStateUsing(fn ($record) => self::getMatchStatus($record))
                    ->icon(fn ($state) => match ($state) {
                        true => 'heroicon-o-check-circle',
                        false => 'heroicon-o-x-circle',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->color(fn ($state) => match ($state) {
                        true => 'success',
                        false => 'danger',
                        default => 'warning',
                    })
                    ->tooltip(fn ($state) => match ($state) {
                        true => 'SQL Server sudah sesuai dengan CSV',
                        false => 'SQL Server TIDAK sesuai dengan CSV (perlu update)',
                        default => 'Invoice belum ada di SQL Server',
                    }),

                TextColumn::make('status_text')
                    ->label('Keterangan')
                    ->getStateUsing(fn ($record) => match (self::getMatchStatus($record)) {
                        true => '✅ Sesuai',
                        false => '❌ Tidak Sesuai',
                        default => '⚠️ Belum di SQL',
                    })
                    ->color(fn ($record) => match (self::getMatchStatus($record)) {
                        true => 'success',
                        false => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('match_status')
                    ->label('Status Kesesuaian')
                    ->options([
                        'match' => '✅ Sesuai',
                        'mismatch' => '❌ Tidak Sesuai',
                        'not_in_sql' => '⚠️ Belum di SQL Server',
                    ])
                    ->query(function ($query, array $data) {
                        // Filter akan dilakukan setelah data dimuat
                        return $query;
                    }),

                TernaryFilter::make('sql_net_value_zero')
                    ->label('Net Value SQL = 0?')
                    ->placeholder('Semua')
                    ->trueLabel('SQL Server = 0')
                    ->falseLabel('SQL Server > 0'),

                SelectFilter::make('upload_status')
                    ->options([
                        'pending' => 'Pending',
                        'sent'    => 'Sent',
                        'failed'  => 'Failed',
                    ]),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    /**
     * Get match status
     * @return bool|null null = not in SQL Server, true = match, false = mismatch
     */
    private static function getMatchStatus($record): ?bool
    {
        $sqlValue = self::getSqlServerNetValue($record->invoice_number);
        if ($sqlValue === null) {
            return null; // Belum ada di SQL Server
        }
        // Compare with tolerance for floating point
        // CSV value vs SQL Server value
        return abs((float)$record->net_value - (float)$sqlValue) < 0.01;
    }

    /**
     * Get net_value from SQL Server with caching
     */
    private static function getSqlServerNetValue(?string $invoiceNumber): ?float
    {
        if (empty($invoiceNumber)) {
            return null;
        }

        // Load cache jika belum ada
        if (self::$sqlServerNetValueCache === null) {
            self::loadSqlServerNetValueCache();
        }

        return self::$sqlServerNetValueCache[$invoiceNumber] ?? null;
    }

    /**
     * Load all SQL Server net_value into cache
     * Note: Tidak filter by user_id untuk testing lintas user
     */
    private static function loadSqlServerNetValueCache(): void
    {
        try {
            // Cache selama 30 detik untuk performa
            // Key cache global (tidak per user) untuk testing
            self::$sqlServerNetValueCache = Cache::remember('sql_server_net_value_global', 30, function () {
                // Ambil SEMUA invoice numbers (tidak filter user)
                $invoiceNumbers = SalesInvoiceHead::pluck('invoice_number')
                    ->unique()
                    ->toArray();

                if (empty($invoiceNumbers)) {
                    return [];
                }

                // Ambil net_value dari SQL Server
                return SqlServerSalesInvoiceHead::whereIn('invoice_number', $invoiceNumbers)
                    ->pluck('net_value', 'invoice_number')
                    ->map(fn ($v) => (float) $v)
                    ->toArray();
            });
        } catch (\Throwable $e) {
            self::$sqlServerNetValueCache = [];
        }
    }
}
