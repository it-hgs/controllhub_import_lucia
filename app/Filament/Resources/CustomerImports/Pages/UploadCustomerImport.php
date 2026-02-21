<?php

namespace App\Filament\Resources\CustomerImports\Pages;

use App\Filament\Resources\CustomerImports\CustomerImportResource;
use App\Services\CustomerImportService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class UploadCustomerImport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = CustomerImportResource::class;

    protected string $view = 'filament.resources.customer-imports.pages.upload-customer-import';
    
    protected static ?string $title = 'Upload Customer Import';

    public ?string $source = 'csv';
    
    public ?string $csv_file = null;
    
    public ?array $uploadResult = null;

    public function mount(): void
    {
        // Default values already set in properties
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Upload CSV File')
                    ->description('Upload customer data CSV file to import. The file will be validated and staged for review before syncing to SQL Server.')
                    ->schema([
                        Select::make('source')
                            ->label('Data Source')
                            ->options([
                                'lucia' => 'Lucia System',
                                'manual' => 'Manual Entry',
                                'external' => 'External System',
                                'csv' => 'CSV Export',
                            ])
                            ->default('csv')
                            ->required()
                            ->helperText('Select the source of this import data')
                            ->live(),

                        FileUpload::make('csv_file')
                            ->label('CSV File')
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', '.csv'])
                            ->maxSize(10240) // 10MB
                            ->required()
                            ->helperText('Maximum file size: 10MB. Supported format: CSV')
                            ->directory('customer-imports')
                            ->visibility('private')
                            ->preserveFilenames()
                            ->live(),
                    ])
                    ->columns(1),
                
                Section::make('CSV Format Requirements')
                    ->description('The CSV file must contain the following columns:')
                    ->schema([
                        Placeholder::make('format_info')
                            ->label('')
                            ->content(new HtmlString('
                                <div class="text-sm space-y-2">
                                    <p><strong>Required columns:</strong></p>
                                    <ul class="list-disc pl-5">
                                        <li><code>retailer_code</code> - Unique retailer identifier (matching key)</li>
                                        <li><code>business_name</code> - Business/store name</li>
                                    </ul>
                                    
                                    <p class="mt-4"><strong>Optional columns (will update if provided):</strong></p>
                                    <ul class="list-disc pl-5">
                                        <li><code>sales_attribute</code> - Cash/Credit</li>
                                        <li><code>address_line1</code>, <code>address_line2</code>, <code>address_line3</code></li>
                                        <li><code>city</code>, <code>state</code>, <code>district</code>, <code>sub_district</code>, <code>village</code>, <code>postcode</code></li>
                                        <li><code>telephone</code>, <code>mobile</code>, <code>email</code>, <code>fax</code></li>
                                        <li><code>contact_person</code></li>
                                        <li><code>latitude</code>, <code>longitude</code></li>
                                        <li><code>credit_limit</code></li>
                                        <li><code>company_tax_identifier</code>, <code>retailer_tax_identifier</code> (NPWP)</li>
                                        <li>And more tax/address fields...</li>
                                    </ul>
                                    
                                    <p class="mt-4 text-gray-500">
                                        <em>Tip: Download the template CSV to see all available columns.</em>
                                    </p>
                                </div>
                            ')),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public function upload(): void
    {
        if (empty($this->csv_file)) {
            Notification::make()
                ->title('Validation Error')
                ->body('Please select a CSV file to upload.')
                ->danger()
                ->send();
            return;
        }
        
        try {
            // Get the uploaded file path
            $filePath = Storage::disk('local')->path($this->csv_file);
            
            // Process import
            $service = app(CustomerImportService::class);
            $result = $service->parseAndStage($filePath, $this->source, Auth::id());
            
            $this->uploadResult = $result;
            
            // Validate the batch
            $validationResult = $service->validateBatch($result['batch_id']);
            
            Notification::make()
                ->title('Import Successful!')
                ->body("Batch: {$result['batch_id']}\nTotal: {$result['total']} records\nNew: {$result['new']} | Updates: {$result['updates']}\nValid: {$validationResult['valid']} | Invalid: {$validationResult['invalid']}")
                ->success()
                ->duration(10000)
                ->send();
            
            // Reset form
            $this->source = 'csv';
            $this->csv_file = null;
            
        } catch (\Exception $e) {
            Notification::make()
                ->title('Import Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $headers = [
            'retailer_code',
            'business_name',
            'sales_attribute',
            'latitude',
            'longitude',
            'credit_limit',
            'telephone',
            'mobile',
            'email',
            'fax',
            'contact_person',
            'address_line1',
            'address_line2',
            'address_line3',
            'city',
            'postcode',
            'state',
            'district',
            'sub_district',
            'village',
            'country',
            'company_tax_identifier',
            'retailer_tax_identifier',
            'Branch',
            'special_retail',
            'status',
        ];
        
        $sampleRow = [
            'RTL001',
            'Toko Maju Jaya',
            'Cash',
            '-6.2088',
            '106.8456',
            '5000000',
            '021123456',
            '081234567890',
            'toko@example.com',
            '',
            'Pak Budi',
            'Jl. Raya No. 123',
            'Gedung A Lt. 2',
            '',
            'Jakarta Selatan',
            '12345',
            'DKI Jakarta',
            'Kebayoran Baru',
            'Senayan',
            '',
            'Indonesia',
            '01.234.567.8-901.000',
            '02.345.678.9-012.000',
            'JKT01',
            'false',
            'Active',
        ];
        
        return response()->streamDownload(function () use ($headers, $sampleRow) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            fputcsv($handle, $sampleRow);
            fclose($handle);
        }, 'customer_import_template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_template')
                ->label('Download Template')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action('downloadTemplate'),
                
            Action::make('view_imports')
                ->label('View All Imports')
                ->icon('heroicon-o-list-bullet')
                ->url(CustomerImportResource::getUrl('index')),
        ];
    }
}
