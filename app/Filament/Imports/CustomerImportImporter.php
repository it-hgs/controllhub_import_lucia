<?php

namespace App\Filament\Imports;

use App\Models\CustomerImport;
use App\Models\SqlServer\Retailer;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Importer untuk Customer Import (Staging Table)
 * 
 * CSV akan di-import ke tabel customer_imports sebagai draft/staging
 * Kemudian akan melalui proses approval sebelum di-sync ke SQL Server (tgu_ms_retailer)
 * 
 * Matching: retailer_code
 */
class CustomerImportImporter extends Importer
{
    protected static ?string $model = CustomerImport::class;

    protected ?string $batchId = null;

    /**
     * Job retry timeout
     */
    public function getJobRetryUntil(): ?\Carbon\CarbonInterface
    {
        return now()->addMinutes(15);
    }

    /**
     * Queue connection
     */
    public function getJobConnection(): ?string
    {
        return 'database';
    }

    /**
     * CSV delimiters - support comma and semicolon
     */
    public static function getCsvDelimiters(): array
    {
        return [',', ';', "\t"];
    }

    /**
     * Additional form fields for import modal
     */
    public static function getOptionsFormComponents(): array
    {
        return [
            Select::make('source')
                ->label('Sumber Data')
                ->options([
                    'lucia' => 'Lucia System',
                    'manual' => 'Manual Entry',
                    'external' => 'External System',
                    'csv' => 'CSV Export',
                ])
                ->default('csv')
                ->required()
                ->helperText('Pilih sumber data import ini'),
        ];
    }

    public static function getColumns(): array
    {
        return [
            // Required: Retailer Code (Matching Key)
            ImportColumn::make('retailer_code')
                ->label('Kode Retailer')
                ->requiredMapping()
                ->rules(['required', 'string', 'max:50'])
                ->guess([
                    'code', // CSV uses 'code' as retailer code
                    'retailer_code', 'retailercode', 'kode_retailer', 'kode retailer',
                    'customer_code', 'customercode', 'kode_pelanggan', 'kode pelanggan',
                    'outlet_code', 'outletcode', 'kode_toko', 'kode toko',
                    'cust_code', 'custcode', 'toko_id', 'store_code'
                ])
                ->example('991393'),
            
            // Required: Business Name
            ImportColumn::make('business_name')
                ->label('Nama Toko/Bisnis')
                ->requiredMapping()
                ->rules(['required', 'string', 'max:255'])
                ->guess([
                    'business_name', 'businessname', 'nama_toko', 'nama toko',
                    'nama_bisnis', 'nama bisnis', 'store_name', 'storename',
                    'outlet_name', 'outletname', 'customer_name', 'customername',
                    'nama_pelanggan', 'nama pelanggan', 'nama_outlet', 'nama outlet',
                    'sign_name'
                ])
                ->example('ERNA PGF-F'),
            
            // Optional: Sales Attribute
            ImportColumn::make('sales_attribute')
                ->label('Atribut Penjualan')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess([
                    'sales_attribute', 'salesattribute', 'atribut_penjualan',
                    'payment_type', 'tipe_pembayaran', 'cash_credit'
                ])
                ->example('Cash'),
            
            // Contact Information
            ImportColumn::make('telephone')
                ->label('Telepon')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess(['telephone', 'telepon', 'phone', 'telp', 'no_telp', 'notelp'])
                ->example('021-1234567'),
            
            ImportColumn::make('mobile')
                ->label('HP')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess(['mobile', 'hp', 'handphone', 'no_hp', 'nohp', 'cell', 'cellphone'])
                ->example('081234567890'),
            
            ImportColumn::make('email')
                ->label('Email')
                ->rules(['nullable', 'email', 'max:255'])
                ->guess(['email', 'e-mail', 'e_mail', 'alamat_email'])
                ->example('toko@example.com'),
            
            ImportColumn::make('fax')
                ->label('Fax')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess(['fax', 'faximile', 'no_fax', 'nofax'])
                ->example('021-1234568'),
            
            ImportColumn::make('contact_person')
                ->label('Contact Person')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['contact_person', 'contactperson', 'pic', 'person_in_charge', 'kontak'])
                ->example('Pak Budi'),
            
            // Location
            ImportColumn::make('latitude')
                ->label('Latitude')
                ->rules(['nullable', 'numeric', 'between:-90,90'])
                ->guess(['latitude', 'lat', 'koordinat_lat'])
                ->castStateUsing(fn ($state) => !empty($state) ? (float) $state : null)
                ->example('-6.2088'),
            
            ImportColumn::make('longitude')
                ->label('Longitude')
                ->rules(['nullable', 'numeric', 'between:-180,180'])
                ->guess(['longitude', 'long', 'lng', 'koordinat_long'])
                ->castStateUsing(fn ($state) => !empty($state) ? (float) $state : null)
                ->example('106.8456'),
            
            ImportColumn::make('credit_limit')
                ->label('Credit Limit')
                ->rules(['nullable', 'numeric', 'min:0'])
                ->guess(['credit_limit', 'creditlimit', 'limit_kredit', 'batas_kredit'])
                ->castStateUsing(fn ($state) => !empty($state) ? (float) str_replace([',', '.'], ['', '.'], $state) : null)
                ->example('5000000'),
            
            // Primary Address
            ImportColumn::make('address_line1')
                ->label('Alamat 1')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['address_line1', 'addressline1', 'alamat1', 'alamat_1', 'address1', 'address'])
                ->example('Jl. Raya No. 123'),
            
            ImportColumn::make('address_line2')
                ->label('Alamat 2')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['address_line2', 'addressline2', 'alamat2', 'alamat_2', 'address2'])
                ->example('Gedung A Lt. 2'),
            
            ImportColumn::make('address_line3')
                ->label('Alamat 3')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['address_line3', 'addressline3', 'alamat3', 'alamat_3', 'address3'])
                ->example(''),
            
            ImportColumn::make('village')
                ->label('Kelurahan')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['village', 'kelurahan', 'desa'])
                ->example('Senayan'),
            
            ImportColumn::make('sub_district')
                ->label('Kecamatan')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['sub_district', 'subdistrict', 'kecamatan'])
                ->example('Kebayoran Baru'),
            
            ImportColumn::make('district')
                ->label('Distrik/Kabupaten')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['district', 'distrik', 'kabupaten'])
                ->example('Jakarta Selatan'),
            
            ImportColumn::make('city')
                ->label('Kota')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['city', 'kota', 'town'])
                ->example('Jakarta'),
            
            ImportColumn::make('state')
                ->label('Provinsi')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['state', 'provinsi', 'province'])
                ->example('DKI Jakarta'),
            
            ImportColumn::make('postcode')
                ->label('Kode Pos')
                ->rules(['nullable', 'string', 'max:20'])
                ->guess(['postcode', 'kodepos', 'kode_pos', 'zipcode', 'zip'])
                ->example('12345'),
            
            ImportColumn::make('country')
                ->label('Negara')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['country', 'negara'])
                ->example('Indonesia'),
            
            // Secondary Address (Address 2)
            ImportColumn::make('retailer_address_address_line1_2')
                ->label('Alamat 2 - Baris 1')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['retailer_address-address_line1-2', 'retailer_address_address_line1_2', 'address2_line1'])
                ->example(''),
            
            ImportColumn::make('retailer_address_address_line2_2')
                ->label('Alamat 2 - Baris 2')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['retailer_address-address_line2-2', 'retailer_address_address_line2_2', 'address2_line2'])
                ->example(''),
            
            ImportColumn::make('retailer_address_address_line3_2')
                ->label('Alamat 2 - Baris 3')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['retailer_address-address_line3-2', 'retailer_address_address_line3_2', 'address2_line3'])
                ->example(''),
            
            ImportColumn::make('retailer_address_district_2')
                ->label('Alamat 2 - District')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['retailer_address-district-2', 'retailer_address_district_2'])
                ->example(''),
            
            ImportColumn::make('retailer_address_sub_district_2')
                ->label('Alamat 2 - Sub District')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['retailer_address-sub_district-2', 'retailer_address_sub_district_2'])
                ->example(''),
            
            ImportColumn::make('retailer_address_village_2')
                ->label('Alamat 2 - Village')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['retailer_address-village-2', 'retailer_address_village_2'])
                ->example(''),
            
            ImportColumn::make('retailer_address_city_2')
                ->label('Alamat 2 - Kota')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['retailer_address-city-2', 'retailer_address_city_2'])
                ->example(''),
            
            ImportColumn::make('retailer_address_postcode_2')
                ->label('Alamat 2 - Kode Pos')
                ->rules(['nullable', 'string', 'max:20'])
                ->guess(['retailer_address-postcode-2', 'retailer_address_postcode_2'])
                ->example(''),
            
            ImportColumn::make('retailer_address_state_2')
                ->label('Alamat 2 - Provinsi')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['retailer_address-state-2', 'retailer_address_state_2'])
                ->example(''),
            
            ImportColumn::make('retailer_address_contact_person_2')
                ->label('Alamat 2 - Contact Person')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['retailer_address-contact_person-2', 'retailer_address_contact_person_2'])
                ->example(''),
            
            // Tax Information
            ImportColumn::make('company_tax_identifier')
                ->label('NPWP Perusahaan')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess(['company_tax_identifier', 'npwp_perusahaan', 'npwp_company', 'company_npwp'])
                ->example('01.234.567.8-901.000'),
            
            ImportColumn::make('retailer_tax_identifier')
                ->label('NPWP Retailer')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess(['retailer_tax_identifier', 'npwp_retailer', 'npwp', 'tax_id'])
                ->example('02.345.678.9-012.000'),
            
            ImportColumn::make('tax_name')
                ->label('Nama Pajak')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['tax_name', 'nama_pajak'])
                ->example(''),
            
            ImportColumn::make('customer_tax_name')
                ->label('Nama Pajak Customer')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['customer_tax_name'])
                ->example(''),
            
            ImportColumn::make('customer_tax_address_line1')
                ->label('Alamat Pajak 1')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['customer_tax_address_line1'])
                ->example(''),
            
            ImportColumn::make('customer_tax_address_line2')
                ->label('Alamat Pajak 2')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['customer_tax_address_line2'])
                ->example(''),
            
            ImportColumn::make('customer_tax_address_line3')
                ->label('Alamat Pajak 3')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['customer_tax_address_line3'])
                ->example(''),
            
            ImportColumn::make('customer_tax_district')
                ->label('District Pajak')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['customer_tax_district'])
                ->example(''),
            
            ImportColumn::make('customer_tax_sub_district')
                ->label('Sub District Pajak')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['customer_tax_sub_district'])
                ->example(''),
            
            ImportColumn::make('customer_tax_postcode')
                ->label('Kode Pos Pajak')
                ->rules(['nullable', 'string', 'max:20'])
                ->guess(['customer_tax_postcode'])
                ->example(''),
            
            ImportColumn::make('customer_tax_city')
                ->label('Kota Pajak')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['customer_tax_city'])
                ->example(''),
            
            ImportColumn::make('customer_tax_state')
                ->label('Provinsi Pajak')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['customer_tax_state'])
                ->example(''),
            
            ImportColumn::make('customer_tax_country')
                ->label('Negara Pajak')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['customer_tax_country'])
                ->example(''),
            
            ImportColumn::make('customer_tax_area')
                ->label('Area Pajak')
                ->rules(['nullable', 'string', 'max:100'])
                ->guess(['customer_tax_area'])
                ->example(''),
            
            ImportColumn::make('customer_tax_contact_person')
                ->label('Contact Person Pajak')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['customer_tax_contact_person'])
                ->example(''),
            
            ImportColumn::make('Branch')
                ->label('Branch')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess(['Branch', 'branch', 'branch_code', 'cabang', 'kode_cabang'])
                ->ignoreBlankState()
                ->example('JKT01'),
            
            ImportColumn::make('special_retail')
                ->label('Special Retail')
                ->rules(['nullable', 'boolean'])
                ->guess(['special_retail', 'specialretail', 'is_special_retail'])
                ->ignoreBlankState()
                ->castStateUsing(function ($state) {
                    if (is_null($state) || $state === '') return false;
                    return in_array(strtolower((string) $state), ['true', '1', 'yes', 'ya', 'y']);
                })
                ->example('false'),
            
            // Additional columns from CSV that may be useful
            ImportColumn::make('sales_area')
                ->label('Sales Area')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess(['sales_area-full_path', 'sales_area', 'area'])
                ->ignoreBlankState()
                ->example(''),
            
            ImportColumn::make('status')
                ->label('Status')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess(['status', 'active', 'is_active'])
                ->example('Active'),
        ];
    }

    public function resolveRecord(): ?CustomerImport
    {
        $retailerCode = trim($this->data['retailer_code'] ?? '');
        
        if (empty($retailerCode)) {
            return null;
        }

        // Generate batch ID if not set
        if (empty($this->batchId)) {
            $this->batchId = 'IMP-' . now()->format('Ymd-His') . '-' . Str::random(6);
        }

        // Check if retailer exists in SQL Server
        $existingRetailer = $this->findExistingRetailer($retailerCode);
        $retailerExists = $existingRetailer !== null;
        
        // Prepare data
        $importData = [
            'import_batch_id' => $this->batchId,
            'source' => $this->options['source'] ?? 'csv',
            'retailer_code' => $retailerCode,
            'business_name' => trim($this->data['business_name'] ?? ''),
            'sales_attribute' => $this->data['sales_attribute'] ?? null,
            'telephone' => $this->data['telephone'] ?? null,
            'mobile' => $this->data['mobile'] ?? null,
            'email' => $this->data['email'] ?? null,
            'fax' => $this->data['fax'] ?? null,
            'contact_person' => $this->data['contact_person'] ?? null,
            'latitude' => $this->data['latitude'] ?? null,
            'longitude' => $this->data['longitude'] ?? null,
            'credit_limit' => $this->data['credit_limit'] ?? null,
            
            // Primary Address
            'address_line1' => $this->data['address_line1'] ?? null,
            'address_line2' => $this->data['address_line2'] ?? null,
            'address_line3' => $this->data['address_line3'] ?? null,
            'village' => $this->data['village'] ?? null,
            'sub_district' => $this->data['sub_district'] ?? null,
            'district' => $this->data['district'] ?? null,
            'city' => $this->data['city'] ?? null,
            'state' => $this->data['state'] ?? null,
            'postcode' => $this->data['postcode'] ?? null,
            'country' => $this->data['country'] ?? null,
            
            // Secondary Address (Address 2)
            'retailer_address_address_line1_2' => $this->data['retailer_address_address_line1_2'] ?? null,
            'retailer_address_address_line2_2' => $this->data['retailer_address_address_line2_2'] ?? null,
            'retailer_address_address_line3_2' => $this->data['retailer_address_address_line3_2'] ?? null,
            'retailer_address_district_2' => $this->data['retailer_address_district_2'] ?? null,
            'retailer_address_sub_district_2' => $this->data['retailer_address_sub_district_2'] ?? null,
            'retailer_address_village_2' => $this->data['retailer_address_village_2'] ?? null,
            'retailer_address_city_2' => $this->data['retailer_address_city_2'] ?? null,
            'retailer_address_postcode_2' => $this->data['retailer_address_postcode_2'] ?? null,
            'retailer_address_state_2' => $this->data['retailer_address_state_2'] ?? null,
            'retailer_address_contact_person_2' => $this->data['retailer_address_contact_person_2'] ?? null,
            
            // Tax Information
            'company_tax_identifier' => $this->data['company_tax_identifier'] ?? null,
            'retailer_tax_identifier' => $this->data['retailer_tax_identifier'] ?? null,
            'tax_name' => $this->data['tax_name'] ?? null,
            'customer_tax_name' => $this->data['customer_tax_name'] ?? null,
            'customer_tax_address_line1' => $this->data['customer_tax_address_line1'] ?? null,
            'customer_tax_address_line2' => $this->data['customer_tax_address_line2'] ?? null,
            'customer_tax_address_line3' => $this->data['customer_tax_address_line3'] ?? null,
            'customer_tax_district' => $this->data['customer_tax_district'] ?? null,
            'customer_tax_sub_district' => $this->data['customer_tax_sub_district'] ?? null,
            'customer_tax_postcode' => $this->data['customer_tax_postcode'] ?? null,
            'customer_tax_city' => $this->data['customer_tax_city'] ?? null,
            'customer_tax_state' => $this->data['customer_tax_state'] ?? null,
            'customer_tax_country' => $this->data['customer_tax_country'] ?? null,
            'customer_tax_area' => $this->data['customer_tax_area'] ?? null,
            'customer_tax_contact_person' => $this->data['customer_tax_contact_person'] ?? null,
            
            // Other
            'Branch' => $this->data['Branch'] ?? null,
            'special_retail' => $this->data['special_retail'] ?? false,
            'status' => $this->data['status'] ?? 'Active',
            'retailer_exists' => $retailerExists,
            'import_status' => 'pending',
        ];

        // Detect changes if retailer exists
        if ($retailerExists && $existingRetailer) {
            $changesResult = $this->detectChanges($importData, $existingRetailer);
            $importData['changes_detected'] = $changesResult['changed_fields'];
            $importData['changes_count'] = count($changesResult['changed_fields']);
            $importData['original_values'] = $changesResult['original_values'];
        } else {
            $importData['changes_detected'] = [];
            $importData['changes_count'] = 0;
            $importData['original_values'] = [];
        }

        // Check if same retailer_code already exists in this batch (prevent duplicates)
        $existingInBatch = CustomerImport::where('import_batch_id', $this->batchId)
            ->where('retailer_code', $retailerCode)
            ->first();
        
        if ($existingInBatch) {
            // Update existing record in batch
            $existingInBatch->fill($importData);
            return $existingInBatch;
        }

        return new CustomerImport($importData);
    }

    /**
     * Find existing retailer in SQL Server
     * Note: SQL Server uses 'code' as the column name, not 'retailer_code'
     */
    protected function findExistingRetailer(string $retailerCode): ?object
    {
        try {
            return Retailer::where('code', $retailerCode)->first();
        } catch (\Throwable $e) {
            Log::warning("Failed to check retailer existence: {$retailerCode}", [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Detect changes between import data and existing retailer
     */
    protected function detectChanges(array $importData, object $existingRetailer): array
    {
        $changedFields = [];
        $originalValues = [];
        
        // Field mapping: import field => SQL Server field
        $fieldMapping = [
            // Basic info
            'business_name' => 'business_name',
            'sales_attribute' => 'sales_attribute',
            'telephone' => 'telephone',
            'mobile' => 'mobile',
            'email' => 'email',
            'fax' => 'fax',
            'contact_person' => 'contact_person',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'credit_limit' => 'credit_limit',
            
            // Primary address
            'address_line1' => 'address_line1',
            'address_line2' => 'address_line2',
            'address_line3' => 'address_line3',
            'village' => 'village',
            'sub_district' => 'sub_district',
            'district' => 'district',
            'city' => 'city',
            'state' => 'state',
            'postcode' => 'postcode',
            'country' => 'country',
            
            // Secondary address
            'retailer_address_address_line1_2' => 'retailer_address_address_line1_2',
            'retailer_address_address_line2_2' => 'retailer_address_address_line2_2',
            'retailer_address_address_line3_2' => 'retailer_address_address_line3_2',
            'retailer_address_district_2' => 'retailer_address_district_2',
            'retailer_address_sub_district_2' => 'retailer_address_sub_district_2',
            'retailer_address_village_2' => 'retailer_address_village_2',
            'retailer_address_city_2' => 'retailer_address_city_2',
            'retailer_address_postcode_2' => 'retailer_address_postcode_2',
            'retailer_address_state_2' => 'retailer_address_state_2',
            'retailer_address_contact_person_2' => 'retailer_address_contact_person_2',
            
            // Tax info
            'company_tax_identifier' => 'company_tax_identifier',
            'retailer_tax_identifier' => 'retailer_tax_identifier',
            'tax_name' => 'tax_name',
            'customer_tax_name' => 'customer_tax_name',
            'customer_tax_address_line1' => 'customer_tax_address_line1',
            'customer_tax_address_line2' => 'customer_tax_address_line2',
            'customer_tax_address_line3' => 'customer_tax_address_line3',
            'customer_tax_district' => 'customer_tax_district',
            'customer_tax_sub_district' => 'customer_tax_sub_district',
            'customer_tax_postcode' => 'customer_tax_postcode',
            'customer_tax_city' => 'customer_tax_city',
            'customer_tax_state' => 'customer_tax_state',
            'customer_tax_country' => 'customer_tax_country',
            'customer_tax_area' => 'customer_tax_area',
            'customer_tax_contact_person' => 'customer_tax_contact_person',
            
            // Other
            'Branch' => 'Branch',
            'special_retail' => 'special_retail',
            'status' => 'status',
        ];

        foreach ($fieldMapping as $importField => $sqlField) {
            $newValue = $importData[$importField] ?? null;
            $oldValue = $existingRetailer->$sqlField ?? null;
            
            // Normalize for comparison
            $newNormalized = $this->normalizeValue($newValue);
            $oldNormalized = $this->normalizeValue($oldValue);
            
            // Skip if both are empty
            if (empty($newNormalized) && empty($oldNormalized)) {
                continue;
            }
            
            if ($newNormalized !== $oldNormalized) {
                $changedFields[] = $importField;
                $originalValues[$importField] = $oldValue;
            }
        }

        return [
            'changed_fields' => $changedFields,
            'original_values' => $originalValues,
        ];
    }

    /**
     * Normalize value for comparison
     */
    protected function normalizeValue($value): string
    {
        if (is_null($value)) return '';
        if (is_bool($value)) return $value ? '1' : '0';
        return strtolower(trim((string) $value));
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import Customer selesai! ' . number_format($import->successful_rows) . ' baris berhasil di-staging.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        $body .= ' Data siap untuk direview dan di-approve.';

        return $body;
    }
}
