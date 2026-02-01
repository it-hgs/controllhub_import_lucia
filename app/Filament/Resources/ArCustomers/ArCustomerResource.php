<?php

namespace App\Filament\Resources\ArCustomers;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use UnitEnum;

/**
 * @deprecated This resource is disabled. Use ArCustomerList Page instead.
 * Kept for reference but hidden from navigation.
 */
class ArCustomerResource extends Resource
{
    // DISABLED - Use ArCustomerList Page instead
    // This resource doesn't work because Filament 4 requires Eloquent Builder
    protected static bool $shouldRegisterNavigation = false;
    
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;
    protected static ?string $navigationLabel = 'AR per Customer (OLD)';
    protected static string|UnitEnum|null $navigationGroup = 'Finance';
    protected static ?int $navigationSort = 99;
    protected static ?string $modelLabel = 'AR Customer';
    protected static ?string $pluralModelLabel = 'AR Customers';
    protected static ?string $slug = 'ar-customers-old';

    public static function table(Table $table): Table
    {
        return $table
            ->query(fn () => static::getQuery())
            ->columns([
                TextColumn::make('inv_retailer_code')
                    ->label('Retailer Code')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                    
                TextColumn::make('business_name')
                    ->label('Nama Toko')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->business_name),
                    
                TextColumn::make('tipe_toko')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Credit' => 'danger',
                        'Cash' => 'success',
                        'CASH/ TRANSFER' => 'info',
                        default => 'gray',
                    }),
                    
                TextColumn::make('invoice_count')
                    ->label('Invoices')
                    ->alignCenter()
                    ->sortable(),
                    
                TextColumn::make('outstanding')
                    ->label('Outstanding')
                    ->money('IDR')
                    ->sortable()
                    ->color('danger')
                    ->weight('bold'),
                    
                TextColumn::make('credit_limit')
                    ->label('Credit Limit')
                    ->money('IDR'),
                    
                TextColumn::make('sisa_limit')
                    ->label('Sisa Limit')
                    ->money('IDR')
                    ->color(fn ($state) => $state < 0 ? 'danger' : 'success'),
                    
                TextColumn::make('driver_payments')
                    ->label('Driver Pay')
                    ->alignCenter()
                    ->badge()
                    ->color('success'),
                    
                TextColumn::make('sales_payments')
                    ->label('Sales Pay')
                    ->alignCenter()
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                SelectFilter::make('tipe_toko')
                    ->label('Tipe Toko')
                    ->options([
                        'Credit' => 'Credit',
                        'Cash' => 'Cash',
                        'CASH/ TRANSFER' => 'Cash/Transfer',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $q, $value): Builder => $q->having('tipe_toko', $value),
                        );
                    }),
            ])
            ->actions([
                Action::make('view_detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->url(fn ($record) => ArCustomerResource::getUrl('view', ['record' => $record->inv_retailer_code])),
            ])
            ->defaultSort('outstanding', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    public static function getQuery(): Builder
    {
        // Check if credit_limit column exists
        static $hasCreditLimit = null;
        
        if ($hasCreditLimit === null) {
            try {
                $result = DB::connection('sqlsrv_tgu')->selectOne("
                    SELECT COUNT(*) as cnt 
                    FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_NAME = 'tgu_ms_retailer' 
                    AND COLUMN_NAME = 'credit_limit'
                ");
                $hasCreditLimit = ($result->cnt ?? 0) > 0;
            } catch (\Throwable $e) {
                $hasCreditLimit = false;
            }
        }
        
        $selectColumns = [
            'inv.inv_retailer_code',
            'r.business_name',
            DB::raw("ISNULL(r.sales_attribute, 'Unknown') as tipe_toko"),
            DB::raw('COUNT(*) as invoice_count'),
            DB::raw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as outstanding'),
            DB::raw("(SELECT COUNT(*) FROM tgu_tr_invsales_pay_d p WHERE p.inv_retailer_code = inv.inv_retailer_code AND p.invsales_from = 'Driver') as driver_payments"),
            DB::raw("(SELECT COUNT(*) FROM tgu_tr_invsales_pay_d p WHERE p.inv_retailer_code = inv.inv_retailer_code AND p.invsales_from = 'Sales') as sales_payments"),
        ];
        
        $groupByColumns = ['inv.inv_retailer_code', 'r.business_name', 'r.sales_attribute'];
        
        if ($hasCreditLimit) {
            $selectColumns[] = 'r.credit_limit';
            $selectColumns[] = DB::raw('ISNULL(r.credit_limit, 0) - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as sisa_limit');
            $groupByColumns[] = 'r.credit_limit';
        } else {
            $selectColumns[] = DB::raw('0 as credit_limit');
            $selectColumns[] = DB::raw('0 - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as sisa_limit');
        }
        
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d as inv')
            ->leftJoin('tgu_ms_retailer as r', 'inv.inv_retailer_code', '=', 'r.code')
            ->select($selectColumns)
            ->where('inv.inv_statuspay', '01')
            ->groupBy($groupByColumns);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArCustomers::route('/'),
            'view' => Pages\ViewArCustomer::route('/{record}'),
        ];
    }
}
