<?php

namespace App\Filament\Resources\PjpAssignments\Tables;

use App\Filament\Imports\PjpAssignmentImporter;
use App\Models\PjpAssignment;
use App\Models\PjpCode;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class PjpAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('retailer_code')
                    ->label('Kode Toko')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),
                    
                TextColumn::make('retailer_name')
                    ->label('Nama Toko')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->limit(30),
                    
                TextColumn::make('sr_code')
                    ->label('Kode Sales')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),
                    
                TextColumn::make('pjp_code')
                    ->label('Kode PJP')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color(fn (PjpAssignment $record): string => 
                        $record->pjpCodeModel?->isActiveForDate(now()) ? 'success' : 'gray'
                    )
                    ->tooltip(fn (PjpAssignment $record): ?string => 
                        $record->pjpCodeModel?->description
                    ),
                    
                TextColumn::make('original_alternate_route')
                    ->label('PJP Asli')
                    ->searchable()
                    ->toggleable()
                    ->color('gray'),
                    
                IconColumn::make('has_change')
                    ->label('Berubah')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('warning')
                    ->falseColor('success')
                    ->tooltip(fn (PjpAssignment $record): string => 
                        $record->has_change 
                            ? "Berubah dari: {$record->original_alternate_route}" 
                            : 'Tidak ada perubahan'
                    ),
                    
                IconColumn::make('is_synced')
                    ->label('Synced')
                    ->boolean()
                    ->trueIcon('heroicon-o-cloud-arrow-up')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->tooltip(fn (PjpAssignment $record): string => 
                        $record->is_synced 
                            ? "Synced: {$record->synced_at?->format('d/m/Y H:i')}" 
                            : 'Belum disync'
                    ),
                    
                TextColumn::make('import_batch_id')
                    ->label('Batch')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable(),
                    
                TextColumn::make('importer.name')
                    ->label('Diimport Oleh')
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('created_at')
                    ->label('Tanggal Import')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('pjp_code')
                    ->label('Kode PJP')
                    ->options(
                        PjpCode::pluck('description', 'code')->toArray()
                    )
                    ->searchable()
                    ->preload(),
                    
                SelectFilter::make('sr_code')
                    ->label('Sales')
                    ->options(fn () => PjpAssignment::query()
                        ->distinct()
                        ->whereNotNull('sr_code')
                        ->pluck('sr_code', 'sr_code')
                        ->toArray()
                    )
                    ->searchable()
                    ->preload(),
                    
                TernaryFilter::make('has_change')
                    ->label('Perubahan')
                    ->trueLabel('Ada Perubahan')
                    ->falseLabel('Tidak Ada Perubahan')
                    ->placeholder('Semua'),
                    
                TernaryFilter::make('is_synced')
                    ->label('Status Sync')
                    ->trueLabel('Sudah Sync')
                    ->falseLabel('Belum Sync')
                    ->placeholder('Semua'),
                    
                Filter::make('active_today')
                    ->label('Aktif Hari Ini')
                    ->query(fn (Builder $query): Builder => $query->activeToday())
                    ->toggle()
                    ->default(false),
                    
                Filter::make('active_date')
                    ->form([
                        DatePicker::make('date')
                            ->label('Lihat untuk tanggal')
                            ->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['date'])) {
                            $activeCodes = PjpCode::getActiveForDate($data['date'])->pluck('code');
                            return $query->whereIn('pjp_code', $activeCodes);
                        }
                        return $query;
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (!empty($data['date'])) {
                            return 'Tanggal: ' . \Carbon\Carbon::parse($data['date'])->format('d/m/Y');
                        }
                        return null;
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->headerActions([
                ImportAction::make()
                    ->importer(PjpAssignmentImporter::class)
                    ->label('Import PJP')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary'),
                    
                \Filament\Actions\Action::make('print')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->modalHeading('Cetak Jadwal PJP')
                    ->modalDescription('Pilih filter untuk mencetak jadwal PJP')
                    ->modalSubmitActionLabel('Cetak')
                    ->modalIcon('heroicon-o-printer')
                    ->form([
                        \Filament\Forms\Components\Select::make('pjp_code')
                            ->label('Kode PJP')
                            ->options(PjpCode::pluck('description', 'code')->toArray())
                            ->searchable()
                            ->placeholder('Semua kode PJP')
                            ->helperText('Pilih kode PJP untuk dicetak'),
                            
                        \Filament\Forms\Components\Select::make('sr_code')
                            ->label('Sales')
                            ->options(fn () => PjpAssignment::query()
                                ->distinct()
                                ->whereNotNull('sr_code')
                                ->where('sr_code', '!=', '')
                                ->pluck('sr_code', 'sr_code')
                                ->toArray()
                            )
                            ->searchable()
                            ->placeholder('Semua sales')
                            ->helperText('Pilih sales untuk dicetak'),
                    ])
                    ->action(function (array $data, $livewire): void {
                        $params = [];
                        
                        if (!empty($data['pjp_code'])) {
                            $params['pjp_code'] = $data['pjp_code'];
                        }
                        if (!empty($data['sr_code'])) {
                            $params['sr_code'] = $data['sr_code'];
                        }
                        
                        $url = route('pjp-assignments.print', $params);
                        
                        // Open print page in new tab using JavaScript
                        $livewire->js("window.open('{$url}', '_blank')");
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('sync_to_sql_server')
                        ->label('Sync ke SQL Server')
                        ->icon('heroicon-o-cloud-arrow-up')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Sync PJP ke SQL Server')
                        ->modalDescription('Data PJP yang dipilih akan disinkronkan ke SQL Server (kolom alternate_route). Lanjutkan?')
                        ->modalSubmitActionLabel('Ya, Sync Sekarang')
                        ->action(function (Collection $records): void {
                            $synced = 0;
                            $failed = 0;
                            
                            foreach ($records as $record) {
                                try {
                                    if ($record->syncToSqlServer()) {
                                        $synced++;
                                    } else {
                                        $failed++;
                                    }
                                } catch (\Throwable $e) {
                                    $failed++;
                                }
                            }
                            
                            if ($synced > 0) {
                                Notification::make()
                                    ->title('Sync Berhasil')
                                    ->body("{$synced} data berhasil disync" . ($failed > 0 ? ", {$failed} gagal" : ''))
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Sync Gagal')
                                    ->body('Tidak ada data yang berhasil disync')
                                    ->danger()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                        
                    BulkAction::make('mark_synced')
                        ->label('Tandai Sudah Sync')
                        ->icon('heroicon-o-check')
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(function ($record) {
                                $record->update([
                                    'is_synced' => true,
                                    'synced_at' => now(),
                                    'synced_by' => Auth::id(),
                                ]);
                            });
                            
                            Notification::make()
                                ->title('Berhasil')
                                ->body($records->count() . ' data ditandai sudah sync')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                        
                    DeleteBulkAction::make()
                        ->label('Hapus')
                        ->icon('heroicon-o-trash'),
                ]),
            ])
            ->emptyStateHeading('Belum ada data PJP')
            ->emptyStateDescription('Import data PJP dari file CSV untuk memulai')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->poll('30s');
    }
}
