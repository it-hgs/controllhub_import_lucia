<?php

namespace App\Filament\Resources\Retailers\Schemas;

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
                Section::make('Informasi Dasar')
                    ->icon('heroicon-o-building-storefront')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Customer')
                            ->required()
                            ->maxLength(500)
                            ->unique(ignoreRecord: true),

                        TextInput::make('business_name')
                            ->label('Nama Toko')
                            ->required()
                            ->maxLength(500),

                        Select::make('sales_attribute')
                            ->label('Tipe Toko')
                            ->options([
                                'Cash' => 'Cash',
                                'Credit' => 'Credit',
                            ])
                            ->default('Cash'),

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
                    ]),

                Section::make('Kontak')
                    ->icon('heroicon-o-phone')
                    ->columns(2)
                    ->schema([
                        TextInput::make('mobile')
                            ->label('No HP')
                            ->tel()
                            ->maxLength(100),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                    ]),

                Section::make('Alamat')
                    ->icon('heroicon-o-map-pin')
                    ->columns(2)
                    ->schema([
                        Textarea::make('address_line1')
                            ->label('Alamat')
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('city')
                            ->label('Kota')
                            ->maxLength(100),

                        TextInput::make('postcode')
                            ->label('Kode Pos'),
                    ]),

                Section::make('Koordinat GPS')
                    ->icon('heroicon-o-map')
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric(),

                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric(),
                    ]),
            ]);
    }
}
