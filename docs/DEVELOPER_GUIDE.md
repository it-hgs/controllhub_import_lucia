# DOME - Developer Guide

**Panduan Teknis untuk Developer**

**Versi:** 1.2  
**Tanggal:** 2026-01-26  
**Stack:** Laravel 12 + Filament 4 + SQL Server

---

## Changelog

| Versi | Tanggal | Update |
|-------|---------|--------|
| 1.2 | 2026-01-26 | SO Approval Module (single-level), AR/Gantungan query fix, SO Table grouping fix |
| 1.1 | 2026-01-23 | Added N+1 optimization pattern, Filament 4 Widget notes |
| 1.0 | 2026-01-22 | Initial documentation |

---

## Daftar Isi

1. [Tech Stack & Requirements](#1-tech-stack--requirements)
2. [Project Structure](#2-project-structure)
3. [Database Connections](#3-database-connections)
4. [Filament Architecture](#4-filament-architecture)
5. [Creating New Resource](#5-creating-new-resource)
6. [Creating Custom Page](#6-creating-custom-page)
7. [Working with SQL Server](#7-working-with-sql-server)
8. [Common Patterns](#8-common-patterns)
   - [8.6 N+1 Query Optimization](#86-n1-query-optimization-with-batch-loading-pattern)
9. [Testing](#9-testing)
10. [Deployment](#10-deployment)

---

## 1. Tech Stack & Requirements

### 1.1 Technology Stack

| Layer | Technology | Version |
|-------|------------|---------|
| Framework | Laravel | 12.x |
| Admin Panel | Filament | 4.x |
| PHP | PHP | 8.2+ |
| Database (Local) | MySQL | 8.0+ |
| Database (RCM) | SQL Server | 2019 |
| Frontend | Livewire | 3.x |
| CSS | Tailwind CSS | 3.x |

### 1.2 Local Development Requirements

```bash
# PHP Extensions
php -m | grep -E "pdo_mysql|pdo_sqlsrv|sqlsrv|mbstring|openssl|tokenizer|xml|ctype|json|bcmath"

# Required
- pdo_mysql      # MySQL connection
- pdo_sqlsrv     # SQL Server connection
- sqlsrv         # SQL Server driver
- mbstring
- openssl
- fileinfo
```

### 1.3 Environment Setup

```bash
# Clone repository
git clone [repo-url] dome
cd dome

# Install dependencies
composer install
npm install

# Copy environment
cp .env.example .env
php artisan key:generate

# Run migrations (MySQL only)
php artisan migrate

# Build assets
npm run build

# Start server
php artisan serve
```

---

## 2. Project Structure

### 2.1 Directory Overview

```
dome/
├── app/
│   ├── Filament/
│   │   ├── Pages/              # Custom pages (non-resource)
│   │   ├── Resources/          # CRUD Resources
│   │   │   ├── Retailers/      # Customer module
│   │   │   ├── SoHeads/        # Sales Order module
│   │   │   └── ...
│   │   └── Widgets/            # Dashboard widgets
│   ├── Models/
│   │   ├── SqlServer/          # Models for SQL Server
│   │   └── ...                 # Models for MySQL
│   ├── Services/               # Business logic services
│   └── Http/
│       └── Controllers/
├── config/
│   ├── database.php            # DB connections config
│   ├── filament.php            # Filament config
│   └── rcm.php                 # RCM-specific config
├── database/
│   ├── migrations/             # MySQL migrations only
│   └── seeders/
├── docs/                       # Documentation
├── resources/
│   └── views/
│       └── filament/           # Custom Filament views
└── routes/
    └── web.php
```

### 2.2 Naming Conventions

| Type | Convention | Example |
|------|------------|---------|
| Resource | `{Model}Resource.php` | `RetailerResource.php` |
| Table | `{Models}Table.php` | `RetailersTable.php` |
| Page | `{Action}{Model}.php` | `ListRetailers.php` |
| Widget | `{Name}Widget.php` | `RetailerStatsWidget.php` |
| Model (MySQL) | `{Name}.php` | `SoHead.php` |
| Model (SQL Server) | `SqlServer/{Name}.php` | `SqlServer/Retailer.php` |

---

## 3. Database Connections

### 3.1 Configuration

DOME uses 2 database connections:

```php
// config/database.php

'connections' => [
    // Local MySQL - DOME data
    'mysql' => [
        'driver' => 'mysql',
        'host' => env('DB_HOST', '127.0.0.1'),
        'database' => env('DB_DATABASE', 'dome'),
        // ...
    ],
    
    // SQL Server - RCM data (READ-MOSTLY)
    'sqlsrv_tgu' => [
        'driver' => 'sqlsrv',
        'host' => env('DB_SQLSRV_HOST'),
        'database' => env('DB_SQLSRV_DATABASE'),
        'username' => env('DB_SQLSRV_USERNAME'),
        'password' => env('DB_SQLSRV_PASSWORD'),
        // ...
    ],
],
```

### 3.2 Environment Variables

```env
# MySQL (DOME local)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dome
DB_USERNAME=root
DB_PASSWORD=

# SQL Server (RCM)
DB_SQLSRV_HOST=192.168.x.x
DB_SQLSRV_PORT=1433
DB_SQLSRV_DATABASE=rcm_db
DB_SQLSRV_USERNAME=sa
DB_SQLSRV_PASSWORD=secret
```

### 3.3 Model Connection

```php
// MySQL model (default)
class SoHead extends Model
{
    // Uses default 'mysql' connection
    protected $table = 'so_heads';
}

// SQL Server model
class Retailer extends Model
{
    protected $connection = 'sqlsrv_tgu';  // Explicit connection
    protected $table = 'tgu_ms_retailer';
    public $timestamps = false;            // SQL Server tables don't have timestamps
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
}
```

### 3.4 Raw Query with Connection

```php
use Illuminate\Support\Facades\DB;

// MySQL
$data = DB::table('so_heads')->get();

// SQL Server
$data = DB::connection('sqlsrv_tgu')
    ->table('tgu_ms_retailer')
    ->where('code', $code)
    ->first();

// Raw SQL for complex queries
$results = DB::connection('sqlsrv_tgu')->select("
    SELECT 
        r.code,
        r.business_name,
        SUM(i.inv_value - ISNULL(i.inv_valuepay, 0)) as outstanding
    FROM tgu_ms_retailer r
    LEFT JOIN tgu_tr_invoice_d i ON r.code = i.inv_retailer_code
    WHERE i.inv_statuspay = '01'
    GROUP BY r.code, r.business_name
");
```

---

## 4. Filament Architecture

### 4.1 Resource Structure

```
app/Filament/Resources/Retailers/
├── RetailerResource.php          # Main resource definition
├── Pages/
│   ├── ListRetailers.php         # Index page
│   ├── ViewRetailer.php          # Show page
│   ├── CreateRetailer.php        # Create page (optional)
│   └── EditRetailer.php          # Edit page (optional)
├── Tables/
│   └── RetailersTable.php        # Table columns & filters
├── Schemas/
│   ├── RetailerForm.php          # Form schema (optional)
│   └── RetailerInfolist.php      # View schema
└── Widgets/
    ├── RetailerStatsWidget.php   # Stats widget
    └── RetailerInvoicesWidget.php # Table widget
```

### 4.2 Resource Registration

Resources are auto-discovered. To customize:

```php
// app/Providers/Filament/AdminPanelProvider.php

public function panel(Panel $panel): Panel
{
    return $panel
        ->discoverResources(
            in: app_path('Filament/Resources'),
            for: 'App\\Filament\\Resources'
        )
        ->discoverPages(
            in: app_path('Filament/Pages'),
            for: 'App\\Filament\\Pages'
        );
}
```

### 4.3 Navigation Groups

```php
// In Resource class
protected static string|UnitEnum|null $navigationGroup = 'Master Data';
protected static ?int $navigationSort = 1;
```

---

## 5. Creating New Resource

### 5.1 Basic Resource (MySQL)

```bash
# Generate resource
php artisan make:filament-resource Product --generate
```

### 5.2 SQL Server Resource (Manual)

For SQL Server, create manually:

**Step 1: Create Model**

```php
// app/Models/SqlServer/Product.php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'tgu_ms_product';
    public $timestamps = false;
    protected $primaryKey = 'product_code';
    public $incrementing = false;
    protected $keyType = 'string';
    
    protected $fillable = ['product_code', 'product_name', 'price'];
}
```

**Step 2: Create Resource**

```php
// app/Filament/Resources/Products/ProductResource.php

namespace App\Filament\Resources\Products;

use App\Models\SqlServer\Product;
use Filament\Resources\Resource;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Master Data';
    
    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'view' => Pages\ViewProduct::route('/{record}'),
        ];
    }
}
```

**Step 3: Create Table**

```php
// app/Filament/Resources/Products/Tables/ProductsTable.php

namespace App\Filament\Resources\Products\Tables;

use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product_name')
                    ->searchable(),
                TextColumn::make('price')
                    ->money('IDR'),
            ])
            ->filters([
                // Add filters
            ]);
    }
}
```

**Step 4: Create Pages**

```php
// app/Filament/Resources/Products/Pages/ListProducts.php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;
}
```

---

## 6. Creating Custom Page

### 6.1 Standalone Page (Non-Resource)

```php
// app/Filament/Pages/ArDashboard.php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class ArDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Finance';
    protected static ?string $title = 'AR Dashboard';
    protected static string $view = 'filament.pages.ar-dashboard';
    
    public function getHeaderWidgets(): array
    {
        return [
            Widgets\ArSummaryWidget::class,
            Widgets\ArChartWidget::class,
        ];
    }
}
```

### 6.2 Page with Custom View

```blade
{{-- resources/views/filament/pages/ar-dashboard.blade.php --}}

<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Custom content --}}
    </div>
</x-filament-panels::page>
```

---

## 7. Working with SQL Server

### 7.1 Common Issues

**Column names with special characters:**
```php
// Use brackets for column names with dash/space
->where('[company_principal_xref-code]', 'LIKE', '%heinz%')
```

**ISNULL instead of IFNULL:**
```sql
-- MySQL
IFNULL(column, 0)

-- SQL Server
ISNULL(column, 0)
```

**TOP instead of LIMIT:**
```sql
-- MySQL
SELECT * FROM table LIMIT 10

-- SQL Server
SELECT TOP 10 * FROM table
```

### 7.2 Query Builder Tips

```php
// Use selectRaw for SQL Server functions
$query->selectRaw('SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as outstanding');

// Use whereRaw for complex conditions
$query->whereRaw("ISNUMERIC(sales_attribute) = 1 AND CAST(sales_attribute AS INT) > 0");

// Pagination still works
$results = $query->paginate(25);
```

### 7.3 Performance Tips

```php
// Always select specific columns
$query->select(['code', 'business_name', 'city']);

// Use indexes in WHERE clause
$query->where('code', $code);  // code is indexed

// Avoid SELECT * on large tables
// BAD
DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d')->get();

// GOOD
DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_d')
    ->select(['inv_code', 'inv_number', 'inv_value'])
    ->where('inv_retailer_code', $code)
    ->get();
```

---

## 8. Common Patterns

### 8.1 Stats Widget

```php
namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MyStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $data = DB::connection('sqlsrv_tgu')->selectOne("...");
        
        return [
            Stat::make('Total', number_format($data->total))
                ->description('Some description')
                ->icon('heroicon-o-users')
                ->color('primary'),
        ];
    }
}
```

### 8.2 Table Widget

**⚠️ PENTING: Filament 4 TableWidget requires Eloquent Builder**

TableWidget di Filament 4 **hanya** mendukung Eloquent Builder, TIDAK bisa menggunakan DB Query Builder.
Jika perlu menampilkan data dari SQL Server (tanpa Model), gunakan Widget biasa dengan custom Blade view.

```php
// ❌ TIDAK BISA di Filament 4
use Filament\Widgets\TableWidget;

class MyTableWidget extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            // ERROR: DB Query Builder tidak didukung!
            ->query(fn () => DB::connection('sqlsrv_tgu')->table('table'));
    }
}
```

**✅ Solusi: Regular Widget dengan Computed Property**
```php
namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Livewire\Attributes\Computed;

class TopCustomersWidget extends Widget
{
    protected static string $view = 'filament.widgets.top-customers';
    
    #[Computed]
    public function customers()
    {
        return DB::connection('sqlsrv_tgu')
            ->table('tgu_ms_retailer')
            ->select(['code', 'business_name'])
            ->limit(10)
            ->get();
    }
}
```

```blade
{{-- resources/views/filament/widgets/top-customers.blade.php --}}
<x-filament-widgets::widget>
    <x-filament::section>
        <table class="w-full">
            @foreach($this->customers as $customer)
            <tr>
                <td>{{ $customer->code }}</td>
                <td>{{ $customer->business_name }}</td>
            </tr>
            @endforeach
        </table>
    </x-filament::section>
</x-filament-widgets::widget>
```

**Jika masih ingin TableWidget (dengan Eloquent):**
```php
namespace App\Filament\Widgets;

use Filament\Widgets\TableWidget;
use Filament\Tables\Table;

class MyTableWidget extends TableWidget
{
    public function table(Table $table): Table
    {
        // ✅ OK - menggunakan Eloquent Model
        return $table
            ->query(fn () => Model::query()->limit(10))
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}
```

### 8.3 Action with Confirmation

```php
use Filament\Tables\Actions\Action;

Action::make('delete')
    ->requiresConfirmation()
    ->modalHeading('Delete item?')
    ->modalDescription('Are you sure?')
    ->action(fn ($record) => $record->delete())
```

### 8.4 Custom Filter

```php
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

Filter::make('has_coordinates')
    ->query(fn (Builder $query): Builder => $query
        ->whereNotNull('latitude')
        ->where('latitude', '!=', ''))
    ->toggle()
```

### 8.5 Model Accessor & Scope

```php
class Retailer extends Model
{
    // Accessor - computed attribute
    public function getFullAddressAttribute(): string
    {
        return implode(', ', array_filter([
            $this->address_line1,
            $this->city,
        ]));
    }
    
    // Scope - reusable query
    public function scopeWithCoordinates($query)
    {
        return $query
            ->whereNotNull('latitude')
            ->where('latitude', '!=', '');
    }
}

// Usage
$retailer->full_address;
Retailer::withCoordinates()->get();
```

### 8.6 N+1 Query Optimization with Batch Loading (Pattern)

Ketika menampilkan data di Filament Table yang memerlukan data dari tabel lain (misal: SQL Server), 
hindari query per-row. Gunakan batch loading dengan static cache.

**Problem: N+1 Query**
```php
// ❌ BAD - Query per row
TextColumn::make('gantungan')
    ->state(function ($record) {
        // Query 1 for each row! If 100 rows = 100 queries
        return DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_d')
            ->where('inv_retailer_code', $record->retailer_code)
            ->sum('inv_value');
    });
```

**Solution: Batch Loading with Static Cache**
```php
class SoHeadsTable
{
    // Static caches
    protected static array $retailerCache = [];
    protected static array $arCache = [];
    protected static array $creditLimitCache = [];
    
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                // Get all retailer codes that will be displayed
                $retailerCodes = (clone $query)
                    ->reorder()  // Clear ORDER BY for DISTINCT
                    ->distinct()
                    ->pluck('retailer_code')
                    ->filter()
                    ->unique()
                    ->values();
                
                // Batch load all data at once (3 queries instead of N*3)
                self::loadRetailerData($retailerCodes);
                self::loadArData($retailerCodes);
                self::loadCreditLimitData($retailerCodes);
                
                return $query;
            })
            ->columns([
                TextColumn::make('gantungan')
                    ->state(fn ($record) => self::$arCache[$record->retailer_code] ?? 0),
            ]);
    }
    
    protected static function loadArData($retailerCodes)
    {
        if (empty($retailerCodes)) return;
        
        $results = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_d')
            ->whereIn('inv_retailer_code', $retailerCodes)
            ->where('inv_statuspay', '01')
            ->groupBy('inv_retailer_code')
            ->selectRaw('inv_retailer_code, SUM(inv_value - ISNULL(inv_valuepay, 0)) as hutang')
            ->get();
            
        foreach ($results as $row) {
            self::$arCache[$row->inv_retailer_code] = $row->hutang;
        }
    }
}
```

**Hasil:**
- Sebelum: N rows × 3 queries = 300 queries (100 rows)
- Sesudah: 3 queries total (load all data once)

**Implementation Reference:** Lihat `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`

---

## 9. Testing

### 9.1 Running Tests

```bash
# Run all tests
php artisan test

# Run specific test
php artisan test --filter=RetailerTest

# With coverage
php artisan test --coverage
```

### 9.2 Test Database

```php
// tests/TestCase.php
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;  // Reset MySQL after each test
}
```

### 9.3 Mocking SQL Server

```php
// For SQL Server, mock the connection
public function test_retailer_list()
{
    DB::shouldReceive('connection')
        ->with('sqlsrv_tgu')
        ->andReturn($mockConnection);
}
```

---

## 10. Deployment

### 10.1 Production Checklist

```bash
# Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:cache-components

# Build assets
npm run build

# Run migrations
php artisan migrate --force
```

### 10.2 Environment

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dome.domain.com

# Caching
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
```

### 10.3 Server Requirements

- PHP 8.2+ with required extensions
- SQL Server ODBC Driver 17+
- MySQL 8.0+
- Redis (recommended)
- Nginx/Apache
- SSL Certificate

---

## Appendix

### A. Useful Commands

```bash
# Clear all caches
php artisan optimize:clear

# Generate IDE helper
php artisan ide-helper:generate
php artisan ide-helper:models

# List routes
php artisan route:list --name=retailers

# Tinker (REPL)
php artisan tinker
```

### B. Debugging

```php
// Log to file
\Log::info('Debug', ['data' => $data]);

// Dump and die
dd($variable);

// Dump without die
dump($variable);

// Query log
DB::enableQueryLog();
// ... queries ...
dd(DB::getQueryLog());
```

### C. Key Files Reference

| Purpose | File |
|---------|------|
| Routes | `routes/web.php` |
| Database config | `config/database.php` |
| Filament config | `config/filament.php` |
| Admin panel | `app/Providers/Filament/AdminPanelProvider.php` |
| Auth config | `config/auth.php` |

---

*Last updated: 2026-01-22*
