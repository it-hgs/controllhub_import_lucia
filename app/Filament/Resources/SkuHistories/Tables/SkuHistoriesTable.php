<?php

namespace App\Filament\Resources\SkuHistories\Tables;

use App\Filament\Exports\SkuHistoryExporter;
use App\Mail\SkuHistoryReport;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SkuHistoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->leftJoin('tgu_pickinglist_rack_h as pl', 'TGU_tr_inv_out_h.BKB_code', '=', 'pl.pl_rack_code')
                      ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                      ->select(
                          'TGU_tr_inv_out_h.inv_out_code',
                          'TGU_tr_inv_out_h.BKB_code',
                          'TGU_tr_inv_out_h.rec_dateupdate',
                          'TGU_tr_inv_out_h.inv_out_date',
                          DB::raw('MAX(dsp.Dpcth_code_h) as Dpcth_code_h'),
                          DB::raw('MAX(dsp.Dpcth_SO) as Dpcth_SO')
                      )
                      ->where('TGU_tr_inv_out_h.inv_out_date', '>=', '2025-01-01')
                      ->groupBy(
                          'TGU_tr_inv_out_h.inv_out_code',
                          'TGU_tr_inv_out_h.BKB_code',
                          'TGU_tr_inv_out_h.rec_dateupdate',
                          'TGU_tr_inv_out_h.inv_out_date'
                      );
            })
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([10, 25, 50,100, 250, 500, 1000])
            ->extremePaginationLinks()
            ->deferLoading()
            ->columns([
                TextColumn::make('rec_dateupdate')
                    ->label('Inv Out Date')
                    ->date('d-m-Y')
                    ->searchable(),
                TextColumn::make('inv_out_code')
                    ->label('Inv Out Code')
                    ->searchable(),
                TextColumn::make('BKB_code')
                    ->label('BKB Code')
                    ->searchable(),
                TextColumn::make('Dpcth_code_h')
                    ->label('Dispatch Code')
                    ->searchable(),
                TextColumn::make('Dpcth_SO')
                    ->label('SO Number')
                    ->searchable(),
            ])
            ->headerActions([
                Action::make('emailReport')
                    ->label('Email Report')
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->form([
                        TextInput::make('recipient_email')
                            ->label('Email Penerima')
                            ->email()
                            ->required()
                            ->placeholder('example@company.com')
                            ->helperText('Masukkan alamat email untuk menerima report CSV'),
                        DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->required()
                            ->default(now()->startOfMonth())
                            ->maxDate(now())
                            ->placeholder('Pilih tanggal awal'),
                        DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->required()
                            ->default(now())
                            ->maxDate(now())
                            ->placeholder('Pilih tanggal akhir'),
                    ])
                    ->action(function (array $data) {
                        try {
                            $dateFrom = $data['date_from'];
                            $dateUntil = $data['date_until'];
                            $email = $data['recipient_email'];
                            
                            // Query data sama seperti bulk export
                            $records = DB::connection('sqlsrv_tgu')
                                ->table('TGU_tr_inv_out_h as bkb')
                                ->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
                                ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                                ->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
                                ->leftJoin('tgu_tr_invoice_d_import as invd', function($join) {
                                    $join->on('inv.invoice_number', '=', 'invd.invoice_number')
                                         ->whereNotNull('invd.distributor_stock_keeping_unit');
                                })
                                ->leftJoin('tgu_ms_product_Business as prod', function($join) {
                                    $join->on('invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
                                         ->on('inv.client', '=', 'prod.Business');
                                })
                                ->select([
                                    'bkb.inv_out_code',
                                    'bkb.BKB_code',
                                    'bkb.rec_dateupdate',
                                    'bkb.inv_out_date',
                                    'dsp.Dpcth_code_h',
                                    'inv.sales_order_number',
                                    'inv.invoice_number',
                                    DB::raw('invd.distributor_stock_keeping_unit as distributor_stock_keeping_unit'),
                                    DB::raw('prod.SKU_description as SKU_description'),
                                    DB::raw('CAST(invd.unit_quantity as decimal(18,2)) as unit_quantity'),
                                    'invd.unit',
                                    DB::raw('CAST(invd.unit_price as decimal(18,2)) as unit_price_invoice'),
                                    DB::raw('CAST(invd.net_value as decimal(18,2)) as net_value'),
                                    DB::raw('CAST(prod.SKU_Hargabeli_pcs as decimal(18,2)) as harga_beli_pcs'),
                                    DB::raw('CAST(prod.SKU_Hargabeli_pcs * invd.unit_quantity as decimal(18,2)) as total_harga_beli'),
                                    DB::raw('CASE 
                                        WHEN invd.net_value > 0 AND (prod.SKU_Hargabeli_pcs * invd.unit_quantity) > 0 
                                        THEN CAST(100 - ((prod.SKU_Hargabeli_pcs * invd.unit_quantity) / invd.net_value * 100) as decimal(18,2))
                                        ELSE NULL 
                                    END as margin')
                                ])
                                ->where('bkb.inv_out_date', '>=', $dateFrom)
                                ->where('bkb.inv_out_date', '<=', $dateUntil)
                                ->orderBy('bkb.inv_out_date', 'desc')
                                ->orderBy('bkb.inv_out_code', 'asc')
                                ->orderBy('dsp.Dpcth_code_h', 'asc')
                                ->orderBy('inv.invoice_number', 'asc')
                                ->get();
                            
                            if ($records->isEmpty()) {
                                Notification::make()
                                    ->title('Tidak ada data')
                                    ->body('Tidak ada data untuk periode yang dipilih.')
                                    ->warning()
                                    ->send();
                                return;
                            }
                            
                            // Generate CSV content
                            $csvContent = self::generateCsvContent($records);
                            
                            // Generate filename
                            $filename = 'cogs_history_' 
                                . \Carbon\Carbon::parse($dateFrom)->format('Ymd') 
                                . '_to_' 
                                . \Carbon\Carbon::parse($dateUntil)->format('Ymd') 
                                . '.csv';
                            
                            // Send email
                            Mail::to($email)->send(new SkuHistoryReport(
                                $dateFrom,
                                $dateUntil,
                                $csvContent,
                                $filename
                            ));
                            
                            Notification::make()
                                ->title('Email berhasil dikirim!')
                                ->body("Report telah dikirim ke {$email}. Total {$records->count()} baris data.")
                                ->success()
                                ->send();
                                
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal mengirim email')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->modalWidth('md')
                    ->modalHeading('Email Daily Report')
                    ->modalDescription('Masukkan email dan periode untuk menerima report COGS Check History dalam format CSV.')
                    ->requiresConfirmation(false),
            ])
            ->filters([
                Filter::make('inv_out_date')
                    ->form([
                        DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->placeholder('Pilih tanggal awal'),
                        DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->placeholder('Pilih tanggal akhir'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->where('TGU_tr_inv_out_h.inv_out_date', '>=', $date),
                            )
                            ->when(
                                $data['date_until'],
                                fn (Builder $query, $date): Builder => $query->where('TGU_tr_inv_out_h.inv_out_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['date_from'] ?? null) {
                            $indicators[] = 'Dari: ' . \Carbon\Carbon::parse($data['date_from'])->format('d M Y');
                        }
                        if ($data['date_until'] ?? null) {
                            $indicators[] = 'Sampai: ' . \Carbon\Carbon::parse($data['date_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->bulkActions([
                BulkAction::make('email_selected')
                    ->label('Email Selected')
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->form([
                        TextInput::make('recipient_email')
                            ->label('Email Penerima')
                            ->email()
                            ->required()
                            ->placeholder('example@company.com')
                            ->helperText('Masukkan alamat email untuk menerima report CSV yang dipilih'),
                    ])
                    ->action(function (Collection $records, array $data) {
                        try {
                            $email = $data['recipient_email'];
                            
                            // Get primary keys dari selected records
                            $primaryKeyValues = $records->pluck('inv_out_code')->toArray();
                            
                            if (empty($primaryKeyValues)) {
                                Notification::make()
                                    ->title('Tidak ada data dipilih')
                                    ->warning()
                                    ->send();
                                return;
                            }
                            
                            // Create fresh query untuk export (sama seperti bulk export)
                            $data = DB::connection('sqlsrv_tgu')
                                ->table('TGU_tr_inv_out_h as bkb')
                                ->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
                                ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                                ->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
                                ->leftJoin('tgu_tr_invoice_d_import as invd', function($join) {
                                    $join->on('inv.invoice_number', '=', 'invd.invoice_number')
                                         ->whereNotNull('invd.distributor_stock_keeping_unit');
                                })
                                ->leftJoin('tgu_ms_product_Business as prod', function($join) {
                                    $join->on('invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
                                         ->on('inv.client', '=', 'prod.Business');
                                })
                                ->select([
                                    'bkb.inv_out_code',
                                    'bkb.BKB_code',
                                    'bkb.rec_dateupdate',
                                    'bkb.inv_out_date',
                                    'dsp.Dpcth_code_h',
                                    'inv.sales_order_number',
                                    'inv.invoice_number',
                                    DB::raw('invd.distributor_stock_keeping_unit as distributor_stock_keeping_unit'),
                                    DB::raw('prod.SKU_description as SKU_description'),
                                    DB::raw('CAST(invd.unit_quantity as decimal(18,2)) as unit_quantity'),
                                    'invd.unit',
                                    DB::raw('CAST(invd.unit_price as decimal(18,2)) as unit_price_invoice'),
                                    DB::raw('CAST(invd.net_value as decimal(18,2)) as net_value'),
                                    DB::raw('CAST(prod.SKU_Hargabeli_pcs as decimal(18,2)) as harga_beli_pcs'),
                                    DB::raw('CAST(prod.SKU_Hargabeli_pcs * invd.unit_quantity as decimal(18,2)) as total_harga_beli'),
                                    DB::raw('CASE 
                                        WHEN invd.net_value > 0 AND (prod.SKU_Hargabeli_pcs * invd.unit_quantity) > 0 
                                        THEN CAST(100 - ((prod.SKU_Hargabeli_pcs * invd.unit_quantity) / invd.net_value * 100) as decimal(18,2))
                                        ELSE NULL 
                                    END as margin')
                                ])
                                ->where('bkb.inv_out_date', '>=', '2025-01-01')
                                ->whereIn('bkb.inv_out_code', $primaryKeyValues)
                                ->orderBy('bkb.inv_out_date', 'desc')
                                ->orderBy('bkb.inv_out_code', 'asc')
                                ->orderBy('dsp.Dpcth_code_h', 'asc')
                                ->orderBy('inv.invoice_number', 'asc')
                                ->get();
                            
                            if ($data->isEmpty()) {
                                Notification::make()
                                    ->title('Tidak ada detail data')
                                    ->body('Data yang dipilih tidak memiliki detail invoice.')
                                    ->warning()
                                    ->send();
                                return;
                            }
                            
                            // Generate CSV content
                            $csvContent = self::generateCsvContent($data);
                            
                            // Get date range dari selected records
                            $minDate = $records->min('inv_out_date');
                            $maxDate = $records->max('inv_out_date');
                            
                            // Generate filename
                            $filename = 'cogs_history_selected_' . now()->format('YmdHis') . '.csv';
                            
                            // Send email
                            Mail::to($email)->send(new SkuHistoryReport(
                                $minDate,
                                $maxDate,
                                $csvContent,
                                $filename
                            ));
                            
                            Notification::make()
                                ->title('Email berhasil dikirim!')
                                ->body("Report {$records->count()} records terpilih telah dikirim ke {$email}")
                                ->success()
                                ->send();
                                
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal mengirim email')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->deselectRecordsAfterCompletion(),
                
                BulkAction::make('export_selected')
                    ->label('Download Selected Detail')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function (Collection $records): StreamedResponse {
                        // Get primary keys dari selected records
                        $primaryKeyValues = $records->pluck('inv_out_code')->toArray();
                        
                        // Create fresh query untuk export
                        $data = DB::connection('sqlsrv_tgu')
                            ->table('TGU_tr_inv_out_h as bkb')
                            ->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
                            ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                            ->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
                            ->leftJoin('tgu_tr_invoice_d_import as invd', function($join) {
                                $join->on('inv.invoice_number', '=', 'invd.invoice_number')
                                     ->whereNotNull('invd.distributor_stock_keeping_unit');
                            })
                            ->leftJoin('tgu_ms_product_Business as prod', function($join) {
                                $join->on('invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
                                     ->on('inv.client', '=', 'prod.Business'); // Filter by Business Unit
                            })
                            ->select([
                                'bkb.inv_out_code',
                                'bkb.BKB_code',
                                'bkb.rec_dateupdate',
                                'bkb.inv_out_date',
                                'dsp.Dpcth_code_h',
                                'inv.sales_order_number',
                                'inv.invoice_number',
                                DB::raw('invd.distributor_stock_keeping_unit as distributor_stock_keeping_unit'),
                                DB::raw('prod.SKU_description as SKU_description'),
                                DB::raw('CAST(invd.unit_quantity as decimal(18,2)) as unit_quantity'),
                                'invd.unit',
                                DB::raw('CAST(invd.unit_price as decimal(18,2)) as unit_price_invoice'),
                                DB::raw('CAST(invd.net_value as decimal(18,2)) as net_value'),
                                DB::raw('CAST(prod.SKU_Hargabeli_pcs as decimal(18,2)) as harga_beli_pcs'),
                                DB::raw('CAST(prod.SKU_Hargabeli_pcs * invd.unit_quantity as decimal(18,2)) as total_harga_beli'),
                                DB::raw('CASE 
                                    WHEN invd.net_value > 0 AND (prod.SKU_Hargabeli_pcs * invd.unit_quantity) > 0 
                                    THEN CAST(100 - ((prod.SKU_Hargabeli_pcs * invd.unit_quantity) / invd.net_value * 100) as decimal(18,2))
                                    ELSE NULL 
                                END as margin')
                            ])
                            ->where('bkb.inv_out_date', '>=', '2025-01-01')
                            ->whereIn('bkb.inv_out_code', $primaryKeyValues)
                            ->orderBy('bkb.inv_out_date', 'desc')
                            ->orderBy('bkb.inv_out_code', 'asc')
                            ->orderBy('dsp.Dpcth_code_h', 'asc')
                            ->orderBy('inv.invoice_number', 'asc')
                            ->get();
                        
                        // Generate CSV langsung
                        $filename = 'sku_history_selected_' . now()->format('YmdHis') . '.csv';
                        
                        $headers = [
                            'Date',
                            'Inv Out Code',
                            'BKB Code',
                            'Dispatch Code',
                            'SO Number',
                            'Invoice Number',
                            'SKU',
                            'Description',
                            'Qty',
                            'Unit',
                            'Harga Jual/Unit (Invoice)',
                            'Harga Beli/Unit (Master)',
                            'Total Jual (Invoice)',
                            'Total Beli (Master)',
                            'Margin %',
                        ];
                        
                        // Group data by invoice for subtotals
                        $groupedByInvoice = [];
                        foreach ($data as $row) {
                            $invoiceKey = ($row->invoice_number ?? 'NO_INVOICE');
                            if (!isset($groupedByInvoice[$invoiceKey])) {
                                $groupedByInvoice[$invoiceKey] = [
                                    'rows' => [],
                                    'total_net_value' => 0,
                                    'total_harga_beli' => 0,
                                    'sku_count' => 0,
                                ];
                            }
                            $groupedByInvoice[$invoiceKey]['rows'][] = $row;
                            $groupedByInvoice[$invoiceKey]['total_net_value'] += (float) ($row->net_value ?? 0);
                            $groupedByInvoice[$invoiceKey]['total_harga_beli'] += (float) ($row->total_harga_beli ?? 0);
                            $groupedByInvoice[$invoiceKey]['sku_count']++;
                        }
                        
                        // Calculate invoice margins
                        foreach ($groupedByInvoice as &$invoiceGroup) {
                            $invoiceGroup['margin'] = null;
                            if ($invoiceGroup['total_net_value'] > 0 && $invoiceGroup['total_harga_beli'] > 0) {
                                $invoiceGroup['margin'] = 100 - (($invoiceGroup['total_harga_beli'] / $invoiceGroup['total_net_value']) * 100);
                            }
                        }
                        unset($invoiceGroup);
                        
                        return response()->streamDownload(function () use ($data, $headers, $groupedByInvoice) {
                            $handle = fopen('php://output', 'w');
                            
                            // Write BOM for Excel UTF-8 compatibility
                            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
                            
                            // Write headers
                            fputcsv($handle, $headers);
                            
                            // Write data rows grouped by invoice with subtotals
                            $lastInvoice = null;
                            foreach ($data as $row) {
                                $currentInvoice = $row->invoice_number ?? 'NO_INVOICE';
                                
                                // If invoice changed, write subtotal for previous invoice
                                if ($lastInvoice !== null && $lastInvoice !== $currentInvoice && isset($groupedByInvoice[$lastInvoice])) {
                                    $invGroup = $groupedByInvoice[$lastInvoice];
                                    if ($invGroup['sku_count'] > 0) {
                                        fputcsv($handle, [
                                            '', // Date
                                            '', // Inv Out Code
                                            '', // BKB Code
                                            '', // Dispatch Code
                                            '', // SO Number
                                            'SUBTOTAL: ' . $lastInvoice, // Invoice Number
                                            $invGroup['sku_count'] . ' SKU', // SKU
                                            '', // Description
                                            '', // Qty
                                            '', // Unit
                                            '', // Harga Jual/Unit
                                            '', // Harga Beli/Unit
                                            number_format($invGroup['total_net_value'], 2, '.', ''), // Total Jual
                                            number_format($invGroup['total_harga_beli'], 2, '.', ''), // Total Beli
                                            $invGroup['margin'] !== null ? number_format($invGroup['margin'], 2) : '-', // Margin
                                        ]);
                                    }
                                }
                                $lastInvoice = $currentInvoice;
                                
                                fputcsv($handle, [
                                    $row->rec_dateupdate ? \Carbon\Carbon::parse($row->rec_dateupdate)->format('d/m/Y') : '-',
                                    $row->inv_out_code ?? '-',
                                    $row->BKB_code ?? '-',
                                    $row->Dpcth_code_h ?? '-',
                                    $row->sales_order_number ?? '-',
                                    $row->invoice_number ?? '-',
                                    $row->distributor_stock_keeping_unit ?? '-',
                                    $row->SKU_description ?? '-',
                                    $row->unit_quantity ? number_format($row->unit_quantity, 2) : '0',
                                    $row->unit ?? '-',
                                    $row->unit_price_invoice ? number_format($row->unit_price_invoice, 2, '.', '') : '0',
                                    $row->harga_beli_pcs ? number_format($row->harga_beli_pcs, 2, '.', '') : '0',
                                    $row->net_value ? number_format($row->net_value, 2, '.', '') : '0',
                                    $row->total_harga_beli ? number_format($row->total_harga_beli, 2, '.', '') : '0',
                                    $row->margin !== null ? number_format($row->margin, 2) : '-',
                                ]);
                            }
                            
                            // Write subtotal for the last invoice
                            if ($lastInvoice !== null && isset($groupedByInvoice[$lastInvoice])) {
                                $invGroup = $groupedByInvoice[$lastInvoice];
                                if ($invGroup['sku_count'] > 0) {
                                    fputcsv($handle, [
                                        '', '', '', '', '',
                                        'SUBTOTAL: ' . $lastInvoice,
                                        $invGroup['sku_count'] . ' SKU',
                                        '', '', '', '', '',
                                        number_format($invGroup['total_net_value'], 2, '.', ''),
                                        number_format($invGroup['total_harga_beli'], 2, '.', ''),
                                        $invGroup['margin'] !== null ? number_format($invGroup['margin'], 2) : '-',
                                    ]);
                                }
                            }
                            
                            fclose($handle);
                        }, $filename, [
                            'Content-Type' => 'text/csv; charset=UTF-8',
                        ]);
                    }),
            ]);
    }
    
    /**
     * Generate CSV content from data
     * 
     * @param \Illuminate\Support\Collection $data
     * @return string
     */
    protected static function generateCsvContent($data): string
    {
        $headers = [
            'Date',
            'Inv Out Code',
            'BKB Code',
            'Dispatch Code',
            'SO Number',
            'Invoice Number',
            'SKU',
            'Description',
            'Qty',
            'Unit',
            'Harga Jual/Unit (Invoice)',
            'Harga Beli/Unit (Master)',
            'Total Jual (Invoice)',
            'Total Beli (Master)',
            'Margin %',
        ];
        
        // Group data by invoice for subtotals
        $groupedByInvoice = [];
        foreach ($data as $row) {
            $invoiceKey = ($row->invoice_number ?? 'NO_INVOICE');
            if (!isset($groupedByInvoice[$invoiceKey])) {
                $groupedByInvoice[$invoiceKey] = [
                    'rows' => [],
                    'total_net_value' => 0,
                    'total_harga_beli' => 0,
                    'sku_count' => 0,
                ];
            }
            $groupedByInvoice[$invoiceKey]['rows'][] = $row;
            $groupedByInvoice[$invoiceKey]['total_net_value'] += (float) ($row->net_value ?? 0);
            $groupedByInvoice[$invoiceKey]['total_harga_beli'] += (float) ($row->total_harga_beli ?? 0);
            $groupedByInvoice[$invoiceKey]['sku_count']++;
        }
        
        // Calculate invoice margins
        foreach ($groupedByInvoice as &$invoiceGroup) {
            $invoiceGroup['margin'] = null;
            if ($invoiceGroup['total_net_value'] > 0 && $invoiceGroup['total_harga_beli'] > 0) {
                $invoiceGroup['margin'] = 100 - (($invoiceGroup['total_harga_beli'] / $invoiceGroup['total_net_value']) * 100);
            }
        }
        unset($invoiceGroup);
        
        // Generate CSV content in memory
        $output = fopen('php://temp', 'r+');
        
        // Write BOM for Excel UTF-8 compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Write headers
        fputcsv($output, $headers);
        
        // Write data rows grouped by invoice with subtotals
        $lastInvoice = null;
        foreach ($data as $row) {
            $currentInvoice = $row->invoice_number ?? 'NO_INVOICE';
            
            // If invoice changed, write subtotal for previous invoice
            if ($lastInvoice !== null && $lastInvoice !== $currentInvoice && isset($groupedByInvoice[$lastInvoice])) {
                $invGroup = $groupedByInvoice[$lastInvoice];
                if ($invGroup['sku_count'] > 0) {
                    fputcsv($output, [
                        '', '', '', '', '',
                        'SUBTOTAL: ' . $lastInvoice,
                        $invGroup['sku_count'] . ' SKU',
                        '', '', '', '', '',
                        number_format($invGroup['total_net_value'], 2, '.', ''),
                        number_format($invGroup['total_harga_beli'], 2, '.', ''),
                        $invGroup['margin'] !== null ? number_format($invGroup['margin'], 2) : '-',
                    ]);
                }
            }
            $lastInvoice = $currentInvoice;
            
            fputcsv($output, [
                $row->rec_dateupdate ? \Carbon\Carbon::parse($row->rec_dateupdate)->format('d/m/Y') : '-',
                $row->inv_out_code ?? '-',
                $row->BKB_code ?? '-',
                $row->Dpcth_code_h ?? '-',
                $row->sales_order_number ?? '-',
                $row->invoice_number ?? '-',
                $row->distributor_stock_keeping_unit ?? '-',
                $row->SKU_description ?? '-',
                $row->unit_quantity ? number_format($row->unit_quantity, 2) : '0',
                $row->unit ?? '-',
                $row->unit_price_invoice ? number_format($row->unit_price_invoice, 2, '.', '') : '0',
                $row->harga_beli_pcs ? number_format($row->harga_beli_pcs, 2, '.', '') : '0',
                $row->net_value ? number_format($row->net_value, 2, '.', '') : '0',
                $row->total_harga_beli ? number_format($row->total_harga_beli, 2, '.', '') : '0',
                $row->margin !== null ? number_format($row->margin, 2) : '-',
            ]);
        }
        
        // Write subtotal for the last invoice
        if ($lastInvoice !== null && isset($groupedByInvoice[$lastInvoice])) {
            $invGroup = $groupedByInvoice[$lastInvoice];
            if ($invGroup['sku_count'] > 0) {
                fputcsv($output, [
                    '', '', '', '', '',
                    'SUBTOTAL: ' . $lastInvoice,
                    $invGroup['sku_count'] . ' SKU',
                    '', '', '', '', '',
                    number_format($invGroup['total_net_value'], 2, '.', ''),
                    number_format($invGroup['total_harga_beli'], 2, '.', ''),
                    $invGroup['margin'] !== null ? number_format($invGroup['margin'], 2) : '-',
                ]);
            }
        }
        
        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);
        
        return $csvContent;
    }
}
