<?php

namespace App\Filament\Resources\SkuReplacements\Schemas;

use App\Models\SkuReplacement;
use Filament\Forms\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SkuReplacementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('SKU Lama (Tidak Aktif)')
                    ->description('Masukkan SKU yang sudah tidak digunakan lagi')
                    ->icon('heroicon-o-archive-box-x-mark')
                    ->columns(2)
                    ->schema([
                        TextInput::make('old_sku')
                            ->label('SKU Lama')
                            ->required()
                            ->maxLength(50)
                            ->placeholder('Contoh: 100262')
                            ->helperText('SKU yang sudah tidak aktif'),

                        TextInput::make('old_sku_description')
                            ->label('Nama Produk (Lama)')
                            ->maxLength(255)
                            ->placeholder('Nama produk dari SKU lama'),
                    ]),

                Section::make('SKU Baru (Pengganti)')
                    ->description('Masukkan SKU pengganti jika ada')
                    ->icon('heroicon-o-arrow-path')
                    ->columns(2)
                    ->schema([
                        TextInput::make('new_sku')
                            ->label('SKU Baru')
                            ->maxLength(50)
                            ->placeholder('Contoh: 101003')
                            ->helperText('SKU pengganti (kosongkan jika tidak ada)'),

                        TextInput::make('new_sku_description')
                            ->label('Nama Produk (Baru)')
                            ->maxLength(255)
                            ->placeholder('Nama produk dari SKU baru'),
                    ]),

                Section::make('Detail')
                    ->columns(2)
                    ->schema([
                        Select::make('business')
                            ->label('Unit Bisnis')
                            ->options([
                                'Heinz' => 'Heinz',
                                'Gain Yum' => 'Gain Yum',
                            ])
                            ->placeholder('Pilih unit bisnis (opsional)')
                            ->helperText('Kosongkan jika berlaku untuk semua bisnis'),

                        Select::make('status')
                            ->label('Status')
                            ->options(SkuReplacement::getStatusOptions())
                            ->default(SkuReplacement::STATUS_INACTIVE)
                            ->required(),

                        TextInput::make('reason')
                            ->label('Alasan Penggantian')
                            ->maxLength(255)
                            ->placeholder('Contoh: Reformulasi produk, Packaging baru')
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->helperText('Jika tidak aktif, SKU ini tidak akan dicek saat validasi'),
                    ]),

                Section::make('Catatan')
                    ->collapsed()
                    ->schema([
                        Textarea::make('notes')
                            ->label('Catatan Tambahan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
