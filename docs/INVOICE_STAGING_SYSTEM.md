# Invoice Staging System Documentation

## 📋 Overview

Sistem tabel tampungan (staging) untuk invoice yang akan dikirim ke RCM SQL Server. Sistem ini memisahkan proses generate invoice dari proses kirim ke RCM, memberikan flexibility untuk review dan validasi sebelum data final dikirim.

## 🔄 Alur Sistem

```
Vendor Sales Order → Generate Invoice Staging → Review/Edit → Send to RCM → tgu_tr_invoice_*_import
```

### Detail Flow:

1. **Import Vendor SO** - Upload CSV vendor sales order (sudah ada)
2. **Generate Invoice** - Klik action "Generate Invoice" di Vendor SO
3. **Invoice Staging** - Data masuk ke tabel staging dengan status 'ready'
4. **Review** - User bisa review detail items, harga, discount
5. **Send to RCM** - Klik "Send to RCM" untuk kirim ke SQL Server
6. **Status Sent** - Invoice berubah status jadi 'sent' dan tercatat waktu kirim

## 🗃️ Database Tables

### 1. invoice_staging_h (Header)

**Purpose:** Tabel tampungan header invoice sebelum dikirim ke `tgu_tr_invoice_h_import`

**Key Fields:**
- `id` - Primary key (auto increment)
- `vendor_so_code` - FK ke vendor_sales_order_h.code (UNIQUE)
- `invimp_code` - Code untuk RCM (sama dengan vendor_so_code)
- `invoice_number` - Generated invoice number (INV-{area}-{date}-{seq})
- `retailer_code`, `business_name` - Info toko
- `gross_value`, `discount_value`, `ppn_value`, `net_value` - Financial summary
- `line_count` - Jumlah items
- `status` - enum('draft', 'ready', 'sent', 'error')
- `sent_at` - Timestamp ketika dikirim ke RCM
- `error_message` - Error jika gagal kirim

**Status Flow:**
- `draft` - Baru dibuat, belum lengkap
- `ready` - Siap kirim ke RCM
- `sent` - Sudah terkirim ke RCM
- `error` - Gagal kirim, ada error

### 2. invoice_staging_d (Detail)

**Purpose:** Tabel tampungan detail items invoice

**Key Fields:**
- `id` - Primary key
- `invoice_staging_h_id` - FK ke invoice_staging_h
- `vendor_so_detail_id` - FK ke vendor_sales_order_d
- `invimp_no` - Line number untuk RCM
- `distributor_stock_keeping_unit` - SKU
- `unit_quantity` - Quantity
- `unit_price`, `gross_value`, `discount_percentage`, `discount_value` - Pricing
- `ppn_value`, `subtotal_after_discount`, `net_value` - Calculated values
- `rec_comcode`, `rec_areacode` - RCM metadata

**Calculation Formula:**
```php
// From VendorSalesOrderD->calculateDiscountBreakdown()
Gross = gross_value (from CSV, not recalculated)
Subtotal After Discount = line_net_value ÷ 1.11
Discount Value = Gross - Subtotal (rounded up with ceil)
Discount % = (Discount ÷ Gross) × 100
PPN Value = Subtotal × 0.11
Net Value = line_net_value (from CSV)
```

## 📦 Models

### InvoiceStagingH

**Location:** `app/Models/InvoiceStagingH.php`

**Key Methods:**
- `details()` - Relation ke detail items
- `vendorSalesOrder()` - Relation ke source Vendor SO
- `generateInvoiceNumber()` - Generate invoice number format
- `calculateTotals()` - Hitung total dari detail items
- `isReadyToSend()` - Check apakah siap kirim
- `markAsSent()` - Update status jadi sent
- `markAsError($message)` - Update status jadi error

### InvoiceStagingD

**Location:** `app/Models/InvoiceStagingD.php`

**Key Methods:**
- `header()` - Relation ke header
- `vendorSalesOrderDetail()` - Relation ke source detail
- `calculateFromVendorSODetail($detail)` - Copy calculation dari vendor SO

## 🔧 Services

### InvoiceGeneratorService

**Location:** `app/Services/InvoiceGeneratorService.php`

**Purpose:** Generate invoice staging dari Vendor Sales Order

**Main Methods:**

#### `generateFromVendorSO(VendorSalesOrderH $vendorSO): InvoiceStagingH`
Generate single invoice dari vendor SO

**Process:**
1. Check jika sudah ada invoice untuk SO ini
2. Check jika SO punya detail items
3. Create header staging dengan data dari Vendor SO
4. Create detail items dengan calculation discount
5. Calculate totals (gross, discount, ppn, net)
6. Set status = 'ready'
7. Return invoice staging

**Header Data Mapping:**
- `vendor_so_code` ← `$vendorSO->code`
- `invimp_code` ← `$vendorSO->code` (same as vendor SO code)
- `invoice_number` ← Generated (INV-{area}-{YYMMDD}-{seq})
- `retailer_code` ← `$vendorSO->retailer_code`
- `business_name` ← From `tgu_ms_retailer` via getRetailerName()
- `rec_comcode` ← From `ms_cabang->description`
- `rec_areacode` ← From `ms_cabang->code`
- `site_code` ← From `ms_cabang->city`
- `payment_method` ← `$vendorSO->payment_method`
- `order_type` ← 'CASH' if terms=0, else 'CREDIT'

**Detail Data Mapping:**
- Copy semua field dari VendorSalesOrderD
- Calculate discount breakdown menggunakan method dari model
- Set `invimp_no` = line number (1, 2, 3, ...)
- Set RCM metadata (rec_comcode, rec_areacode) dari header

#### `generateBatch(array $vendorSOIds): array`
Generate multiple invoices sekaligus

**Returns:**
```php
[
    'success' => 5,     // Jumlah berhasil
    'failed' => 2,      // Jumlah gagal
    'invoices' => [...],// Array InvoiceStagingH objects
    'errors' => [...]   // Array error messages
]
```

### InvoiceRcmSyncService

**Location:** `app/Services/InvoiceRcmSyncService.php`

**Purpose:** Send invoice staging ke RCM SQL Server

**Main Methods:**

#### `sendToRcm(InvoiceStagingH $staging): bool`
Send single invoice ke RCM

**Process:**
1. Validate status = 'ready'
2. Begin transaction
3. Insert header ke `tgu_tr_invoice_h_import`
4. Insert details ke `tgu_tr_invoice_d_import`
5. Mark staging as sent
6. Commit transaction
7. Return true

**If Error:**
- Rollback transaction
- Mark staging as error with message
- Log error
- Throw exception

#### `sendBatchToRcm(array $stagingIds): array`
Send multiple invoices sekaligus

**Returns:**
```php
[
    'success' => 3,     // Jumlah berhasil
    'failed' => 1,      // Jumlah gagal
    'errors' => [...]   // Array error messages
]
```

## 🎨 Filament Resources

### InvoiceStagingHResource

**Location:** `app/Filament/Resources/InvoiceStagingHS/`

**Navigation:**
- Group: "Invoice Management"
- Label: "Invoice Staging"
- Icon: Rectangle Stack
- Sort: 1

### Table Columns:

| Column | Label | Description |
|--------|-------|-------------|
| `invoice_number` | Invoice Number | Bold, copyable |
| `vendor_so_code` | Vendor SO | With SO number as description |
| `status` | Status | Badge with colors (gray/warning/success/danger) |
| `retailer_code` | Retailer | With business name as description |
| `invoice_date` | Invoice Date | Format: d M Y |
| `gross_value` | Gross | Money IDR |
| `discount_value` | Discount | Money IDR, warning color |
| `net_value` | Net Value | Money IDR, bold |
| `line_count` | Items | Center aligned |
| `payment_method` | Payment | Badge (CASH=green, CREDIT=blue) |
| `sent_at` | Sent At | DateTime, placeholder "Not sent" |

### Filters:

1. **Status** - Multi-select (draft, ready, sent, error)
2. **Payment Method** - Select (CASH, CREDIT)
3. **Trashed** - Soft deleted records

### Record Actions:

#### 1. View
Lihat detail invoice dengan relation manager untuk items

#### 2. Send to RCM
- Icon: Paper airplane
- Color: Success
- Hidden jika status = 'sent'
- Requires confirmation
- Action: Call InvoiceRcmSyncService->sendToRcm()
- Notification: Success/Error message

#### 3. Edit
- Hidden jika status = 'sent'
- Edit data staging sebelum dikirim

### Bulk Actions:

#### 1. Send Selected to RCM
- Send multiple invoices sekaligus
- Requires confirmation
- Shows summary: X berhasil, Y gagal
- List error messages jika ada

#### 2. Delete/Restore
- Standard Filament bulk actions

## 🔗 Integration with Vendor Sales Order

### Action di Vendor SO Table

**Location:** `app/Filament/Resources/SalesOrderHS/Tables/SalesOrderHSTable.php`

#### Record Action: Generate Invoice

**Button:**
- Label: "Generate Invoice"
- Icon: Document text
- Color: Success
- Hidden jika tidak ada detail items

**Action:**
```php
$service = new InvoiceGeneratorService();
$invoice = $service->generateFromVendorSO($record);
// Show success notification dengan invoice number
```

#### Bulk Action: Generate Invoices

**Button:**
- Label: "Generate Invoices"
- Icon: Document text
- Color: Success

**Action:**
```php
$service = new InvoiceGeneratorService();
$result = $service->generateBatch($selectedIds);
// Show summary: X berhasil, Y gagal
```

## 📊 Data Mapping: Staging → RCM

### Header Mapping (invoice_staging_h → tgu_tr_invoice_h_import)

| Staging Field | RCM Field | Notes |
|---------------|-----------|-------|
| `rec_comcode` | `rec_comcode` | Branch description |
| `rec_areacode` | `rec_areacode` | Area code |
| `created_by` | `rec_usercreated` | User created |
| `updated_by` | `rec_userupdate` | User update |
| `created_at` | `rec_datecreated` | Created timestamp |
| `updated_at` | `rec_dateupdate` | Updated timestamp |
| - | `rec_status` | Always '1' (Active) |
| - | `type` | Always 'DOME_INVOICE' |
| `invimp_code` | `invimp_code` | Primary key |
| `invoice_number` | `invoice_number` | Generated number |
| `sales_order_number` | `sales_order_number` | SO reference |
| `retailer_code` | `retailer_code` | Customer code |
| `business_name` | `business_name` | Customer name |
| `header_order_date` | `header_order_date` | Order date |
| `header_request_delivery_date` | `header_request_delivery_date` | Delivery date |
| `invoice_date` | `invoice_date` | Invoice date |
| `delivered_date` | `delivered_date` | Delivered date |
| `gross_value` | `gross_value` | Total gross |
| `discount_value` | `discount_value` | Total discount |
| `net_value` | `net_value` | Total net |
| `line_count` | `line_count` | Item count |
| `site_code` | `site_code` | City code |
| `order_type` | `order_type` | CASH/CREDIT |
| NOW() | `last_updated_at` | Timestamp |

### Detail Mapping (invoice_staging_d → tgu_tr_invoice_d_import)

| Staging Field | RCM Field | Notes |
|---------------|-----------|-------|
| `rec_comcode` | `rec_comcode` | From header |
| `rec_areacode` | `rec_areacode` | From header |
| - | `type` | Always 'DOME_INVOICE' |
| Header: `invimp_code` | `invimp_code` | FK to header |
| `invimp_no` | `invimp_no` | Line number (INT) |
| Header: `invoice_number` | `invoice_number` | Invoice # |
| `line_number` | `line_number` | Line # from CSV |
| `distributor_stock_keeping_unit` | `distributor_stock_keeping_unit` | SKU |
| `unit_quantity` | `unit_quantity` | Quantity |
| `eaches_quantity` | `eaches_quantity` | Eaches |
| `unit` | `unit` | Unit type |
| `unit_price` | `unit_price` | Price/unit |
| `gross_value` | `gross_value` | Gross value |
| `discount_percentage` | `discount_percentage` | Disc % |
| `net_value` | `net_value` | Net value |
| `harga_beli` | `harga_beli` | Purchase price |
| `cogs` | `cogs` | COGS |
| `margin` | `margin` | Margin |
| NOW() | `last_updated_at` | Timestamp |

## 🎯 Usage Examples

### Example 1: Generate Single Invoice

```php
use App\Services\InvoiceGeneratorService;
use App\Models\VendorSalesOrderH;

$vendorSO = VendorSalesOrderH::where('code', 'TGU0008-TOr-202602-0001')->first();

$service = new InvoiceGeneratorService();
$invoice = $service->generateFromVendorSO($vendorSO);

echo $invoice->invoice_number; // INV-TGU0008-260205-0001
echo $invoice->status; // ready
echo $invoice->net_value; // 1234567.89
echo $invoice->details->count(); // 5
```

### Example 2: Send to RCM

```php
use App\Services\InvoiceRcmSyncService;
use App\Models\InvoiceStagingH;

$staging = InvoiceStagingH::where('invoice_number', 'INV-TGU0008-260205-0001')->first();

$service = new InvoiceRcmSyncService();
$result = $service->sendToRcm($staging);

if ($result) {
    echo "Sent successfully!";
    echo $staging->sent_at; // 2026-02-05 18:45:00
    echo $staging->status; // sent
}
```

### Example 3: Batch Generate

```php
$vendorSOIds = [1, 2, 3, 4, 5];

$service = new InvoiceGeneratorService();
$result = $service->generateBatch($vendorSOIds);

echo "Success: {$result['success']}"; // 4
echo "Failed: {$result['failed']}";   // 1
print_r($result['errors']);           // ["SO XXX: Invoice sudah dibuat"]
print_r($result['invoices']);         // Array of InvoiceStagingH objects
```

### Example 4: Batch Send

```php
$stagingIds = [1, 2, 3];

$service = new InvoiceRcmSyncService();
$result = $service->sendBatchToRcm($stagingIds);

echo "Success: {$result['success']}"; // 3
echo "Failed: {$result['failed']}";   // 0
```

## 🔍 Query Examples

### Get All Ready Invoices

```php
$readyInvoices = InvoiceStagingH::where('status', 'ready')
    ->with('details')
    ->orderBy('created_at', 'desc')
    ->get();
```

### Get Sent Invoices Today

```php
$todayInvoices = InvoiceStagingH::where('status', 'sent')
    ->whereDate('sent_at', today())
    ->sum('net_value');
```

### Get Error Invoices

```php
$errorInvoices = InvoiceStagingH::where('status', 'error')
    ->select('invoice_number', 'error_message', 'created_at')
    ->get();
```

### Get Invoice with Details

```php
$invoice = InvoiceStagingH::with('details')->find(1);

foreach ($invoice->details as $detail) {
    echo "{$detail->distributor_stock_keeping_unit}: {$detail->net_value}\n";
}
```

## ⚠️ Important Notes

1. **One Invoice per Vendor SO** - Satu vendor SO hanya bisa generate 1 invoice. Jika coba generate lagi akan error.

2. **Cannot Edit After Sent** - Invoice yang sudah status 'sent' tidak bisa di-edit atau di-delete.

3. **Discount Calculation** - Menggunakan formula yang sama dengan VendorSalesOrderD, dengan gross_value dari CSV.

4. **Invoice Number Format** - INV-{area_code}-{YYMMDD}-{sequence}
   - Example: INV-TGU0008-260205-0001

5. **Status Transitions:**
   - draft → ready (saat generate selesai)
   - ready → sent (saat send to RCM berhasil)
   - ready → error (saat send to RCM gagal)
   - error → ready (bisa di-retry setelah fix)

6. **SQL Server Connection** - Menggunakan 'sqlsrv_tgu' connection untuk insert ke RCM.

7. **Transaction Safety** - Semua insert menggunakan DB transaction. Jika gagal, akan rollback otomatis.

8. **Soft Deletes** - Tabel staging menggunakan soft deletes. Data tidak benar-benar dihapus.

## 🚀 Future Enhancements

Possible improvements:

1. **Email Notification** - Send email ketika invoice berhasil/gagal kirim
2. **PDF Generation** - Generate PDF invoice dari staging
3. **Approval Workflow** - Tambah approval sebelum send to RCM
4. **Batch Schedule** - Auto send invoices on schedule (e.g., setiap jam 18:00)
5. **History Log** - Track perubahan pada staging (audit trail)
6. **COGS Calculation** - Auto calculate COGS dari master data
7. **Price Validation** - Validate price dengan master price list
8. **Stock Validation** - Check stock availability sebelum generate invoice

## 📝 Summary

Sistem Invoice Staging ini memberikan:
- ✅ Separation of concerns (generate vs send)
- ✅ Review & validation opportunity
- ✅ Error handling & retry mechanism
- ✅ Batch processing capability
- ✅ Complete audit trail
- ✅ User-friendly Filament UI
- ✅ Transaction safety
- ✅ Flexible workflow

**Total Files Created:**
1. 2 Migration files
2. 2 Model files
3. 2 Service files
4. 1 Filament Resource (with Table, Form, Pages)
5. 1 Relation Manager
6. Modified: VendorSalesOrderH table (added actions)

**Database Impact:**
- 2 new tables (invoice_staging_h, invoice_staging_d)
- Cascading foreign keys for data integrity
- Indexes for performance
- Soft deletes for data safety
