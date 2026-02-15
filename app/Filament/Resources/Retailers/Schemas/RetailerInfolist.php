<?php

namespace App\Filament\Resources\Retailers\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RetailerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informasi Customer')
                    ->icon('heroicon-o-building-storefront')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode Customer')
                            ->copyable()
                            ->icon('heroicon-o-identification')
                            ->placeholder('Tidak ada kode'),
                            
                        TextEntry::make('business_name')
                            ->label('Nama Toko')
                            ->weight('bold')
                            ->size('lg')
                            ->placeholder('Nama toko belum terisi'),
                            
                        TextEntry::make('company_registration_number')
                            ->label('No. KTP')
                            ->copyable()
                            ->icon('heroicon-o-credit-card')
                            ->placeholder('No. KTP belum terisi'),
                            
                        TextEntry::make('sales_attribute')
                            ->label('Tipe Toko')
                            ->badge()
                            ->color(fn ($state) => match (strtolower($state ?? '')) {
                                'cash', 'tunai' => 'success',
                                'credit', 'kredit' => 'warning',
                                default => 'gray',
                            })
                            ->placeholder('Tipe belum ditentukan'),
                            
                        TextEntry::make('credit_limit')
                            ->label('Credit Limit')
                            ->money('IDR')
                            ->color(fn ($state) => $state > 0 ? 'success' : 'gray')
                            ->placeholder('Rp 0'),
                            
                        TextEntry::make('special_retail')
                            ->label('Special Retailer')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state == 1 ? 'Special (Skip Validasi)' : 'Regular')
                            ->color(fn ($state) => $state == 1 ? 'warning' : 'gray'),
                            
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'Active' => 'success',
                                'Deactive' => 'warning',
                                default => 'gray',
                            })
                            ->placeholder('Tidak ada status'),
                    ]),

                Section::make('Kontak')
                    ->icon('heroicon-o-phone')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('mobile')
                            ->label('No HP (WhatsApp)')
                            ->icon('heroicon-o-device-phone-mobile')
                            ->copyable()
                            ->url(fn ($state) => $state ? "https://wa.me/" . preg_replace('/[^0-9]/', '', $state) : null)
                            ->openUrlInNewTab()
                            ->color('success')
                            ->placeholder('No HP belum terisi'),
                            
                        TextEntry::make('telephone')
                            ->label('Telepon')
                            ->icon('heroicon-o-phone')
                            ->copyable()
                            ->placeholder('Telepon belum terisi'),
                            
                        TextEntry::make('email')
                            ->label('Email')
                            ->icon('heroicon-o-envelope')
                            ->copyable()
                            ->url(fn ($state) => $state ? "mailto:{$state}" : null)
                            ->color('info')
                            ->placeholder('Email belum terisi'),
                            
                        TextEntry::make('contact_person')
                            ->label('Nama PIC')
                            ->icon('heroicon-o-user')
                            ->placeholder('PIC belum terisi'),
                            
                        TextEntry::make('fax')
                            ->label('Fax')
                            ->placeholder('-'),
                    ]),

                Section::make('Alamat Lengkap')
                    ->icon('heroicon-o-map-pin')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('full_address')
                            ->label('Alamat')
                            ->formatStateUsing(function ($record) {
                                $parts = array_filter([
                                    $record->address_line1,
                                    $record->address_line2,
                                    $record->address_line3,
                                ]);
                                return !empty($parts) ? implode(', ', $parts) : 'Alamat belum terisi';
                            })
                            ->columnSpanFull(),
                            
                        TextEntry::make('city')
                            ->label('Kota')
                            ->icon('heroicon-o-building-office-2')
                            ->placeholder('Kota belum terisi'),
                            
                        TextEntry::make('state')
                            ->label('Provinsi')
                            ->placeholder('Provinsi belum terisi'),
                            
                        TextEntry::make('district')
                            ->label('Kecamatan')
                            ->placeholder('Kecamatan belum terisi'),
                            
                        TextEntry::make('sub_district')
                            ->label('Kelurahan')
                            ->placeholder('Kelurahan belum terisi'),
                            
                        TextEntry::make('village')
                            ->label('Desa')
                            ->placeholder('Desa belum terisi'),
                            
                        TextEntry::make('postcode')
                            ->label('Kode Pos')
                            ->icon('heroicon-o-map')
                            ->placeholder('Kode pos belum terisi'),
                    ]),

                Section::make('Alamat Alternatif 2')
                    ->icon('heroicon-o-home')
                    ->description('Alamat pengiriman atau korespondensi alternatif')
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        TextEntry::make('full_address_2')
                            ->label('Alamat 2')
                            ->formatStateUsing(function ($record) {
                                $parts = array_filter([
                                    $record->retailer_address_address_line1_2,
                                    $record->retailer_address_address_line2_2,
                                    $record->retailer_address_address_line3_2,
                                ]);
                                return !empty($parts) ? implode(', ', $parts) : 'Alamat alternatif belum terisi';
                            })
                            ->columnSpanFull(),
                            
                        TextEntry::make('retailer_address_city_2')
                            ->label('Kota')
                            ->icon('heroicon-o-building-office-2')
                            ->placeholder('Kota belum terisi'),
                            
                        TextEntry::make('retailer_address_state_2')
                            ->label('Provinsi')
                            ->placeholder('Provinsi belum terisi'),
                            
                        TextEntry::make('retailer_address_district_2')
                            ->label('Kecamatan')
                            ->placeholder('Kecamatan belum terisi'),
                            
                        TextEntry::make('retailer_address_sub_district_2')
                            ->label('Kelurahan')
                            ->placeholder('Kelurahan belum terisi'),
                            
                        TextEntry::make('retailer_address_village_2')
                            ->label('Desa')
                            ->placeholder('Desa belum terisi'),
                            
                        TextEntry::make('retailer_address_postcode_2')
                            ->label('Kode Pos')
                            ->icon('heroicon-o-map')
                            ->placeholder('Kode pos belum terisi'),
                            
                        TextEntry::make('retailer_address_contact_person_2')
                            ->label('Nama PIC')
                            ->icon('heroicon-o-user')
                            ->placeholder('PIC belum terisi'),
                    ]),

                Section::make('Informasi Pajak')
                    ->icon('heroicon-o-document-text')
                    ->description('Data perpajakan customer untuk kebutuhan faktur pajak')
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        TextEntry::make('company_tax_identifier')
                            ->label('NPWP Perusahaan')
                            ->icon('heroicon-o-identification')
                            ->copyable()
                            ->placeholder('NPWP perusahaan belum terisi'),
                            
                        TextEntry::make('retailer_tax_identifier')
                            ->label('NPWP Retailer')
                            ->icon('heroicon-o-identification')
                            ->copyable()
                            ->placeholder('NPWP retailer belum terisi'),
                            
                        TextEntry::make('tax_registration_date')
                            ->label('Tanggal Registrasi Pajak')
                            ->formatStateUsing(function ($state) {
                                if (!$state || $state === '0' || $state === 0) {
                                    return 'Tanggal belum terisi';
                                }
                                try {
                                    return \Carbon\Carbon::parse($state)->format('d M Y');
                                } catch (\Exception $e) {
                                    return 'Format tanggal tidak valid';
                                }
                            })
                            ->placeholder('Tanggal belum terisi'),
                            
                        TextEntry::make('tax_name')
                            ->label('Nama Wajib Pajak')
                            ->placeholder('Nama wajib pajak belum terisi'),
                            
                        TextEntry::make('customer_tax_name')
                            ->label('Nama Pajak Customer')
                            ->placeholder('Nama pajak customer belum terisi')
                            ->columnSpanFull(),
                            
                        TextEntry::make('customer_tax_full_address')
                            ->label('Alamat Pajak')
                            ->formatStateUsing(function ($record) {
                                $parts = array_filter([
                                    $record->customer_tax_address_line1,
                                    $record->customer_tax_address_line2,
                                    $record->customer_tax_address_line3,
                                ]);
                                return !empty($parts) ? implode(', ', $parts) : 'Alamat pajak belum terisi';
                            })
                            ->columnSpanFull(),
                            
                        TextEntry::make('customer_tax_city')
                            ->label('Kota Pajak')
                            ->icon('heroicon-o-building-office-2')
                            ->placeholder('Kota belum terisi'),
                            
                        TextEntry::make('customer_tax_state')
                            ->label('Provinsi Pajak')
                            ->placeholder('Provinsi belum terisi'),
                            
                        TextEntry::make('customer_tax_district')
                            ->label('Kecamatan Pajak')
                            ->placeholder('Kecamatan belum terisi'),
                            
                        TextEntry::make('customer_tax_sub_district')
                            ->label('Kelurahan Pajak')
                            ->placeholder('Kelurahan belum terisi'),
                            
                        TextEntry::make('customer_tax_postcode')
                            ->label('Kode Pos Pajak')
                            ->icon('heroicon-o-map')
                            ->placeholder('Kode pos belum terisi'),
                            
                        TextEntry::make('customer_tax_country')
                            ->label('Negara Pajak')
                            ->placeholder('Negara belum terisi'),
                            
                        TextEntry::make('customer_tax_area')
                            ->label('Area Pajak')
                            ->placeholder('Area belum terisi'),
                            
                        TextEntry::make('customer_tax_contact_person')
                            ->label('PIC Pajak')
                            ->icon('heroicon-o-user')
                            ->placeholder('PIC pajak belum terisi'),
                    ]),

                Section::make('Lokasi GPS')
                    ->icon('heroicon-o-map')
                    ->description('Koordinat lokasi toko untuk tracking dan navigasi')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('latitude')
                            ->label('Latitude')
                            ->icon('heroicon-o-globe-alt')
                            ->copyable()
                            ->placeholder('Latitude belum terisi'),
                            
                        TextEntry::make('longitude')
                            ->label('Longitude')
                            ->icon('heroicon-o-globe-alt')
                            ->copyable()
                            ->placeholder('Longitude belum terisi'),
                            
                            ViewEntry::make('map')
                                ->label('')
                                ->view('filament.resources.retailers.components.map-view')
                                ->columnSpanFull()
                                ->visible(fn ($record) => $record->hasCoordinates()),
                            
                        ViewEntry::make('no_map')
                            ->label('')
                            ->view('filament.resources.retailers.components.no-coordinates')
                            ->columnSpanFull()
                            ->visible(fn ($record) => !$record->hasCoordinates()),
                    ]),
            ]);
    }
}
