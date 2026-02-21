<?php

namespace App\Filament\Resources\Retailers\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RetailerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Customer')
                    ->icon('heroicon-o-building-storefront')
                    ->columns(3)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Customer')
                            ->required()
                            ->maxLength(500)
                            ->unique(ignoreRecord: true),

                        TextInput::make('business_name')
                            ->label('Nama Toko')
                            // ->required()
                            ->maxLength(500),

                        TextInput::make('company_registration_number')
                            ->label('No. KTP')
                            ->maxLength(500),

                        Select::make('sales_attribute')
                            ->label('Tipe Toko')
                            ->options([
                                'Cash' => 'Cash',
                                'Tunai' => 'Tunai',
                                'Credit' => 'Credit',
                                'Kredit' => 'Kredit',
                                'Tempo' => 'Tempo',
                            ])
                            ->default('Cash')
                            ->searchable(),

                        TextInput::make('credit_limit')
                            ->label('Credit Limit')
                            ->numeric()
                            ->default(0)
                            ->prefix('Rp'),

                        Select::make('special_retail')
                            ->label('Special Retailer')
                            ->options([
                                0 => 'Regular',
                                1 => 'Special (Skip Validasi)',
                            ])
                            ->default(0),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'Active' => 'Active',
                                'Deactive' => 'Deactive',
                            ])
                            ->default('Active'),
                    ]),

                Section::make('Kontak')
                    ->icon('heroicon-o-phone')
                    ->columns(3)
                    ->schema([
                        TextInput::make('mobile')
                            ->label('No HP (WhatsApp)')
                            ->tel()
                            ->maxLength(100),

                        TextInput::make('telephone')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(100),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),

                        TextInput::make('contact_person')
                            ->label('Nama PIC')
                            ->maxLength(500),

                        TextInput::make('fax')
                            ->label('Fax')
                            ->maxLength(100),
                    ]),

                Section::make('Alamat Lengkap')
                    ->icon('heroicon-o-map-pin')
                    ->columns(2)
                    ->schema([
                        Textarea::make('address_line1')
                            ->label('Alamat Baris 1')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('address_line2')
                            ->label('Alamat Baris 2')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('address_line3')
                            ->label('Alamat Baris 3')
                            ->rows(2)
                            ->columnSpanFull(),

                        TextInput::make('city')
                            ->label('Kota')
                            ->maxLength(100),

                        TextInput::make('state')
                            ->label('Provinsi')
                            ->maxLength(100),

                        TextInput::make('district')
                            ->label('Kecamatan')
                            ->maxLength(100),

                        TextInput::make('sub_district')
                            ->label('Kelurahan')
                            ->maxLength(100),

                        TextInput::make('village')
                            ->label('Desa')
                            ->maxLength(100),

                        TextInput::make('postcode')
                            ->label('Kode Pos')
                            ->maxLength(50),
                    ]),

                Section::make('Alamat Alternatif 2')
                    ->icon('heroicon-o-home')
                    ->description('Alamat pengiriman atau korespondensi alternatif')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Textarea::make('retailer_address_address_line1_2')
                            ->label('Alamat Baris 1')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('retailer_address_address_line2_2')
                            ->label('Alamat Baris 2')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('retailer_address_address_line3_2')
                            ->label('Alamat Baris 3')
                            ->rows(2)
                            ->columnSpanFull(),

                        TextInput::make('retailer_address_city_2')
                            ->label('Kota')
                            ->maxLength(100),

                        TextInput::make('retailer_address_state_2')
                            ->label('Provinsi')
                            ->maxLength(100),

                        TextInput::make('retailer_address_district_2')
                            ->label('Kecamatan')
                            ->maxLength(100),

                        TextInput::make('retailer_address_sub_district_2')
                            ->label('Kelurahan')
                            ->maxLength(100),

                        TextInput::make('retailer_address_village_2')
                            ->label('Desa')
                            ->maxLength(100),

                        TextInput::make('retailer_address_postcode_2')
                            ->label('Kode Pos')
                            ->maxLength(50),

                        TextInput::make('retailer_address_contact_person_2')
                            ->label('Nama PIC')
                            ->maxLength(500),
                    ]),

                Section::make('Informasi Pajak')
                    ->icon('heroicon-o-document-text')
                    ->description('Data perpajakan customer untuk kebutuhan faktur pajak')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('company_tax_identifier')
                            ->label('NPWP Perusahaan')
                            ->maxLength(500),

                        TextInput::make('retailer_tax_identifier')
                            ->label('NPWP Retailer')
                            ->maxLength(500),

                        DatePicker::make('tax_registration_date')
                            ->label('Tanggal Registrasi Pajak')
                            ->native(false)
                            ->displayFormat('d M Y'),

                        TextInput::make('tax_name')
                            ->label('Nama Wajib Pajak')
                            ->maxLength(500),

                        TextInput::make('customer_tax_name')
                            ->label('Nama Pajak Customer')
                            ->maxLength(500)
                            ->columnSpanFull(),

                        Textarea::make('customer_tax_address_line1')
                            ->label('Alamat Pajak Baris 1')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('customer_tax_address_line2')
                            ->label('Alamat Pajak Baris 2')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('customer_tax_address_line3')
                            ->label('Alamat Pajak Baris 3')
                            ->rows(2)
                            ->columnSpanFull(),

                        TextInput::make('customer_tax_city')
                            ->label('Kota Pajak')
                            ->maxLength(100),

                        TextInput::make('customer_tax_state')
                            ->label('Provinsi Pajak')
                            ->maxLength(100),

                        TextInput::make('customer_tax_district')
                            ->label('Kecamatan Pajak')
                            ->maxLength(100),

                        TextInput::make('customer_tax_sub_district')
                            ->label('Kelurahan Pajak')
                            ->maxLength(100),

                        TextInput::make('customer_tax_postcode')
                            ->label('Kode Pos Pajak')
                            ->maxLength(50),

                        TextInput::make('customer_tax_country')
                            ->label('Negara Pajak')
                            ->maxLength(100),

                        TextInput::make('customer_tax_area')
                            ->label('Area Pajak')
                            ->maxLength(100),

                        TextInput::make('customer_tax_contact_person')
                            ->label('PIC Pajak')
                            ->maxLength(500),
                    ]),

                Section::make('Lokasi GPS')
                    ->icon('heroicon-o-map')
                    ->description('Koordinat lokasi toko untuk tracking dan navigasi')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric()
                            ->placeholder('Contoh: -6.200000'),

                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric()
                            ->placeholder('Contoh: 106.816666'),
                    ]),
            ]);
    }
}
