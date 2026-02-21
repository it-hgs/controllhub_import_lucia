<?php

namespace App\Filament\Resources\CustomerImports\Tables;

use App\Filament\Imports\CustomerImportImporter;
use App\Filament\Resources\CustomerImports\CustomerImportResource;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ImportAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use App\Services\CustomerImportService;

class CustomerImportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('import_batch_id')
                    ->label('Batch ID')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->description(fn($record) => "Source: {$record->source}"),
                
                TextColumn::make('retailer_code')
                    ->label('Retailer Code')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                
                TextColumn::make('business_name')
                    ->label('Business Name')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn($record) => $record->business_name),
                
                IconColumn::make('retailer_exists')
                    ->label('Exists')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->tooltip(fn($record) => $record->retailer_exists ? 'Update existing' : 'New retailer'),
                
                TextColumn::make('changes_count')
                    ->label('Changes')
                    ->sortable()
                    ->badge()
                    ->color(fn($state) => $state > 0 ? 'warning' : 'success')
                    ->formatStateUsing(fn($state) => $state > 0 ? "{$state} fields" : 'No changes'),
                
                TextColumn::make('import_status')
                    ->label('Status')
                    ->badge()
                    ->sortable()
                    ->color(fn($state) => match($state) {
                        'pending' => 'gray',
                        'validated' => 'info',
                        'approved' => 'warning',
                        'synced' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                
                TextColumn::make('validation_errors')
                    ->label('Errors')
                    ->badge()
                    ->color('danger')
                    ->formatStateUsing(fn($state) => is_array($state) && count($state) > 0 ? count($state) . ' errors' : null)
                    ->tooltip(fn($record) => is_array($record->validation_errors) ? implode(', ', $record->validation_errors) : null)
                    ->toggleable(),
                TextColumn::make('retailer_address_city_2')
                    ->searchable(),
                TextColumn::make('city')
                    ->label('City')
                    ->searchable()
                    ->toggleable(),
                
                TextColumn::make('approver.name')
                    ->label('Approved By')
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('synced_at')
                    ->label('Synced At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('created_at')
                    ->label('Imported At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                ImportAction::make()
                    ->importer(CustomerImportImporter::class)
                    ->label('Import CSV')
                    ->color('primary')
                    ->icon('heroicon-o-arrow-up-tray'),
                
                Action::make('upload_page')
                    ->label('Upload Page')
                    ->icon('heroicon-o-cloud-arrow-up')
                    ->color('gray')
                    ->url(CustomerImportResource::getUrl('upload')),
            ])
            ->filters([
                SelectFilter::make('import_status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Pending',
                        'validated' => 'Validated',
                        'approved' => 'Approved',
                        'synced' => 'Synced',
                        'rejected' => 'Rejected',
                    ]),
                
                SelectFilter::make('import_batch_id')
                    ->label('Batch')
                    ->searchable()
                    ->preload()
                    ->options(fn() => \App\Models\CustomerImport::query()
                        ->distinct()
                        ->pluck('import_batch_id', 'import_batch_id')
                        ->toArray()),
                
                TernaryFilter::make('retailer_exists')
                    ->label('Retailer Type')
                    ->trueLabel('Updates (Existing)')
                    ->falseLabel('New Retailers')
                    ->placeholder('All'),
                
                TernaryFilter::make('has_changes')
                    ->label('Has Changes')
                    ->trueLabel('With Changes')
                    ->falseLabel('No Changes')
                    ->placeholder('All')
                    ->queries(
                        true: fn($query) => $query->where('changes_count', '>', 0),
                        false: fn($query) => $query->where('changes_count', 0),
                    ),
            ])
            ->recordActions([
                ViewAction::make()
                    ->iconButton(),
                
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve & Sync to SQL Server')
                    ->modalDescription('Are you sure you want to approve this import? Data will be synced to SQL Server.')
                    ->visible(fn($record) => in_array($record->import_status, ['pending', 'validated']))
                    ->action(function ($record) {
                        $service = app(CustomerImportService::class);
                        $service->approveAndSync($record->id, Auth::id());
                    })
                    ->successNotificationTitle('Import approved and synced to SQL Server'),
                
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Import')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->placeholder('Enter reason for rejection...'),
                    ])
                    ->visible(fn($record) => in_array($record->import_status, ['pending', 'validated']))
                    ->action(function ($record, array $data) {
                        $service = app(CustomerImportService::class);
                        $service->rejectImport($record->id, Auth::id(), $data['reason']);
                    })
                    ->successNotificationTitle('Import rejected'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_approve')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Bulk Approve & Sync')
                        ->modalDescription('Are you sure you want to approve all selected imports? Data will be synced to SQL Server.')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $service = app(CustomerImportService::class);
                            $ids = $records->pluck('id')->toArray();
                            $result = $service->bulkApproveAndSync($ids, Auth::id());
                            
                            \Filament\Notifications\Notification::make()
                                ->title('Bulk Approve Complete')
                                ->body("Success: {$result['success']}, Failed: {$result['failed']}")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    
                    BulkAction::make('bulk_reject')
                        ->label('Reject Selected')
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Bulk Reject')
                        ->form([
                            \Filament\Forms\Components\Textarea::make('reason')
                                ->label('Rejection Reason')
                                ->required()
                                ->placeholder('Enter reason for rejection...'),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $service = app(CustomerImportService::class);
                            foreach ($records as $record) {
                                $service->rejectImport($record->id, Auth::id(), $data['reason']);
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
