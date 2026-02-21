<?php

namespace App\Filament\Resources\CustomerImports;

use App\Filament\Resources\CustomerImports\Pages\CreateCustomerImport;
use App\Filament\Resources\CustomerImports\Pages\EditCustomerImport;
use App\Filament\Resources\CustomerImports\Pages\ListCustomerImports;
use App\Filament\Resources\CustomerImports\Pages\ViewCustomerImport;
use App\Filament\Resources\CustomerImports\Pages\UploadCustomerImport;
use App\Filament\Resources\CustomerImports\Schemas\CustomerImportForm;
use App\Filament\Resources\CustomerImports\Schemas\CustomerImportInfolist;
use App\Filament\Resources\CustomerImports\Tables\CustomerImportsTable;
use App\Models\CustomerImport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CustomerImportResource extends Resource
{
    protected static ?string $model = CustomerImport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;

    protected static ?string $recordTitleAttribute = 'retailer_code';
    
    protected static ?string $navigationLabel = 'Customer Import';
    
    protected static ?string $modelLabel = 'Customer Import';
    
    protected static ?string $pluralModelLabel = 'Customer Imports';
    
    // protected static ?string $navigationGroup = 'Data Management';
    
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return CustomerImportForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CustomerImportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomerImportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getNavigationBadge(): ?string
    {
        $pendingCount = static::getModel()::whereIn('import_status', ['pending', 'validated'])->count();
        
        return $pendingCount > 0 ? (string) $pendingCount : null;
    }
    
    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomerImports::route('/'),
            'upload' => UploadCustomerImport::route('/upload'),
            'create' => CreateCustomerImport::route('/create'),
            'view' => ViewCustomerImport::route('/{record}'),
            'edit' => EditCustomerImport::route('/{record}/edit'),
        ];
    }
}
