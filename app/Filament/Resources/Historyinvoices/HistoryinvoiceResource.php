<?php

namespace App\Filament\Resources\Historyinvoices;

use App\Filament\Resources\Historyinvoices\Pages\ListHistoryinvoices;
use App\Filament\Resources\Historyinvoices\Pages\ViewHistoryinvoice;
use App\Filament\Resources\Historyinvoices\Schemas\HistoryinvoiceInfolist;
use App\Filament\Resources\Historyinvoices\Tables\HistoryinvoicesTable;
use App\Models\SalesInvoiceHead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class HistoryinvoiceResource extends Resource
{
    protected static ?string $model = SalesInvoiceHead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;
    protected static string | UnitEnum | null $navigationGroup = 'History';

    protected static ?string $navigationLabel = 'History Invoice Sales Invoice';

    protected static ?string $modelLabel = 'History Invoice Sales Invoice';

    protected static ?string $pluralModelLabel = 'History Invoices Sales Invoice';

    protected static ?string $slug = 'history-invoices';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->where('upload_status', 'sent');

        // Admin can see all history, regular users only see their own
        if (!Auth::user()?->hasRole('Admin')) {
            $query->where('user_id', Auth::id());
        }

        return $query;
    }

    public static function infolist(Schema $schema): Schema
    {
        return HistoryinvoiceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HistoryinvoicesTable::configure($table);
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
            'index' => ListHistoryinvoices::route('/'),
            'view' => ViewHistoryinvoice::route('/{record}'),
        ];
    }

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
