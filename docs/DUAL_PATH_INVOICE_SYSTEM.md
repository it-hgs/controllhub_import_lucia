# Dual-Path Invoice System Documentation

**Tanggal:** 3 Februari 2026  
**Author:** System Documentation  
**Tujuan:** Dokumentasi lengkap sistem dual-path (Ordertake + Invoice) dalam DOME

---

## 📋 RINGKASAN EKSEKUTIF

### Konsep Dual-Path

DOME menggunakan **dual-path system** di mana setiap SO yang dikirim akan diproses ke DUA jalur secara paralel:

1. **Jalur Ordertake (Legacy)** → Ke SQL Server RCM (tgu_tr_ordertake_*)
2. **Jalur Invoice (New)** → Ke MySQL local (so_invoice_h/d)

### Keuntungan Dual-Path

- ✅ **Backward compatible** dengan sistem RCM yang sudah ada
- ✅ **Invoice tracking** yang lebih baik di local database
- ✅ **Auto-generate invoice number** dengan format standar
- ✅ **Approval workflow** yang lebih terstruktur
- ✅ **Tidak mengganggu** proses ordertake yang sudah berjalan

---

## 🔄 ALUR LENGKAP DUAL-PATH

```
┌─────────────────────────────────────────────────────────────────┐
│  STEP 1: CSV UPLOAD & VALIDASI                                  │
├─────────────────────────────────────────────────────────────────┤
│  Location: DOME (MySQL)                                         │
│  Table: so_heads                                                │
│                                                                  │
│  User Action:                                                    │
│  1. Upload CSV file (SO data)                                   │
│  2. Auto-validasi: retailer, SKU, stock, credit limit          │
│  3. Pilih area code & business unit                             │
│  4. Klik "Kirim ke RCM"                                         │
│                                                                  │
│  Status: upload_status = 'pending'                              │
└─────────────────────────────────────────────────────────────────┘
                               ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 2: DUAL-PATH PROCESSING                                   │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌──────────────────────┐       ┌──────────────────────┐       │
│  │   JALUR ORDERTAKE    │       │   JALUR INVOICE      │       │
│  │   (SQL Server)       │       │   (MySQL Local)      │       │
│  └──────────────────────┘       └──────────────────────┘       │
│            ↓                              ↓                      │
│  Service: SoSyncService          Service: SoInvoiceService     │
│                                                                  │
│  ┌────────────────────────────────────────────────────┐        │
│  │  A. ORDERTAKE PATH (Legacy)                        │        │
│  ├────────────────────────────────────────────────────┤        │
│  │  → TGU_tr_ordertake_sales_h_import_lucia           │        │
│  │     order_code_h: TGU0011-TOr-202602-0001          │        │
│  │                                                     │        │
│  │  → TGU_tr_ordertake_sales_d_import_lucia           │        │
│  │     order_code_d: TGU0011-TOr-202602-0001-001      │        │
│  │                                                     │        │
│  │  → TGU_tr_ordertake_prod_d_import_lucia            │        │
│  │     (Product details per SKU)                      │        │
│  │                                                     │        │
│  │  Status: so_heads.upload_status = 'sent'           │        │
│  └────────────────────────────────────────────────────┘        │
│                                                                  │
│  ┌────────────────────────────────────────────────────┐        │
│  │  B. INVOICE PATH (New)                             │        │
│  ├────────────────────────────────────────────────────┤        │
│  │  → so_invoice_h (Header)                           │        │
│  │     order_code_h: TGU0011-TOr-202602-0001          │        │
│  │     invoice_number: INV-TGU0011-260203-0001        │        │
│  │     invoice_status: 'GENERATED'                    │        │
│  │     invoice_date: 2026-02-03                       │        │
│  │                                                     │        │
│  │  → so_invoice_d (Detail per SKU)                   │        │
│  │     order_code_d: TGU0011-TOr-202602-0001-001      │        │
│  │                                                     │        │
│  │  Status: so_heads.upload_status = 'sent_to_invoice'│       │
│  └────────────────────────────────────────────────────┘        │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                               ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 3: NOTIFIKASI & STATUS UPDATE                             │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  User mendapat notifikasi:                                      │
│  ✅ Kirim ke RCM Berhasil (Dual-Path)                          │
│     - ORDERTAKE: HEAD: X | DETAIL: X | PRODUCT: X              │
│     - INVOICE: Sukses: X, Gagal: X                             │
│                                                                  │
│  📄 Invoice Berhasil Dibuat                                    │
│     - SO/XXX/20/XXXXX → TGU0011-TOr-202602-0001               │
│     - Invoice Number: INV-TGU0011-260203-0001                  │
│                                                                  │
│  SO dihapus dari tabel so_heads (status 'sent_to_invoice')     │
└─────────────────────────────────────────────────────────────────┘
```

---

## 📊 DATABASE SCHEMA

### Tabel: so_invoice_h (Invoice Header)

**Purpose:** Menyimpan header invoice untuk setiap SO

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint PK | Auto-increment ID |
| `order_code_h` | varchar(100) UNIQUE | Order header code (TGU0011-TOr-202602-0001) |
| `invoice_number` | varchar(100) UNIQUE | **Invoice number (INV-TGU0011-260203-0001)** |
| `invoice_date` | date | **Tanggal invoice dibuat** |
| `invoice_status` | varchar(30) | **Status: GENERATED, SENT, FAILED** |
| `invoice_generated_at` | timestamp | **Kapan invoice di-generate** |
| `so_number` | varchar(100) | SO number dari CSV |
| `retailer_code` | varchar(100) | Kode retailer |
| `business_name` | varchar(255) | Nama toko |
| `so_date` | date | Tanggal SO |
| `sr_code` | varchar(100) | Sales rep code |
| `sr_name` | varchar(255) | Sales rep name |
| `rec_areacode` | varchar(50) | Area code |
| `payment_method` | varchar(20) | 0=Cash, 1=Credit |
| `total_items` | int | Jumlah SKU |
| `total_quantity` | int | Total qty semua SKU |
| `total_amount` | decimal(18,3) | Total nilai sebelum tax |
| `tax_amount` | decimal(18,3) | PPN 11% |
| `grand_total` | decimal(18,3) | Total + tax |
| `approval_status` | varchar(30) | PENDING, APPROVED, REJECTED |
| `sync_status` | varchar(30) | NOT_SYNCED, SYNCED, FAILED |
| `created_at` | timestamp | - |
| `updated_at` | timestamp | - |

### Tabel: so_invoice_d (Invoice Detail)

**Purpose:** Menyimpan detail per SKU untuk setiap invoice

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint PK | Auto-increment ID |
| `so_invoice_h_id` | bigint FK | → so_invoice_h.id |
| `order_code_h` | varchar(100) | Order header code |
| `order_code_d` | varchar(100) UNIQUE | Order detail code (xxx-001, xxx-002) |
| `line_number` | int | Line number (1, 2, 3...) |
| `so_number` | varchar(100) | SO number |
| `sku` | varchar(100) | Product SKU |
| `description` | varchar(255) | Product description |
| `quantity` | decimal(18,3) | Order quantity |
| `unit_price` | decimal(18,3) | Harga per unit |
| `line_subtotal` | decimal(18,3) | Subtotal sebelum discount |
| `discount` | decimal(18,3) | Discount amount |
| `line_total` | decimal(18,3) | Total setelah discount |
| `available_stock` | decimal(18,3) | Stock yang tersedia |
| `unit_bisnis` | varchar(50) | Unit bisnis (Heinz, etc.) |
| `created_at` | timestamp | - |
| `updated_at` | timestamp | - |

---

## 🔢 INVOICE NUMBER FORMAT

### Format Standar

```
INV-{areacode}-{YYMMDD}-{Number}
```

### Contoh

```
INV-TGU0011-260203-0001
│   │       │       │
│   │       │       └─ Sequence number (auto-increment per hari per area)
│   │       └───────── Tanggal: YY=26, MM=02, DD=03
│   └───────────────── Area code (dari rec_areacode)
└───────────────────── Prefix tetap "INV"
```

### Aturan Penomoran

1. **Per Area per Hari**: Sequence reset setiap hari untuk setiap area
2. **Format 4 digit**: 0001, 0002, ..., 9999
3. **Auto-increment**: Sistem otomatis ambil nomor terakhir + 1
4. **Unique constraint**: Database enforce uniqueness

### Implementasi

```php
// app/Services/SoInvoiceService.php
protected function generateInvoiceNumberForNewOrder($firstRow): string
{
    $areaCode = $firstRow->rec_areacode ?? 'TGU0011';
    $dateCode = now()->format('ymd'); // 260203
    
    // Cari invoice terakhir untuk hari ini di area ini
    $lastInvoice = DB::table('so_invoice_h')
        ->where('invoice_number', 'like', "INV-{$areaCode}-{$dateCode}-%")
        ->orderBy('invoice_number', 'desc')
        ->value('invoice_number');
    
    if ($lastInvoice) {
        $parts = explode('-', $lastInvoice);
        $lastSequence = (int) end($parts);
        $sequence = $lastSequence + 1;
    } else {
        $sequence = 1;
    }
    
    return sprintf('INV-%s-%s-%04d', $areaCode, $dateCode, $sequence);
}
```

---

## 🔧 SERVICE LAYER

### SoInvoiceService.php

**Location:** `app/Services/SoInvoiceService.php`

#### Method: processSoToInvoice()

**Purpose:** Proses satu SO ke jalur invoice

```php
public function processSoToInvoice(string $soNumber): array
```

**Input:**
- `$soNumber`: SO number (e.g., "SO/CRC/20/113880-HH")

**Output:**
```php
[
    'success' => true,
    'message' => "SO {$soNumber} berhasil diproses ke jalur invoice",
    'order_code_h' => "TGU0011-TOr-202602-0001",
    'invoice_header_id' => 123,
    'total_items' => 5
]
```

**Process:**
1. Ambil semua rows SO dari `so_heads` (status 'pending' atau 'sent')
2. Generate `order_code_h` (format: TGU0011-TOr-202602-0001)
3. **Generate `invoice_number`** (format: INV-TGU0011-260203-0001)
4. Insert ke `so_invoice_h` dengan:
   - `invoice_status` = 'GENERATED'
   - `invoice_date` = tanggal sekarang
   - `invoice_generated_at` = timestamp sekarang
5. Insert detail per SKU ke `so_invoice_d`
6. Update `so_heads.upload_status` = 'sent_to_invoice'

#### Method: batchProcessToInvoice()

**Purpose:** Proses multiple SO ke jalur invoice

```php
public function batchProcessToInvoice(array $soNumbers): array
```

**Input:**
- `$soNumbers`: Array of SO numbers (unique, no duplicates)

**Output:**
```php
[
    'success' => [
        ['so_number' => 'SO/XXX/...', 'order_code_h' => 'TGU0011-TOr-...'],
        ...
    ],
    'failed' => [
        ['so_number' => 'SO/XXX/...', 'error' => 'Error message'],
        ...
    ]
]
```

**Important:** Input harus sudah di-deduplicate untuk menghindari error "sudah diproses"

---

## 🎯 BUSINESS LOGIC

### Deduplication

**Problem:** Satu SO bisa punya multiple rows (multiple SKU). Jika kita kirim array `so_number` tanpa deduplicate, akan ada duplicate processing.

**Solution:**
```php
// app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php
$uniqueSoNumbers = $cleanRecords->pluck('so_number')->unique()->values()->toArray();
$invoiceResults = $invoiceService->batchProcessToInvoice($uniqueSoNumbers);
```

### Status Management

**Status Flow:**
```
pending → sent (by SoSyncService) → sent_to_invoice (by SoInvoiceService)
```

**Query Filter:**
```php
// Accept both 'pending' and 'sent' status for invoice processing
$soItems = SoHead::where('so_number', $soNumber)
    ->whereIn('upload_status', ['pending', 'sent'])
    ->get();
```

### Table Visibility

**Hide dari tabel:** SO dengan status 'sent' atau 'sent_to_invoice' tidak ditampilkan

```php
// app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php
$query->where(function ($q) {
    $q->whereNull('upload_status')
      ->orWhereNotIn('upload_status', ['sent', 'sent_to_invoice']);
});
```

---

## 📢 NOTIFICATION SYSTEM

### Notifikasi Invoice Berhasil

```
📄 Invoice Berhasil Dibuat
Berhasil membuat 3 invoice:

• SO/CRC/20/113875-HH → TGU0008-TOr-202602-0004
• SO/CRC/20/113876-HH → TGU0008-TOr-202602-0005
• SO/CRC/20/113877-HH → TGU0008-TOr-202602-0006
```

**Implementasi:**
```php
$invoiceSuccessList = collect($invoiceResults['success'])
    ->take(5)
    ->map(fn($e) => "• {$e['so_number']} → {$e['order_code_h']}")
    ->implode("\n");

Notification::make()
    ->title('📄 Invoice Berhasil Dibuat')
    ->body("Berhasil membuat {$invoiceSuccess} invoice:\n\n{$invoiceSuccessList}")
    ->success()
    ->persistent()
    ->send();
```

### Notifikasi Invoice Gagal

```
⚠️ Beberapa Invoice Gagal Dibuat
Gagal membuat invoice: 2

• SO/CRC/20/113880-HH: Stock tidak tersedia
• SO/CRC/20/113881-HH: Credit limit exceeded
```

### Notifikasi Summary

```
✅ Kirim ke RCM Berhasil (Dual-Path)
ORDERTAKE - HEAD: 5 | DETAIL: 15 | PRODUCT: 15
INVOICE - Sukses: 5, Gagal: 0

Total Records Sukses: 5
```

---

## 🔐 CREDIT LIMIT HANDLING

### Real-Time Data (No Cache)

**Update:** Cache untuk credit limit sudah dihapus untuk memastikan data selalu real-time

```php
// app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php
public static function getCachedCreditLimitData(string $retailerCode): array
{
    // No cache - langsung query ke database
    try {
        $retailer = DB::connection('sqlsrv_tgu')
            ->table('tgu_ms_retailer')
            ->where('code', $retailerCode)
            ->select([
                DB::raw('CAST(ISNULL(credit_limit, 0) AS DECIMAL(18,2)) as credit_limit'),
            ])
            ->first();
        
        return [
            'credit_limit' => (float) ($retailer->credit_limit ?? 0),
            'to_be_credit_checked' => true,
            'credit_terms' => '',
        ];
    } catch (\Throwable $e) {
        return [
            'credit_limit' => 0,
            'to_be_credit_checked' => false,
            'credit_terms' => '',
        ];
    }
}
```

**Keuntungan:**
- ✅ Data credit limit selalu terbaru dari tabel `tgu_ms_retailer`
- ✅ Tidak ada delay karena cache
- ✅ Konsisten dengan data master

**Trade-off:**
- ⚠️ Sedikit lebih lambat (query ke SQL Server setiap kali)
- ✅ Acceptable karena credit check tidak dilakukan terlalu sering

---

## 🧪 TESTING CHECKLIST

### Unit Test

- [ ] `generateInvoiceNumberForNewOrder()` generates correct format
- [ ] Invoice number sequence increments correctly
- [ ] Deduplication works for multiple SKU with same SO
- [ ] Status changes correctly after processing

### Integration Test

- [ ] SO dapat dikirim ke kedua jalur (ordertake + invoice)
- [ ] Invoice number unique per area per hari
- [ ] Notifikasi muncul dengan informasi yang benar
- [ ] SO hilang dari tabel setelah berhasil dikirim

### Manual Test

1. Upload CSV dengan multiple SO
2. Pilih SO dan klik "Kirim ke RCM"
3. Verifikasi notifikasi muncul dengan detail invoice
4. Check `so_invoice_h` untuk invoice number
5. Check `so_invoice_d` untuk detail per SKU
6. Verifikasi SO hilang dari tabel `so_heads`

---

## 🐛 TROUBLESHOOTING

### Error: "SO tidak ditemukan atau sudah diproses"

**Cause:** SO sudah memiliki status selain 'pending' atau 'sent'

**Solution:** 
- Cek `so_heads.upload_status`
- Pastikan query di `SoInvoiceService` accept status yang tepat

### Error: "Duplicate entry for invoice_number"

**Cause:** Race condition dalam generate invoice number

**Solution:**
- Database sudah punya UNIQUE constraint
- Retry logic bisa ditambahkan jika diperlukan

### SO masih muncul di tabel setelah dikirim

**Cause:** Filter tabel tidak exclude status 'sent_to_invoice'

**Solution:**
- Sudah diperbaiki dengan `whereNotIn(['sent', 'sent_to_invoice'])`

### Multiple error "sudah diproses" untuk SO yang sama

**Cause:** SO number tidak di-deduplicate sebelum batch process

**Solution:**
- Sudah diperbaiki dengan `->unique()` pada SO number array

---

## 📝 CHANGELOG

### 2026-02-03
- ✅ Implemented dual-path system (Ordertake + Invoice)
- ✅ Auto-generate invoice number (INV-{area}-{YYMMDD}-{seq})
- ✅ Added invoice status tracking (GENERATED, SENT, FAILED)
- ✅ Removed cache for credit limit (real-time data)
- ✅ Fixed array to string conversion errors
- ✅ Added detailed notifications for invoice creation
- ✅ Implemented SO number deduplication
- ✅ Updated table filter to hide sent invoices

---

## 📚 RELATED DOCUMENTATION

- [INVOICE_GENERATION_ANALYSIS.md](./INVOICE_GENERATION_ANALYSIS.md) - Analisis invoice generation
- [ordertake_invoice_flow_report.md](./ordertake_invoice_flow_report.md) - Research report ordertake to invoice
- [so_sync_documentation.md](./so_sync_documentation.md) - SO sync service documentation
- [DATABASE_TABLES.md](./DATABASE_TABLES.md) - Database schema documentation

---

**Last Updated:** 3 Februari 2026  
**Version:** 1.0  
**Status:** Active
