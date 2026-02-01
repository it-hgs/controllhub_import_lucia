<?php

namespace App\Filament\Resources\SoApprovals\Schemas;

use App\Models\SoApproval;
use App\Models\SoHead;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SoApprovalInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Sales Order Information')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('approval_code')
                                    ->label('Approval Code')
                                    ->weight('bold')
                                    ->copyable(),
                                TextEntry::make('so_code')
                                    ->label('SO Code')
                                    ->copyable(),
                                TextEntry::make('so_date')
                                    ->label('SO Date')
                                    ->date(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('retailer_code')
                                    ->label('Retailer Code'),
                                TextEntry::make('retailer_name')
                                    ->label('Retailer Name'),
                                TextEntry::make('source_system')
                                    ->label('Source'),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('area_code')
                                    ->label('Area'),
                                TextEntry::make('branch_code')
                                    ->label('Branch'),
                                TextEntry::make('so_items_count')
                                    ->label('Item Count'),
                            ]),
                    ]),

                Section::make('Informasi Salesman')
                    ->description('Data salesperson yang menangani SO')
                    ->icon('heroicon-o-user-circle')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('so_code')
                                    ->label('Kode Sales')
                                    ->formatStateUsing(function ($state) {
                                        $soHead = SoHead::where('so_number', $state)->first();
                                        return $soHead?->sr_code ?? '-';
                                    })
                                    ->icon('heroicon-o-identification')
                                    ->weight('bold')
                                    ->copyable(),
                                TextEntry::make('so_code')
                                    ->label('Nama Sales')
                                    ->formatStateUsing(function ($state) {
                                        $soHead = SoHead::where('so_number', $state)->first();
                                        return $soHead?->sr_name ?? '-';
                                    })
                                    ->icon('heroicon-o-user'),
                            ]),
                    ]),

                Section::make('Credit & Value Information')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('credit_limit')
                                    ->label('Credit Limit')
                                    ->money('IDR'),
                                TextEntry::make('current_ar')
                                    ->label('Current AR')
                                    ->money('IDR'),
                                TextEntry::make('available_limit')
                                    ->label('Available Limit')
                                    ->money('IDR'),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('so_value')
                                    ->label('SO Value')
                                    ->money('IDR')
                                    ->weight('bold'),
                                TextEntry::make('over_limit_amount')
                                    ->label('Over Limit Amount')
                                    ->money('IDR')
                                    ->color('danger'),
                                TextEntry::make('over_limit_percent')
                                    ->label('Over Limit %')
                                    ->suffix('%')
                                    ->color(fn ($state) => $state > 50 ? 'danger' : ($state > 25 ? 'warning' : 'success')),
                            ]),
                    ])
                    ->collapsible(),

                // Detail Items Section - Menampilkan produk yang dipesan
                Section::make('Detail Items (Produk yang Dipesan)')
                    ->description('Daftar produk dalam SO')
                    ->icon('heroicon-o-cube')
                    ->schema([
                        TextEntry::make('so_code')
                            ->label('')
                            ->columnSpanFull()
                            ->formatStateUsing(function ($state, $record) {
                                // Coba ambil dari items relasi dulu
                                $items = $record->items;
                                
                                // Jika kosong, ambil dari so_heads
                                if ($items->isEmpty()) {
                                    $soHeads = SoHead::where('so_number', $state)->get();
                                    if ($soHeads->isEmpty()) {
                                        return '<div class="text-gray-500 text-center py-4">Tidak ada detail item</div>';
                                    }
                                    
                                    $rows = '';
                                    $totalValue = 0;
                                    foreach ($soHeads as $idx => $so) {
                                        $qty = $so->order_quantity ?? 0;
                                        $price = $so->order_amt ?? 0;
                                        $totalValue += $price;
                                        
                                        $rows .= sprintf(
                                            '<tr class="border-b border-gray-200 dark:border-gray-700">
                                                <td class="py-2 px-3 text-center">%d</td>
                                                <td class="py-2 px-3 font-mono font-semibold">%s</td>
                                                <td class="py-2 px-3">%s</td>
                                                <td class="py-2 px-3 text-center">%s</td>
                                                <td class="py-2 px-3 text-right font-semibold">Rp %s</td>
                                            </tr>',
                                            $idx + 1,
                                            e($so->principal_stock_keeping_unit ?? '-'),
                                            e($so->description ?? '-'),
                                            number_format($qty),
                                            number_format($price)
                                        );
                                    }
                                    
                                    return sprintf(
                                        '<table class="w-full text-sm">
                                            <thead class="bg-gray-100 dark:bg-gray-800">
                                                <tr>
                                                    <th class="py-2 px-3 text-center w-12">No</th>
                                                    <th class="py-2 px-3 text-left">SKU</th>
                                                    <th class="py-2 px-3 text-left">Nama Produk</th>
                                                    <th class="py-2 px-3 text-center w-20">Qty</th>
                                                    <th class="py-2 px-3 text-right w-32">Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>%s</tbody>
                                            <tfoot class="bg-gray-50 dark:bg-gray-900 font-bold">
                                                <tr>
                                                    <td colspan="4" class="py-2 px-3 text-right">Total Nilai:</td>
                                                    <td class="py-2 px-3 text-right text-primary-600">Rp %s</td>
                                                </tr>
                                            </tfoot>
                                        </table>',
                                        $rows,
                                        number_format($totalValue)
                                    );
                                }
                                
                                // Jika ada items dari relasi
                                $rows = '';
                                $totalValue = 0;
                                foreach ($items as $idx => $item) {
                                    $qty = $item->qty_pcs ?? 0;
                                    $price = $item->line_value ?? 0;
                                    $unitPrice = $item->unit_price ?? 0;
                                    $totalValue += $price;
                                    
                                    $rows .= sprintf(
                                        '<tr class="border-b border-gray-200 dark:border-gray-700">
                                            <td class="py-2 px-3 text-center">%d</td>
                                            <td class="py-2 px-3 font-mono font-semibold">%s</td>
                                            <td class="py-2 px-3">%s</td>
                                            <td class="py-2 px-3 text-center">%s</td>
                                            <td class="py-2 px-3 text-right">Rp %s</td>
                                            <td class="py-2 px-3 text-right font-semibold">Rp %s</td>
                                        </tr>',
                                        $idx + 1,
                                        e($item->sku_code ?? '-'),
                                        e($item->sku_name ?? '-'),
                                        number_format($qty),
                                        number_format($unitPrice),
                                        number_format($price)
                                    );
                                }
                                
                                return sprintf(
                                    '<table class="w-full text-sm">
                                        <thead class="bg-gray-100 dark:bg-gray-800">
                                            <tr>
                                                <th class="py-2 px-3 text-center w-12">No</th>
                                                <th class="py-2 px-3 text-left">SKU</th>
                                                <th class="py-2 px-3 text-left">Nama Produk</th>
                                                <th class="py-2 px-3 text-center w-20">Qty</th>
                                                <th class="py-2 px-3 text-right w-28">Harga</th>
                                                <th class="py-2 px-3 text-right w-32">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>%s</tbody>
                                        <tfoot class="bg-gray-50 dark:bg-gray-900 font-bold">
                                            <tr>
                                                <td colspan="5" class="py-2 px-3 text-right">Total Nilai:</td>
                                                <td class="py-2 px-3 text-right text-primary-600">Rp %s</td>
                                            </tr>
                                        </tfoot>
                                    </table>',
                                    $rows,
                                    number_format($totalValue)
                                );
                            })
                            ->html(),
                    ])
                    ->collapsible(),

                Section::make('Approval Status')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn ($state) => match ($state) {
                                        SoApproval::STATUS_APPROVED => 'success',
                                        SoApproval::STATUS_REJECTED => 'danger',
                                        SoApproval::STATUS_CANCELLED => 'gray',
                                        default => 'warning',
                                    }),
                                IconEntry::make('is_urgent')
                                    ->label('Urgent')
                                    ->boolean()
                                    ->trueIcon('heroicon-o-exclamation-triangle')
                                    ->falseIcon('heroicon-o-minus'),
                                TextEntry::make('requested_at')
                                    ->label('Requested At')
                                    ->dateTime('d M Y H:i'),
                            ]),

                        // Single Approval Info
                        Fieldset::make('Approval Info')
                            ->schema([
                                TextEntry::make('finalApprover.name')
                                    ->label('Approved By')
                                    ->placeholder('-'),
                                TextEntry::make('final_approved_at')
                                    ->label('Approved At')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),
                                TextEntry::make('level1_note')
                                    ->label('Notes')
                                    ->placeholder('-'),
                            ])
                            ->columns(3)
                            ->visible(fn ($record) => $record->status === SoApproval::STATUS_APPROVED),

                        // Rejection Info
                        Fieldset::make('Rejection Info')
                            ->schema([
                                TextEntry::make('level1Approver.name')
                                    ->label('Rejected By')
                                    ->placeholder('-'),
                                TextEntry::make('level1_approved_at')
                                    ->label('Rejected At')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),
                                TextEntry::make('rejection_reason')
                                    ->label('Alasan Penolakan')
                                    ->color('danger'),
                            ])
                            ->columns(3)
                            ->visible(fn ($record) => $record->status === SoApproval::STATUS_REJECTED),
                    ])
                    ->collapsible(),

                Section::make('Notes')
                    ->schema([
                        TextEntry::make('request_note')
                            ->label('Request Notes')
                            ->markdown()
                            ->placeholder('-'),
                    ])
                    ->collapsible()
                    ->collapsed(),

                // =====================================================
                // SECTION: APPROVAL HISTORY TIMELINE
                // =====================================================
                Section::make('📜 Riwayat Approval')
                    ->description('Timeline aktivitas approval')
                    ->icon('heroicon-o-clock')
                    ->collapsible()
                    ->schema([
                        TextEntry::make('id')
                            ->label('')
                            ->columnSpanFull()
                            ->formatStateUsing(function ($state, $record) {
                                $histories = $record->histories()->with('actionByUser')->get();
                                
                                if ($histories->isEmpty()) {
                                    return '<div class="text-gray-500 text-center py-4">Belum ada riwayat aktivitas</div>';
                                }
                                
                                $timeline = '<div class="space-y-4">';
                                
                                foreach ($histories as $history) {
                                    $iconColor = match ($history->action_type) {
                                        'APPROVED' => 'text-green-500',
                                        'REJECTED', 'CANCELLED' => 'text-red-500',
                                        'SUBMITTED', 'RESUBMITTED' => 'text-blue-500',
                                        'SYNCED' => 'text-cyan-500',
                                        default => 'text-gray-500',
                                    };
                                    
                                    $bgColor = match ($history->action_type) {
                                        'APPROVED' => 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800',
                                        'REJECTED', 'CANCELLED' => 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800',
                                        'SUBMITTED', 'RESUBMITTED' => 'bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800',
                                        'SYNCED' => 'bg-cyan-50 dark:bg-cyan-900/20 border-cyan-200 dark:border-cyan-800',
                                        default => 'bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700',
                                    };
                                    
                                    $actionLabel = $history->getActionLabel();
                                    $actionBy = $history->action_by_name ?? $history->actionByUser?->name ?? 'System';
                                    $actionRole = $history->action_by_role ? " ({$history->action_by_role})" : '';
                                    $actionTime = $history->created_at?->format('d M Y H:i:s') ?? '-';
                                    $note = $history->note ? '<div class="text-gray-600 dark:text-gray-400 text-sm mt-1">' . e($history->note) . '</div>' : '';
                                    $statusBadge = $history->to_status 
                                        ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 ml-2">' . $history->to_status . '</span>' 
                                        : '';
                                    
                                    $timeline .= "
                                        <div class=\"flex gap-3\">
                                            <div class=\"flex-shrink-0 w-10 h-10 rounded-full {$bgColor} flex items-center justify-center border\">
                                                <span class=\"{$iconColor} text-lg\">●</span>
                                            </div>
                                            <div class=\"flex-grow border {$bgColor} rounded-lg p-3\">
                                                <div class=\"flex items-center justify-between\">
                                                    <div class=\"font-semibold text-gray-900 dark:text-gray-100\">
                                                        {$actionLabel}{$statusBadge}
                                                    </div>
                                                    <div class=\"text-xs text-gray-500 dark:text-gray-400\">{$actionTime}</div>
                                                </div>
                                                <div class=\"text-sm text-gray-600 dark:text-gray-300\">
                                                    oleh <span class=\"font-medium\">{$actionBy}</span>{$actionRole}
                                                </div>
                                                {$note}
                                            </div>
                                        </div>
                                    ";
                                }
                                
                                $timeline .= '</div>';
                                return $timeline;
                            })
                            ->html(),
                    ]),
            ]);
    }
}
