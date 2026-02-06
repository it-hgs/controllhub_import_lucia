# Balance Sheet Module

## ⚠️ ISOLATION WARNING

```
╔═══════════════════════════════════════════════════════════════════╗
║                                                                    ║
║   🚨 MODULE INI TERISOLASI - JANGAN CAMPUR DENGAN MODUL LAIN 🚨  ║
║                                                                    ║
║   • Semua file modul ini ada di: app/Modules/BalanceSheet/        ║
║   • Database tables prefix: bs_                                    ║
║   • Namespace: App\Modules\BalanceSheet\                          ║
║                                                                    ║
║   DILARANG import dari:                                           ║
║   • App\Models\SoHead                                              ║
║   • App\Models\ArCustomer                                          ║
║   • App\Filament\Resources\SoHeads\*                              ║
║   • App\Filament\Resources\ArCustomer\*                           ║
║                                                                    ║
╚═══════════════════════════════════════════════════════════════════╝
```

---

## 📋 Overview

Modul Balance Sheet adalah modul akuntansi untuk mengelola:
- Chart of Accounts (COA)
- Journal Entries (Jurnal Umum)
- General Ledger
- Trial Balance
- Balance Sheet Report
- Profit & Loss Report

---

## 🗃️ Database Schema

### ERD

```
┌─────────────────┐       ┌──────────────────────┐
│ bs_coa_categories│       │      bs_periods      │
├─────────────────┤       ├──────────────────────┤
│ id              │       │ id                   │
│ code            │       │ name                 │
│ name            │       │ start_date           │
│ type            │       │ end_date             │
│ parent_id       │       │ is_closed            │
└────────┬────────┘       └──────────┬───────────┘
         │                           │
         │ 1:N                       │ 1:N
         ▼                           │
┌─────────────────┐                  │
│     bs_coa      │                  │
├─────────────────┤                  │
│ id              │                  │
│ category_id (FK)│                  │
│ code            │                  │
│ name            │                  │
│ type            │ (Asset/Liability/Equity/Revenue/Expense)
│ normal_balance  │ (Debit/Credit)
│ is_active       │                  │
│ parent_id       │                  │
└────────┬────────┘                  │
         │                           │
         │ 1:N                       │
         ▼                           │
┌──────────────────────┐             │
│  bs_journal_entries  │             │
├──────────────────────┤             │
│ id                   │             │
│ entry_number         │             │
│ entry_date           │             │
│ period_id (FK)       │◄────────────┘
│ description          │
│ reference_type       │
│ reference_id         │
│ status               │ (Draft/Posted/Void)
│ posted_at            │
│ posted_by            │
│ created_by           │
└──────────┬───────────┘
           │
           │ 1:N
           ▼
┌──────────────────────┐
│   bs_journal_lines   │
├──────────────────────┤
│ id                   │
│ journal_entry_id (FK)│
│ coa_id (FK)          │
│ description          │
│ debit                │
│ credit               │
└──────────────────────┘

┌──────────────────────┐
│ bs_account_balances  │
├──────────────────────┤
│ id                   │
│ coa_id (FK)          │
│ period_id (FK)       │
│ opening_balance      │
│ debit_total          │
│ credit_total         │
│ closing_balance      │
└──────────────────────┘
```

---

## 📊 COA Types & Normal Balance

### Account Types

| Type | Description | Normal Balance |
|------|-------------|----------------|
| `asset` | Aset | Debit |
| `liability` | Kewajiban | Credit |
| `equity` | Modal | Credit |
| `revenue` | Pendapatan | Credit |
| `expense` | Beban | Debit |

### COA Structure Example

```
1xxx - ASET
  1100 - Kas & Bank
    1101 - Kas Besar
    1102 - Bank BCA
    1103 - Bank Mandiri
  1200 - Piutang
    1201 - Piutang Dagang
    1202 - Piutang Karyawan
  1300 - Persediaan
    1301 - Persediaan Barang Dagang
  1400 - Aset Tetap
    1401 - Kendaraan
    1402 - Peralatan

2xxx - KEWAJIBAN
  2100 - Hutang Jangka Pendek
    2101 - Hutang Dagang
    2102 - Hutang Gaji
  2200 - Hutang Jangka Panjang
    2201 - Hutang Bank

3xxx - MODAL
  3100 - Modal Pemilik
  3200 - Laba Ditahan

4xxx - PENDAPATAN
  4100 - Penjualan
    4101 - Penjualan Barang
    4102 - Diskon Penjualan (contra)
  4200 - Pendapatan Lain

5xxx - BEBAN
  5100 - Harga Pokok Penjualan
  5200 - Beban Operasional
    5201 - Beban Gaji
    5202 - Beban Sewa
    5203 - Beban Listrik
  5300 - Beban Lain-lain
```

---

## 🔄 Journal Entry Flow

### Double-Entry Bookkeeping Rule

```
╔══════════════════════════════════════════════════╗
║                                                   ║
║   Total Debit = Total Credit (WAJIB BALANCE)    ║
║                                                   ║
╚══════════════════════════════════════════════════╝
```

### Journal Entry Lifecycle

```
   ┌─────────┐     ┌─────────┐     ┌─────────┐
   │  DRAFT  │ ──► │ POSTED  │ ──► │  VOID   │
   └─────────┘     └─────────┘     └─────────┘
       │               │               │
       │               │               │
   Bisa edit      Tidak bisa      Jurnal
   Belum masuk    edit, sudah     dibatalkan
   ke ledger      masuk ledger    
```

### Contoh Journal Entry

**Penjualan Kredit Rp 1.000.000:**

| Akun | Debit | Credit |
|------|-------|--------|
| 1201 - Piutang Dagang | 1.000.000 | - |
| 4101 - Penjualan Barang | - | 1.000.000 |
| **TOTAL** | **1.000.000** | **1.000.000** |

---

## 🛠️ Services

### JournalService

```php
// Create journal entry
JournalService::create([
    'entry_date' => '2026-02-02',
    'description' => 'Penjualan ke Customer A',
    'reference_type' => 'invoice',
    'reference_id' => 123,
    'lines' => [
        ['coa_code' => '1201', 'debit' => 1000000, 'credit' => 0],
        ['coa_code' => '4101', 'debit' => 0, 'credit' => 1000000],
    ]
]);

// Post journal
JournalService::post($journalEntryId);

// Void journal
JournalService::void($journalEntryId, 'Alasan void');
```

### BalanceSheetService

```php
// Get account balance
$balance = BalanceSheetService::getAccountBalance('1101', '2026-01');

// Generate balance sheet
$report = BalanceSheetService::generate('2026-01-31');

// Generate trial balance
$trialBalance = BalanceSheetService::trialBalance('2026-01');
```

---

## 📱 Filament UI

### Navigation Structure

```
📊 Balance Sheet (Module)
├── 📁 Master Data
│   ├── Chart of Accounts
│   └── COA Categories
├── 📝 Transactions
│   └── Journal Entries
└── 📈 Reports
    ├── General Ledger
    ├── Trial Balance
    ├── Balance Sheet
    └── Profit & Loss
```

---

## 🔗 Integration dengan Modul Lain

### Event-Based Integration

Modul lain dapat trigger jurnal via Events:

```php
// Di modul AR (saat invoice paid)
event(new \App\Events\Finance\InvoicePaid([
    'invoice_id' => 123,
    'amount' => 1000000,
    'payment_method' => 'bank_transfer',
    'bank_account' => 'BCA',
]));

// Balance Sheet Module akan listen dan create jurnal otomatis
```

### Available Events (untuk modul lain trigger)

| Event | Description | Data Required |
|-------|-------------|---------------|
| `InvoicePaid` | Invoice dibayar | invoice_id, amount, payment_method |
| `SalesCreated` | Penjualan baru | invoice_id, amount, customer_id |
| `PurchaseCreated` | Pembelian baru | po_id, amount, supplier_id |
| `ExpenseRecorded` | Beban dicatat | expense_type, amount, description |

---

## 📝 API Contracts (untuk modul lain)

```php
// Interface yang bisa dipakai modul lain
interface BalanceSheetContract
{
    public function getAccountBalance(string $coaCode, ?string $period = null): float;
    public function createJournalEntry(array $data): JournalEntry;
    public function getTrialBalance(string $period): array;
}
```

---

## 🗓️ Version History

| Date | Version | Changes |
|------|---------|---------|
| 2026-02-02 | 1.0.0 | Initial module setup |

