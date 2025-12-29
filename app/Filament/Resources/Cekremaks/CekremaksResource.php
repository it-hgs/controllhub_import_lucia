<?php

namespace App\Filament\Resources\Cekremaks;

use App\Filament\Resources\Cekremaks\Pages\ListCekremaks;
use App\Filament\Resources\Cekremaks\Tables\CekremaksTable;
use App\Models\SalesInvoiceHead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CekremaksResource extends Resource
{
    // Gunakan SalesInvoiceHead sebagai model
    protected static ?string $model = SalesInvoiceHead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Cek Net Value';
    
    protected static ?string $modelLabel = 'Cek Net Value';
    
    protected static ?string $pluralModelLabel = 'Cek Net Value';

    protected static ?string $slug = 'cek-net-value';

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return CekremaksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCekremaks::route('/'),
        ];
    }

    // Disable create dan edit karena ini hanya untuk view/compare
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }
}
