<?php

namespace App\Filament\Resources\SoApprovals;

use App\Filament\Resources\SoApprovals\Pages\CreateSoApproval;
use App\Filament\Resources\SoApprovals\Pages\EditSoApproval;
use App\Filament\Resources\SoApprovals\Pages\ListSoApprovals;
use App\Filament\Resources\SoApprovals\Pages\ViewSoApproval;
use App\Filament\Resources\SoApprovals\Schemas\SoApprovalForm;
use App\Filament\Resources\SoApprovals\Schemas\SoApprovalInfolist;
use App\Filament\Resources\SoApprovals\Tables\SoApprovalsTable;
use App\Models\SoApproval;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SoApprovalResource extends Resource
{
    protected static ?string $model = SoApproval::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $recordTitleAttribute = 'approval_code';

    protected static ?string $navigationLabel = 'SO Approvals';
    protected static ?string $pluralLabel = 'SO Approvals';
    protected static ?string $modelLabel = 'SO Approval';
    protected static string|\UnitEnum|null $navigationGroup = 'Sales Approval';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return SoApprovalForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SoApprovalInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SoApprovalsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSoApprovals::route('/'),
            // 'create' => CreateSoApproval::route('/create'),
            'view' => ViewSoApproval::route('/{record}'),
            // 'edit' => EditSoApproval::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
