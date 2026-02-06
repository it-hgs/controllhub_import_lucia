<?php

namespace App\Filament\Resources\InvoiceCompareHS\Pages;

use App\Filament\Resources\InvoiceCompareHS\InvoiceCompareHResource;
use App\Services\InvoiceCompareImporterService;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListInvoiceCompareHS extends ListRecords
{
    protected static string $resource = InvoiceCompareHResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tutorial')
                ->label('Panduan')
                ->icon('heroicon-o-academic-cap')
                ->color('info')
                ->url(route('filament.admin.pages.tutorial-import')),
            Action::make('importCsv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->form([
                    Section::make('Import Compare CSV Files')
                        ->description('Upload Compare CSV files (Header and Detail) from vendor')
                        ->schema([
                            FileUpload::make('header_file')
                                ->label('Header CSV File')
                                ->disk('local')
                                ->directory('temp-imports')
                                ->acceptedFileTypes(['text/csv', 'application/csv', 'text/plain'])
                                ->maxSize(10240)
                                ->required()
                                ->helperText('File contains: invoice_number, sales_order_number, retailer_name, etc.'),
                            FileUpload::make('detail_file')
                                ->label('Detail CSV File')
                                ->disk('local')
                                ->directory('temp-imports')
                                ->acceptedFileTypes(['text/csv', 'application/csv', 'text/plain'])
                                ->maxSize(10240)
                                ->required()
                                ->helperText('File contains: invoice_number, line_number, distributor_stock_keeping_unit, etc.'),
                        ]),
                ])
                ->action(function (array $data) {
                    $importer = app(InvoiceCompareImporterService::class);
                    
                    try {
                        // Get uploaded files - might be TemporaryUploadedFile objects or strings
                        $headerFile = $data['header_file'];
                        $detailFile = $data['detail_file'];
                        
                        // If it's a TemporaryUploadedFile, get the real path
                        if ($headerFile instanceof TemporaryUploadedFile) {
                            $headerPath = $headerFile->getRealPath();
                        } else {
                            $headerFile = is_array($headerFile) ? $headerFile[0] : $headerFile;
                            $headerPath = Storage::disk('local')->path($headerFile);
                        }
                        
                        if ($detailFile instanceof TemporaryUploadedFile) {
                            $detailPath = $detailFile->getRealPath();
                        } else {
                            $detailFile = is_array($detailFile) ? $detailFile[0] : $detailFile;
                            $detailPath = Storage::disk('local')->path($detailFile);
                        }
                        
                        // Check if files exist
                        if (!file_exists($headerPath)) {
                            throw new \Exception("Header file not found at: " . $headerPath);
                        }
                        if (!file_exists($detailPath)) {
                            throw new \Exception("Detail file not found at: " . $detailPath);
                        }
                        
                        // Import header
                        $headerResult = $importer->importHeaderCsv($headerPath);
                        
                        // Import detail
                        $detailResult = $importer->importDetailCsv($detailPath);
                        
                        // Clean up uploaded files
                        try {
                            if (is_string($headerFile)) {
                                Storage::disk('local')->delete($headerFile);
                            }
                            if (is_string($detailFile)) {
                                Storage::disk('local')->delete($detailFile);
                            }
                        } catch (\Exception $e) {
                            // Ignore cleanup errors
                        }
                        
                        // Show notification
                        if ($headerResult['success'] && $detailResult['success']) {
                            Notification::make()
                                ->title('Import Successful')
                                ->body("Header: {$headerResult['imported']} imported, {$headerResult['updated']} updated. Detail: {$detailResult['imported']} imported, {$detailResult['updated']} updated.")
                                ->success()
                                ->send();
                        } else {
                            $errors = array_merge($headerResult['errors'] ?? [], $detailResult['errors'] ?? []);
                            Notification::make()
                                ->title('Import Failed')
                                ->body(implode("\n", array_slice($errors, 0, 5)))
                                ->danger()
                                ->send();
                        }
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Import Error')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                })
                ->modalWidth('2xl'),
            // CreateAction::make(),
        ];
    }
}

