<?php

namespace Database\Seeders;

use App\Models\DocDomeTable;
use App\Models\DocDomeWorkflow;
use App\Models\DocDomeForm;
use App\Models\DocDomeConcept;
use App\Models\DocDomeErd;
use Illuminate\Database\Seeder;

class DocDomeSeeder extends Seeder
{
    public function run(): void
    {
        // =====================================================
        // ERD DOCUMENTATION
        // =====================================================

        DocDomeErd::updateOrCreate(
            ['slug' => 'full-database-erd'],
            [
                'title' => 'DOME Full Database ERD',
                'scope' => 'full',
                'description' => 'Complete Entity Relationship Diagram for DOME system including all connections (MySQL local, SQL Server RCM, MySQL HR)',
                'entities' => [
                    // MySQL Local (Staging)
                    ['table' => 'users', 'alias' => 'Users', 'connection' => 'mysql', 'key_columns' => ['id', 'email', 'name']],
                    ['table' => 'sales_invoice_heads', 'alias' => 'Invoice Header', 'connection' => 'mysql', 'key_columns' => ['id', 'invoice_number', 'user_id', 'retailer_code']],
                    ['table' => 'sales_invoice_details', 'alias' => 'Invoice Detail', 'connection' => 'mysql', 'key_columns' => ['id', 'invoice_number', 'distributor_stock_keeping_unit']],
                    ['table' => 'so_heads', 'alias' => 'Sales Order', 'connection' => 'mysql', 'key_columns' => ['id', 'so_number', 'user_id', 'principal_stock_keeping_unit']],
                    ['table' => 'activity_log', 'alias' => 'Activity Log', 'connection' => 'mysql', 'key_columns' => ['id', 'causer_id', 'subject_type']],
                    ['table' => 'chat_groups', 'alias' => 'Chat Group', 'connection' => 'mysql', 'key_columns' => ['id', 'created_by']],
                    ['table' => 'chat_messages', 'alias' => 'Chat Message', 'connection' => 'mysql', 'key_columns' => ['id', 'chat_group_id', 'user_id']],
                    
                    // SQL Server (RCM)
                    ['table' => 'tgu_ms_retailer', 'alias' => 'Retailer Master', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['code', 'sales_attribute']],
                    ['table' => 'TGU_tr_inv_draft_main_h', 'alias' => 'RCM Invoice Header', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['inv_imp_code']],
                    ['table' => 'TGU_tr_inv_draft_main_d', 'alias' => 'RCM Invoice Detail', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['inv_imp_code', 'inv_imp_line']],
                    ['table' => 'ProductBusiness', 'alias' => 'Product Master', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['prod_code', 'unit_bisnis']],
                    ['table' => 'MutasiRak', 'alias' => 'Stock Rak', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['prod_code', 'unit_bisnis', 'qty']],
                    
                    // MySQL HR
                    ['table' => 'ms_cabang', 'alias' => 'Branch Master', 'connection' => 'mysql_hr', 'key_columns' => ['cab_code', 'cab_desc']],
                ],
                'relationships' => [
                    // User relationships
                    ['from_table' => 'users', 'from_column' => 'id', 'to_table' => 'sales_invoice_heads', 'to_column' => 'user_id', 'type' => 'one_to_many', 'description' => 'User owns invoices'],
                    ['from_table' => 'users', 'from_column' => 'id', 'to_table' => 'so_heads', 'to_column' => 'user_id', 'type' => 'one_to_many', 'description' => 'User owns SOs'],
                    ['from_table' => 'users', 'from_column' => 'id', 'to_table' => 'activity_log', 'to_column' => 'causer_id', 'type' => 'one_to_many', 'description' => 'User activity logged'],
                    ['from_table' => 'users', 'from_column' => 'id', 'to_table' => 'chat_groups', 'to_column' => 'created_by', 'type' => 'one_to_many', 'description' => 'User creates groups'],
                    ['from_table' => 'users', 'from_column' => 'id', 'to_table' => 'chat_messages', 'to_column' => 'user_id', 'type' => 'one_to_many', 'description' => 'User sends messages'],
                    
                    // Invoice relationships
                    ['from_table' => 'sales_invoice_heads', 'from_column' => 'invoice_number', 'to_table' => 'sales_invoice_details', 'to_column' => 'invoice_number', 'type' => 'one_to_many', 'description' => 'Invoice has details'],
                    
                    // Chat relationships
                    ['from_table' => 'chat_groups', 'from_column' => 'id', 'to_table' => 'chat_messages', 'to_column' => 'chat_group_id', 'type' => 'one_to_many', 'description' => 'Group has messages'],
                    
                    // Cross-database lookups (validation)
                    ['from_table' => 'sales_invoice_heads', 'from_column' => 'retailer_code', 'to_table' => 'tgu_ms_retailer', 'to_column' => 'code', 'type' => 'many_to_one', 'description' => 'Validate retailer'],
                    ['from_table' => 'so_heads', 'from_column' => 'retailer_code', 'to_table' => 'tgu_ms_retailer', 'to_column' => 'code', 'type' => 'many_to_one', 'description' => 'Validate retailer'],
                    ['from_table' => 'so_heads', 'from_column' => 'principal_stock_keeping_unit', 'to_table' => 'ProductBusiness', 'to_column' => 'prod_code', 'type' => 'many_to_one', 'description' => 'Validate SKU'],
                    ['from_table' => 'so_heads', 'from_column' => 'principal_stock_keeping_unit', 'to_table' => 'MutasiRak', 'to_column' => 'prod_code', 'type' => 'many_to_one', 'description' => 'Check stock'],
                    
                    // Branch lookup
                    ['from_table' => 'sales_invoice_heads', 'from_column' => 'site_code', 'to_table' => 'ms_cabang', 'to_column' => 'cab_code', 'type' => 'many_to_one', 'description' => 'Get branch info'],
                ],
                'mermaid' => <<<'MERMAID'
erDiagram
    %% MySQL Local (Staging)
    users ||--o{ sales_invoice_heads : "owns"
    users ||--o{ so_heads : "owns"
    users ||--o{ activity_log : "causes"
    users ||--o{ chat_groups : "creates"
    users ||--o{ chat_messages : "sends"
    
    sales_invoice_heads ||--o{ sales_invoice_details : "has"
    chat_groups ||--o{ chat_messages : "contains"
    
    %% Cross-database (validation/lookup)
    sales_invoice_heads }o--|| tgu_ms_retailer : "validates"
    so_heads }o--|| tgu_ms_retailer : "validates"
    so_heads }o--|| ProductBusiness : "validates SKU"
    so_heads }o--|| MutasiRak : "checks stock"
    sales_invoice_heads }o--|| ms_cabang : "gets branch"
    
    %% Entities
    users {
        bigint id PK
        string email UK
        string name
    }
    
    sales_invoice_heads {
        bigint id PK
        string invoice_number UK
        bigint user_id FK
        string retailer_code
        string site_code
        enum upload_status
    }
    
    sales_invoice_details {
        bigint id PK
        string invoice_number FK
        string distributor_stock_keeping_unit
        decimal net_value
    }
    
    so_heads {
        bigint id PK
        string so_number
        bigint user_id FK
        string retailer_code
        string principal_stock_keeping_unit
        int stock_heinz
        int stock_heinz_project
    }
    
    tgu_ms_retailer {
        string code PK
        string sales_attribute
    }
    
    ProductBusiness {
        string prod_code PK
        string unit_bisnis
    }
    
    MutasiRak {
        string prod_code
        string unit_bisnis
        int qty
    }
    
    ms_cabang {
        string cab_code PK
        string cab_desc
    }
MERMAID,
                'dbml' => <<<'DBML'
// DOME Database Schema (DBML)
// Generated for documentation purposes

// ==========================================
// MySQL Local (Staging Database)
// ==========================================

Table users {
  id bigint [pk, increment]
  name varchar(255)
  email varchar(255) [unique]
  password varchar(255)
  created_at timestamp
  updated_at timestamp
}

Table sales_invoice_heads {
  id bigint [pk, increment]
  user_id bigint [ref: > users.id]
  invoice_number varchar(100) [unique]
  site_code varchar(50)
  retailer_code varchar(100)
  retailer_name varchar(255)
  terms varchar(100)
  upload_status enum('pending','sent','failed') [default: 'pending']
  is_retailer_valid boolean
  is_terms_valid boolean
  is_invoice_unique boolean
  import_batch varchar(50)
  created_at timestamp
  updated_at timestamp
  deleted_at timestamp
  
  indexes {
    (invoice_number, user_id) [unique]
    site_code
    retailer_code
    upload_status
  }
}

Table sales_invoice_details {
  id bigint [pk, increment]
  invoice_number varchar(100) [ref: > sales_invoice_heads.invoice_number]
  site_code varchar(50)
  distributor_stock_keeping_unit varchar(100)
  unit_quantity decimal(18,2)
  unit_price decimal(18,2)
  net_value decimal(18,2)
  created_at timestamp
  updated_at timestamp
  deleted_at timestamp
}

Table so_heads {
  id bigint [pk, increment]
  user_id bigint [ref: > users.id]
  so_number varchar(100)
  retailer_code varchar(100)
  business_name varchar(255)
  principal_stock_keeping_unit varchar(100)
  order_quantity int
  stock_heinz int
  stock_heinz_project int
  preferred_unit_bisnis varchar(50)
  upload_status enum('pending','sent','failed') [default: 'pending']
  is_retailer_valid boolean
  is_sku_valid boolean
  created_at timestamp
  updated_at timestamp
  deleted_at timestamp
  
  indexes {
    (so_number, user_id, principal_stock_keeping_unit) [unique]
  }
}

// ==========================================
// SQL Server (RCM - sqlsrv_tgu)
// ==========================================

Table tgu_ms_retailer {
  code varchar(100) [pk]
  sales_attribute varchar(50)
  latitude decimal
  longitude decimal
  
  Note: 'External SQL Server - Retailer Master'
}

Table ProductBusiness {
  prod_code varchar(100) [pk]
  unit_bisnis varchar(50)
  prod_desc varchar(255)
  
  Note: 'External SQL Server - Product Master'
}

Table MutasiRak {
  prod_code varchar(100)
  unit_bisnis varchar(50)
  gudang_code varchar(50)
  qty int
  
  Note: 'External SQL Server - Stock per Rak'
}

// ==========================================
// MySQL HR (mysql_hr)
// ==========================================

Table ms_cabang {
  cab_code varchar(50) [pk]
  cab_desc varchar(255)
  
  Note: 'External MySQL HR - Branch Master'
}

// ==========================================
// Cross-Database References (Validation Only)
// ==========================================

Ref: sales_invoice_heads.retailer_code - tgu_ms_retailer.code
Ref: sales_invoice_heads.site_code - ms_cabang.cab_code
Ref: so_heads.retailer_code - tgu_ms_retailer.code
Ref: so_heads.principal_stock_keeping_unit - ProductBusiness.prod_code
DBML,
                'notes' => <<<'MD'
## Database Connections

| Connection | Type | Purpose |
|------------|------|---------|
| `mysql` | MySQL | Local staging, users, logs, chat |
| `sqlsrv_tgu` | SQL Server | Production RCM data (read/write) |
| `mysql_hr` | MySQL | HR system (read-only lookup) |

## Important Notes

1. **Cross-database joins not possible** - Must use application-level lookups
2. **Soft deletes** on staging tables (sales_invoice_heads, sales_invoice_details, so_heads)
3. **Multi-tenant** - Most tables have user_id for data isolation
4. **Composite unique keys** - invoice_number+user_id, so_number+user_id+sku

## Sync Flow

```
MySQL (Staging) → Validation → SQL Server (RCM)
      ↑                              
      └── Import from CSV/Excel
```
MD,
            ]
        );

        DocDomeErd::updateOrCreate(
            ['slug' => 'invoice-module-erd'],
            [
                'title' => 'Invoice Module ERD',
                'scope' => 'module',
                'description' => 'ERD for Sales Invoice import and sync module',
                'entities' => [
                    ['table' => 'users', 'alias' => 'Users', 'connection' => 'mysql', 'key_columns' => ['id']],
                    ['table' => 'sales_invoice_heads', 'alias' => 'Invoice Header', 'connection' => 'mysql', 'key_columns' => ['id', 'invoice_number']],
                    ['table' => 'sales_invoice_details', 'alias' => 'Invoice Detail', 'connection' => 'mysql', 'key_columns' => ['id', 'invoice_number']],
                    ['table' => 'tgu_ms_retailer', 'alias' => 'Retailer', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['code']],
                    ['table' => 'TGU_tr_inv_draft_main_h', 'alias' => 'RCM Header', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['inv_imp_code']],
                    ['table' => 'TGU_tr_inv_draft_main_d', 'alias' => 'RCM Detail', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['inv_imp_code']],
                ],
                'relationships' => [
                    ['from_table' => 'users', 'from_column' => 'id', 'to_table' => 'sales_invoice_heads', 'to_column' => 'user_id', 'type' => 'one_to_many', 'description' => 'User imports invoices'],
                    ['from_table' => 'sales_invoice_heads', 'from_column' => 'invoice_number', 'to_table' => 'sales_invoice_details', 'to_column' => 'invoice_number', 'type' => 'one_to_many', 'description' => 'Header has details'],
                    ['from_table' => 'sales_invoice_heads', 'from_column' => 'retailer_code', 'to_table' => 'tgu_ms_retailer', 'to_column' => 'code', 'type' => 'many_to_one', 'description' => 'Validate retailer'],
                    ['from_table' => 'sales_invoice_heads', 'from_column' => 'invoice_number', 'to_table' => 'TGU_tr_inv_draft_main_h', 'to_column' => 'inv_imp_code', 'type' => 'one_to_one', 'description' => 'Syncs to RCM'],
                    ['from_table' => 'sales_invoice_details', 'from_column' => 'invoice_number', 'to_table' => 'TGU_tr_inv_draft_main_d', 'to_column' => 'inv_imp_code', 'type' => 'one_to_many', 'description' => 'Details sync to RCM'],
                ],
                'mermaid' => <<<'MERMAID'
erDiagram
    users ||--o{ sales_invoice_heads : "imports"
    sales_invoice_heads ||--o{ sales_invoice_details : "has"
    sales_invoice_heads }o--|| tgu_ms_retailer : "validates"
    sales_invoice_heads ||--|| TGU_tr_inv_draft_main_h : "syncs to"
    sales_invoice_details ||--o{ TGU_tr_inv_draft_main_d : "syncs to"
    
    users {
        bigint id PK
        string email
    }
    
    sales_invoice_heads {
        bigint id PK
        string invoice_number UK
        bigint user_id FK
        string retailer_code
        enum upload_status
    }
    
    sales_invoice_details {
        bigint id PK
        string invoice_number FK
        string sku
        decimal net_value
    }
    
    tgu_ms_retailer {
        string code PK
        string sales_attribute
    }
    
    TGU_tr_inv_draft_main_h {
        string inv_imp_code PK
    }
    
    TGU_tr_inv_draft_main_d {
        string inv_imp_code FK
        int inv_imp_line
    }
MERMAID,
                'notes' => <<<'MD'
## Invoice Sync Flow

1. User imports CSV → `sales_invoice_heads` + `sales_invoice_details`
2. Validation checks `tgu_ms_retailer` for retailer_code
3. On sync: Insert to `TGU_tr_inv_draft_main_h` and `TGU_tr_inv_draft_main_d`
4. Update `upload_status` to 'sent'

## Key Points

- **Soft delete** enabled on staging tables
- **Strict insert** - no updates to RCM tables
- **Composite unique** - invoice_number + user_id
MD,
            ]
        );

        DocDomeErd::updateOrCreate(
            ['slug' => 'so-module-erd'],
            [
                'title' => 'Sales Order Module ERD',
                'scope' => 'module',
                'description' => 'ERD for Sales Order import and sync module with dual stock system',
                'entities' => [
                    ['table' => 'users', 'alias' => 'Users', 'connection' => 'mysql', 'key_columns' => ['id']],
                    ['table' => 'so_heads', 'alias' => 'Sales Order', 'connection' => 'mysql', 'key_columns' => ['id', 'so_number', 'principal_stock_keeping_unit']],
                    ['table' => 'tgu_ms_retailer', 'alias' => 'Retailer', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['code']],
                    ['table' => 'ProductBusiness', 'alias' => 'Product', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['prod_code']],
                    ['table' => 'MutasiRak', 'alias' => 'Stock', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['prod_code', 'unit_bisnis']],
                    ['table' => 'TGU_tr_ordertake_sales_h', 'alias' => 'Ordertake Header', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['order_code_h']],
                    ['table' => 'TGU_tr_ordertake_sales_d', 'alias' => 'Ordertake Detail', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['order_code_d']],
                    ['table' => 'TGU_tr_ordertake_prod_d', 'alias' => 'Ordertake Product', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['order_code_d']],
                ],
                'relationships' => [
                    ['from_table' => 'users', 'from_column' => 'id', 'to_table' => 'so_heads', 'to_column' => 'user_id', 'type' => 'one_to_many', 'description' => 'User imports SOs'],
                    ['from_table' => 'so_heads', 'from_column' => 'retailer_code', 'to_table' => 'tgu_ms_retailer', 'to_column' => 'code', 'type' => 'many_to_one', 'description' => 'Validate retailer'],
                    ['from_table' => 'so_heads', 'from_column' => 'principal_stock_keeping_unit', 'to_table' => 'ProductBusiness', 'to_column' => 'prod_code', 'type' => 'many_to_one', 'description' => 'Validate SKU'],
                    ['from_table' => 'so_heads', 'from_column' => 'principal_stock_keeping_unit', 'to_table' => 'MutasiRak', 'to_column' => 'prod_code', 'type' => 'many_to_one', 'description' => 'Check stock'],
                    ['from_table' => 'so_heads', 'from_column' => 'so_number', 'to_table' => 'TGU_tr_ordertake_sales_h', 'to_column' => 'order_code_h', 'type' => 'one_to_one', 'description' => 'Syncs header'],
                    ['from_table' => 'so_heads', 'from_column' => 'so_number', 'to_table' => 'TGU_tr_ordertake_sales_d', 'to_column' => 'order_code_d', 'type' => 'one_to_one', 'description' => 'Syncs detail'],
                    ['from_table' => 'so_heads', 'from_column' => 'principal_stock_keeping_unit', 'to_table' => 'TGU_tr_ordertake_prod_d', 'to_column' => 'order_code_d', 'type' => 'one_to_many', 'description' => 'Syncs products'],
                ],
                'mermaid' => <<<'MERMAID'
erDiagram
    users ||--o{ so_heads : "imports"
    so_heads }o--|| tgu_ms_retailer : "validates"
    so_heads }o--|| ProductBusiness : "validates SKU"
    so_heads }o--|| MutasiRak : "checks stock"
    so_heads ||--|| TGU_tr_ordertake_sales_h : "syncs"
    so_heads ||--|| TGU_tr_ordertake_sales_d : "syncs"
    so_heads ||--o{ TGU_tr_ordertake_prod_d : "syncs"
    
    so_heads {
        bigint id PK
        string so_number
        bigint user_id FK
        string retailer_code
        string sku
        int order_quantity
        int stock_heinz
        int stock_heinz_project
        string preferred_unit_bisnis
    }
    
    MutasiRak {
        string prod_code
        string unit_bisnis
        int qty
    }
MERMAID,
                'notes' => <<<'MD'
## Dual Stock System

SO can use stock from two sources:
1. **Heinz** - Main unit bisnis
2. **Heinz Project** - Project allocation

## Stock Check Query

```sql
SELECT SUM(qty) FROM MutasiRak 
WHERE prod_code = :sku 
AND unit_bisnis = :preferred_unit_bisnis
```

## Sync Destination Tables (RCM SQL Server)

- `TGU_tr_ordertake_sales_h` - Order header
- `TGU_tr_ordertake_sales_d` - Order detail (per outlet)
- `TGU_tr_ordertake_prod_d` - Order products (per SKU)
MD,
            ]
        );

        // =====================================================
        // TABLE DOCUMENTATION
        // =====================================================
        
        DocDomeTable::updateOrCreate(
            ['table_name' => 'sales_invoice_heads'],
            [
                'display_name' => 'Sales Invoice Headers',
                'connection' => 'mysql',
                'purpose' => 'Staging table for imported invoice headers before sync to SQL Server RCM.',
                'fields' => [
                    [
                        'name' => 'id',
                        'type' => 'bigint (auto_increment)',
                        'nullable' => false,
                        'default' => null,
                        'description' => 'Auto-increment primary key',
                        'purpose' => 'Internal row identifier',
                        'relation' => null,
                        'validation' => '',
                        'notes' => '',
                    ],
                    [
                        'name' => 'user_id',
                        'type' => 'bigint (foreign_key)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Owner of this invoice record',
                        'purpose' => 'Multi-tenant: each user has own invoices',
                        'relation' => [
                            'type' => 'belongs_to',
                            'table' => 'users',
                            'column' => 'id',
                            'description' => 'User who imported this invoice',
                        ],
                        'validation' => 'nullable|exists:users,id',
                        'notes' => 'Part of composite unique with invoice_number',
                    ],
                    [
                        'name' => 'invoice_number',
                        'type' => 'string(100)',
                        'nullable' => false,
                        'default' => null,
                        'description' => 'Invoice number from source system',
                        'purpose' => 'Primary business identifier for invoice',
                        'relation' => [
                            'type' => 'has_many',
                            'table' => 'sales_invoice_details',
                            'column' => 'invoice_number',
                            'description' => 'Invoice line items/details',
                        ],
                        'validation' => 'required|max:100|unique:sales_invoice_heads,invoice_number,NULL,id,user_id,{user_id}',
                        'notes' => 'Composite unique with user_id for multi-tenant',
                    ],
                    [
                        'name' => 'site_code',
                        'type' => 'string(50)',
                        'nullable' => false,
                        'default' => null,
                        'description' => 'Branch/location code',
                        'purpose' => 'Identifies which branch this invoice belongs to',
                        'relation' => [
                            'type' => 'lookup',
                            'table' => 'ms_cabang (mysql_hr)',
                            'column' => 'cab_code',
                            'description' => 'Branch master for rec_comcode & rec_areacode',
                        ],
                        'validation' => 'required|max:50',
                        'notes' => 'Used to lookup rec_comcode and rec_areacode when syncing',
                    ],
                    [
                        'name' => 'retailer_code',
                        'type' => 'string(100)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Customer/toko code',
                        'purpose' => 'Links to retailer master for validation',
                        'relation' => [
                            'type' => 'lookup',
                            'table' => 'tgu_ms_retailer (sqlsrv_tgu)',
                            'column' => 'code',
                            'description' => 'Retailer master validation',
                        ],
                        'validation' => 'nullable|max:100',
                        'notes' => 'Validated against SQL Server tgu_ms_retailer',
                    ],
                    [
                        'name' => 'terms',
                        'type' => 'string(100)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Payment terms (0=Cash, >0=Credit days)',
                        'purpose' => 'Determines cash vs credit invoice',
                        'relation' => null,
                        'validation' => 'nullable|max:100',
                        'notes' => 'Must match retailer sales_attribute: Cash toko = terms 0',
                    ],
                    [
                        'name' => 'upload_status',
                        'type' => 'enum(pending,sent,failed)',
                        'nullable' => false,
                        'default' => 'pending',
                        'description' => 'Sync status to SQL Server',
                        'purpose' => 'Track which invoices have been synced',
                        'relation' => null,
                        'validation' => 'in:pending,sent,failed',
                        'notes' => 'pending=not yet sent, sent=successfully synced, failed=error occurred',
                    ],
                    [
                        'name' => 'is_retailer_valid',
                        'type' => 'boolean',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Retailer validation result',
                        'purpose' => 'Flag: retailer_code exists in master',
                        'relation' => null,
                        'validation' => 'nullable|boolean',
                        'notes' => 'Set by SalesInvoiceSyncService::validateAndFlag()',
                    ],
                    [
                        'name' => 'is_terms_valid',
                        'type' => 'boolean',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Terms validation result',
                        'purpose' => 'Flag: terms matches retailer sales_attribute',
                        'relation' => null,
                        'validation' => 'nullable|boolean',
                        'notes' => 'Cash toko must have terms=0, Credit toko can have any',
                    ],
                    [
                        'name' => 'is_invoice_unique',
                        'type' => 'boolean',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Uniqueness check result',
                        'purpose' => 'Flag: invoice not exists in RCM yet',
                        'relation' => null,
                        'validation' => 'nullable|boolean',
                        'notes' => 'Checked against SqlServerSalesInvoiceHead',
                    ],
                    [
                        'name' => 'import_batch',
                        'type' => 'string(50)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Batch ID from import process',
                        'purpose' => 'Group invoices from same import session',
                        'relation' => null,
                        'validation' => 'nullable|max:50',
                        'notes' => 'Format: YYYYMMDD_HHMMSS_random',
                    ],
                ],
                'columns_doc' => <<<'MD'
## Key Columns

| Column | Type | Description |
|--------|------|-------------|
| `invoice_number` | string | Primary identifier, unique per user |
| `site_code` | string | Branch/location code |
| `retailer_code` | string | Customer/toko code |
| `upload_status` | enum | pending, sent, failed |
| `is_retailer_valid` | bool | Validated against tgu_ms_retailer |
| `is_terms_valid` | bool | Cash/Credit terms validated |
| `is_invoice_unique` | bool | Not exists in RCM |

## Validation Flags

- `is_retailer_valid`: Set by validateAndFlag() in SalesInvoiceSyncService
- `is_terms_valid`: Cash toko must have Cash invoice (terms=0)
- `is_invoice_unique`: Checked against SqlServerSalesInvoiceHead
MD,
                'relations_doc' => <<<'MD'
## Relations

- **HasMany** → `SalesInvoiceDetail` (via invoice_number)
- **BelongsTo** → `User` (via user_id)

## External Relations (SQL Server)

- Validated against `tgu_ms_retailer.code` for retailer_code
MD,
                'notes' => <<<'MD'
## Important Notes

- Uses **SoftDeletes** - deleted invoices can be restored on re-import
- Uses **Prunable** - sent invoices >1 month auto-deleted
- **Composite unique**: invoice_number + user_id (multi-tenant)
- Import batch tracked via `import_batch` column
MD,
            ]
        );

        DocDomeTable::updateOrCreate(
            ['table_name' => 'so_heads'],
            [
                'display_name' => 'Sales Order Headers',
                'connection' => 'mysql',
                'purpose' => 'Staging table for imported Sales Orders before sync to SQL Server.',
                'fields' => [
                    [
                        'name' => 'id',
                        'type' => 'bigint (auto_increment)',
                        'nullable' => false,
                        'default' => null,
                        'description' => 'Auto-increment primary key',
                        'purpose' => 'Internal row identifier',
                        'relation' => null,
                        'validation' => '',
                        'notes' => '',
                    ],
                    [
                        'name' => 'user_id',
                        'type' => 'bigint (foreign_key)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Owner of this SO record',
                        'purpose' => 'Multi-tenant: each user has own SOs',
                        'relation' => [
                            'type' => 'belongs_to',
                            'table' => 'users',
                            'column' => 'id',
                            'description' => 'User who imported this SO',
                        ],
                        'validation' => 'nullable|exists:users,id',
                        'notes' => 'Part of composite unique',
                    ],
                    [
                        'name' => 'so_number',
                        'type' => 'string(100)',
                        'nullable' => false,
                        'default' => null,
                        'description' => 'Sales Order number from source',
                        'purpose' => 'Primary business identifier for SO',
                        'relation' => null,
                        'validation' => 'required|max:100',
                        'notes' => 'Part of composite unique: so_number + user_id + SKU',
                    ],
                    [
                        'name' => 'retailer_code',
                        'type' => 'string(100)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Customer/outlet code',
                        'purpose' => 'Links to retailer master',
                        'relation' => [
                            'type' => 'lookup',
                            'table' => 'tgu_ms_retailer (sqlsrv_tgu)',
                            'column' => 'code',
                            'description' => 'Retailer validation & lookup',
                        ],
                        'validation' => 'nullable|max:100',
                        'notes' => 'Validated against SQL Server retailer master',
                    ],
                    [
                        'name' => 'principal_stock_keeping_unit',
                        'type' => 'string(100)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Product SKU code',
                        'purpose' => 'Identifies which product is ordered',
                        'relation' => [
                            'type' => 'lookup',
                            'table' => 'ProductBusiness (sqlsrv_tgu)',
                            'column' => 'prod_code',
                            'description' => 'Product master for validation & price',
                        ],
                        'validation' => 'nullable|max:100',
                        'notes' => 'Part of composite unique, used for stock lookup',
                    ],
                    [
                        'name' => 'order_quantity',
                        'type' => 'integer',
                        'nullable' => false,
                        'default' => 0,
                        'description' => 'Quantity ordered',
                        'purpose' => 'How many units customer wants',
                        'relation' => null,
                        'validation' => 'required|integer|min:0',
                        'notes' => 'Compared against available stock',
                    ],
                    [
                        'name' => 'stock_heinz',
                        'type' => 'integer',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Available stock from Heinz unit bisnis',
                        'purpose' => 'Shows stock availability option 1',
                        'relation' => [
                            'type' => 'calculated',
                            'table' => 'MutasiRak (sqlsrv_tgu)',
                            'column' => 'qty',
                            'description' => 'SUM of stock WHERE unit_bisnis = Heinz',
                        ],
                        'validation' => 'nullable|integer',
                        'notes' => 'Populated by SoSyncService stock check',
                    ],
                    [
                        'name' => 'stock_heinz_project',
                        'type' => 'integer',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Available stock from Heinz Project unit bisnis',
                        'purpose' => 'Shows stock availability option 2',
                        'relation' => [
                            'type' => 'calculated',
                            'table' => 'MutasiRak (sqlsrv_tgu)',
                            'column' => 'qty',
                            'description' => 'SUM of stock WHERE unit_bisnis = Heinz Project',
                        ],
                        'validation' => 'nullable|integer',
                        'notes' => 'Populated by SoSyncService stock check',
                    ],
                    [
                        'name' => 'preferred_unit_bisnis',
                        'type' => 'string(50)',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Which unit bisnis to use for sync',
                        'purpose' => 'User choice: Heinz or Heinz Project',
                        'relation' => null,
                        'validation' => 'nullable|in:Heinz,Heinz Project',
                        'notes' => 'Set via bulk action, determines which stock to deduct',
                    ],
                    [
                        'name' => 'upload_status',
                        'type' => 'enum(pending,sent,failed)',
                        'nullable' => false,
                        'default' => 'pending',
                        'description' => 'Sync status to SQL Server',
                        'purpose' => 'Track which SOs have been synced',
                        'relation' => null,
                        'validation' => 'in:pending,sent,failed',
                        'notes' => 'Same as sales_invoice_heads',
                    ],
                    [
                        'name' => 'is_retailer_valid',
                        'type' => 'boolean',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Retailer validation result',
                        'purpose' => 'Flag: retailer_code exists in master',
                        'relation' => null,
                        'validation' => 'nullable|boolean',
                        'notes' => 'Set by SoSyncService validation',
                    ],
                    [
                        'name' => 'is_sku_valid',
                        'type' => 'boolean',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'SKU validation result',
                        'purpose' => 'Flag: SKU exists in ProductBusiness',
                        'relation' => null,
                        'validation' => 'nullable|boolean',
                        'notes' => 'Set by SoSyncService validation',
                    ],
                    [
                        'name' => 'is_business_name_valid',
                        'type' => 'boolean',
                        'nullable' => true,
                        'default' => null,
                        'description' => 'Business name match result',
                        'purpose' => 'Flag: business_name matches retailer record',
                        'relation' => null,
                        'validation' => 'nullable|boolean',
                        'notes' => 'Optional validation, warns if mismatch',
                    ],
                ],
                'columns_doc' => <<<'MD'
## Key Columns

| Column | Type | Description |
|--------|------|-------------|
| `so_number` | string | Sales Order number |
| `principal_stock_keeping_unit` | string | Product SKU |
| `order_quantity` | int | Ordered quantity |
| `stock_heinz` | int | Available stock from Heinz |
| `stock_heinz_project` | int | Available stock from Heinz Project |
| `preferred_unit_bisnis` | string | Which stock to use |

## Stock System

Two unit bisnis tracked:
1. **Heinz** - Main stock
2. **Heinz Project** - Project-specific stock
MD,
                'relations_doc' => <<<'MD'
## Relations

- **BelongsTo** → `User` (via user_id)

## External Relations (SQL Server)

- Product validated against `ProductBusiness`
- Stock checked via `MutasiRak`
MD,
                'notes' => <<<'MD'
## Important Notes

- **Composite unique**: so_number + user_id + SKU
- One SO can have multiple products (one row per product)
- Dual stock system: Heinz vs Heinz Project
MD,
            ]
        );

        // =====================================================
        // WORKFLOW DOCUMENTATION
        // =====================================================

        DocDomeWorkflow::updateOrCreate(
            ['slug' => 'invoice-import-sync'],
            [
                'title' => 'Invoice Import & Sync Workflow',
                'summary' => 'Complete flow from CSV import to SQL Server sync',
                'trigger' => 'User uploads CSV file via ImportAction in SalesInvoiceHeadResource',
                'steps' => <<<'MD'
## Steps

1. **Import CSV**
   - User uploads file via Filament ImportAction
   - SalesInvoiceHeadImporter processes each row
   - Soft-deleted records are restored if same invoice_number

2. **Validation (validateAndFlag)**
   - Integrity Check: Invoice has details?
   - Retailer Check: Code exists in tgu_ms_retailer?
   - Terms Check: Cash/Credit matches toko attribute?
   - Unique Check: Invoice not in RCM yet?

3. **Review & Fix**
   - User sees validation flags in table
   - Can edit invalid records
   - Re-run validation if needed

4. **Send to RCM**
   - Single: SendOne action
   - Bulk: SendSelected action
   - All pending: SendAllPending action

5. **Strict Insert**
   - Double-check uniqueness before insert
   - Transaction rollback if exists
   - Update upload_status to 'sent'
MD,
                'validations' => <<<'MD'
## Validation Rules

1. **Integrity**: `details()->count() > 0`
2. **Retailer**: `EXISTS in tgu_ms_retailer WHERE code = retailer_code`
3. **Terms**: 
   - Toko Cash (sales_attribute = cash) → terms must be 0
   - Toko Credit → terms can be 0 or >0
4. **Unique**: `NOT EXISTS in SqlServerSalesInvoiceHead`
MD,
                'error_handling' => <<<'MD'
## Error Handling

- **Import Error**: Row skipped, logged to failed_import_rows
- **Validation Error**: Flags set, invoice stays pending
- **Sync Error**: upload_status = 'failed', message saved
- **Duplicate Error**: Transaction rolled back, status unchanged
MD,
                'related_code' => <<<'MD'
## Related Files

- `app/Filament/Imports/SalesInvoiceHeadImporter.php`
- `app/Services/SalesInvoiceSyncService.php`
- `app/Filament/Resources/SalesInvoiceHeads/Tables/SalesInvoiceHeadsTable.php`
- `app/Models/SalesInvoiceHead.php`
- `app/Models/SqlServer/SqlServerSalesInvoiceHead.php`
MD,
            ]
        );

        DocDomeWorkflow::updateOrCreate(
            ['slug' => 'so-sync'],
            [
                'title' => 'Sales Order Sync Workflow',
                'summary' => 'Sync SO from staging to SQL Server ordertake tables',
                'trigger' => 'User clicks sync action in SoHeadResource',
                'steps' => <<<'MD'
## Steps

1. **Import SO CSV**
   - User uploads SO data
   - One row per SO + SKU combination

2. **Stock Check**
   - Query MutasiRak for available stock
   - Check both Heinz and Heinz Project
   - Display stock availability

3. **Validation**
   - Retailer exists?
   - SKU exists in ProductBusiness?
   - Business name matches?

4. **Sync to SQL Server**
   - Insert to `TGU_tr_ordertake_sales_h`
   - Insert to `TGU_tr_ordertake_sales_d`
   - Insert to `TGU_tr_ordertake_prod_d`
MD,
                'related_code' => <<<'MD'
## Related Files

- `app/Services/SoSyncService.php`
- `app/Filament/Resources/SoHeads/`
- `app/Models/SoHead.php`
- `app/Models/SqlServer/OrdertakeSalesH.php`
MD,
            ]
        );

        DocDomeWorkflow::updateOrCreate(
            ['slug' => 'business-flow-overview'],
            [
                'title' => 'Business Flow Overview - Dua Konsep Utama',
                'summary' => 'DOME mendukung 2 konsep bisnis: Direct Invoice Import dan SO → Approval → Invoice',
                'trigger' => 'Depends on business requirement - either SO or Invoice import',
                'steps' => <<<'MD'
## Dua Konsep Utama

### KONSEP 1: Direct Invoice Import (Flow Lama)
```
CSV Invoice → sales_invoice_heads → Validasi → RCM (TGU_tr_inv_draft_main)
```

**Karakteristik:**
- Invoice langsung di-import dari sistem eksternal
- Field `sales_order_number` = NULL atau kosong
- Tidak perlu approval internal
- Langsung sync ke tabel invoice RCM

**Use Case:** Invoice yang sudah jadi dari sistem lain (DMS, ERP eksternal)

---

### KONSEP 2: SO → Approval → Invoice (Flow Baru)
```
CSV SO → so_heads → Validasi → RCM Ordertake → APPROVAL (di RCM) → Invoice
```

**Karakteristik:**
- SO di-import ke staging (`so_heads`)
- Validasi SKU, stock, retailer
- Sync ke tabel ordertake di RCM
- **APPROVAL dilakukan di sistem RCM** (bukan di DOME)
- Setelah di-approve, SO otomatis jadi Invoice di RCM

**Use Case:** Sales Order yang perlu approval sebelum menjadi Invoice

---

## Perbedaan Tabel & Flow

| Aspek | Direct Invoice | SO → Invoice |
|-------|----------------|--------------|
| Tabel Staging | `sales_invoice_heads` + `details` | `so_heads` |
| Tabel RCM | `TGU_tr_inv_draft_main_h/d` | `TGU_tr_ordertake_*` |
| Approval | Tidak perlu | **Wajib di RCM** |
| SO Number | Nullable (bisa kosong) | Wajib ada |
| Konversi ke Invoice | Langsung jadi invoice | Setelah approval |

---

## Diagram Flow

```
┌─────────────────────────────────────────────────────────────────────┐
│                    KONSEP 1: DIRECT INVOICE                         │
├─────────────────────────────────────────────────────────────────────┤
│  External System → CSV → DOME Staging → RCM Invoice Tables          │
│                                                                     │
│  [Invoice CSV] → [sales_invoice_heads] → [TGU_tr_inv_draft_main]   │
│                  [sales_invoice_details]                            │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────────┐
│                    KONSEP 2: SO → INVOICE                           │
├─────────────────────────────────────────────────────────────────────┤
│  External System → CSV → DOME Staging → RCM Ordertake → Approval    │
│                                                   ↓                 │
│  [SO CSV] → [so_heads] → [TGU_tr_ordertake_*] → [Invoice]│
│                                                                     │
│  ⚠️ APPROVAL DILAKUKAN DI SISTEM RCM, BUKAN DI DOME                │
└─────────────────────────────────────────────────────────────────────┘
```
MD,
                'validations' => <<<'MD'
## Validasi per Konsep

### Direct Invoice:
1. Retailer valid di `tgu_ms_retailer`
2. Terms sesuai `sales_attribute` (Cash/Credit)
3. Invoice unique (belum ada di RCM)
4. Ada detail items

### SO → Invoice:
1. Retailer valid di `tgu_ms_retailer`
2. SKU valid di `ProductBusiness`
3. Stock tersedia (Heinz atau Heinz Project)
4. SO number unik per user
MD,
                'error_handling' => <<<'MD'
## Kapan Menggunakan Konsep Mana?

| Kondisi | Gunakan |
|---------|---------|
| Invoice sudah jadi dari sistem lain | Konsep 1 (Direct Invoice) |
| SO butuh approval sebelum jadi Invoice | Konsep 2 (SO → Invoice) |
| Butuh tracking order sebelum invoice | Konsep 2 |
| Fast-track tanpa approval | Konsep 1 |
MD,
                'related_code' => <<<'MD'
## Related Files

**Konsep 1 (Direct Invoice):**
- `app/Models/SalesInvoiceHead.php`
- `app/Services/SalesInvoiceSyncService.php`
- `app/Filament/Resources/SalesInvoiceHeads/`

**Konsep 2 (SO → Invoice):**
- `app/Models/SoHead.php`
- `app/Services/SoSyncService.php`
- `app/Filament/Resources/SoHeads/`
MD,
            ]
        );

        // =====================================================
        // CONCEPT DOCUMENTATION
        // =====================================================

        DocDomeConcept::updateOrCreate(
            ['slug' => 'multi-database-architecture'],
            [
                'title' => 'Multi-Database Architecture',
                'category' => 'architecture',
                'summary' => 'System uses 3 database connections for different purposes',
                'context' => <<<'MD'
## Problem

DOME needs to:
1. Store staging data locally
2. Sync to production SQL Server
3. Read HR data for branch info
MD,
                'solution' => <<<'MD'
## Solution

Three database connections configured:

| Connection | Driver | Purpose |
|------------|--------|---------|
| `mysql` | MySQL | Local staging, users, logs |
| `sqlsrv_tgu` | SQL Server | Production RCM data |
| `mysql_hr` | MySQL | HR system for branch master |
MD,
                'implementation' => <<<'MD'
## Implementation

```php
// config/database.php
'connections' => [
    'mysql' => [...],      // Default
    'sqlsrv_tgu' => [...], // SQL Server TGU
    'mysql_hr' => [...],   // HR Database
]

// Model usage
class Retailer extends Model {
    protected $connection = 'sqlsrv_tgu';
}
```
MD,
                'tradeoffs' => <<<'MD'
## Tradeoffs

**Pros:**
- Clear separation of concerns
- Production data isolated
- Can work offline (staging only)

**Cons:**
- Cross-database joins not possible
- Need to handle connection failures
- More complex deployment
MD,
            ]
        );

        DocDomeConcept::updateOrCreate(
            ['slug' => 'strict-insert-policy'],
            [
                'title' => 'Strict Insert-Only Policy',
                'category' => 'decision',
                'summary' => 'Data in SQL Server RCM is never updated, only inserted',
                'context' => <<<'MD'
## Problem

Historical invoice data in RCM must not be modified after sync.
Accidental updates could corrupt financial records.
MD,
                'solution' => <<<'MD'
## Solution

1. **No Update Policy** - Only INSERT allowed
2. **Double Check** - Validate uniqueness before AND inside transaction
3. **Fail Fast** - Throw exception if duplicate found

```php
// Inside transaction
if ($exists) {
    throw new \Exception("Invoice already exists in RCM");
}
```
MD,
                'tradeoffs' => <<<'MD'
## Tradeoffs

**Pros:**
- Data integrity guaranteed
- Clear audit trail
- No accidental overwrites

**Cons:**
- Cannot fix errors in RCM
- Need manual intervention for corrections
- Duplicates must be handled upstream
MD,
            ]
        );

        DocDomeConcept::updateOrCreate(
            ['slug' => 'dual-stock-system'],
            [
                'title' => 'Dual Stock System (Heinz vs Heinz Project)',
                'category' => 'rule',
                'summary' => 'SO can use stock from either Heinz or Heinz Project unit bisnis',
                'context' => <<<'MD'
## Business Context

Products can be stocked under two unit bisnis:
1. **Heinz** - Regular stock
2. **Heinz Project** - Project-specific allocation

User can choose which stock to fulfill an order from.
MD,
                'solution' => <<<'MD'
## Solution

`so_heads` table has:
- `stock_heinz` - Available from Heinz
- `stock_heinz_project` - Available from Heinz Project
- `preferred_unit_bisnis` - Which to use for sync

Bulk actions allow setting preference for multiple SOs.
MD,
                'implementation' => <<<'MD'
## Implementation

Stock lookup in SoSyncService:
```php
$stockHeinz = MutasiRak::where('unit_bisnis', 'Heinz')
    ->where('sku', $sku)
    ->sum('qty');

$stockProject = MutasiRak::where('unit_bisnis', 'Heinz Project')
    ->where('sku', $sku)
    ->sum('qty');
```
MD,
            ]
        );
    }
}

