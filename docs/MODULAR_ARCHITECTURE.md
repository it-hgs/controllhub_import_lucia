# Dome Modular Architecture

## 📋 Overview

Dome menggunakan **Modular Monolith** architecture untuk memisahkan business domain yang berbeda sambil tetap dalam satu codebase.

## 🎯 Tujuan

1. **Separation of Concerns** - Setiap modul fokus pada domain-nya
2. **Maintainability** - Mudah maintain tanpa saling mengganggu
3. **Scalability** - Mudah extract ke microservice jika dibutuhkan
4. **AI-Friendly** - AI dapat memahami batas-batas modul dengan jelas

---

## 📁 Struktur Modul

```
app/
├── Modules/                        # 🔲 SEMUA MODUL BERADA DI SINI
│   │
│   ├── BalanceSheet/              # 📊 Modul Akuntansi (ISOLATED)
│   │   ├── Models/
│   │   ├── Services/
│   │   ├── Filament/
│   │   ├── Events/
│   │   ├── Listeners/
│   │   ├── database/
│   │   │   └── migrations/
│   │   ├── routes/
│   │   ├── config/
│   │   └── Providers/
│   │
│   └── [FutureModule]/            # Modul lain di masa depan
│
├── Filament/                       # 🏠 Core Filament (existing modules)
│   ├── Resources/
│   │   ├── SoHeads/               # Sales Order module
│   │   ├── ArCustomer/            # AR module  
│   │   └── ...
│   └── Pages/
│
├── Models/                         # 🗃️ Core Models (shared/existing)
├── Services/                       # 🔧 Core Services (shared)
└── ...
```

---

## 🚨 ATURAN PENTING (UNTUK AI & DEVELOPER)

### ❌ DILARANG (DO NOT)

1. **JANGAN** import class dari `App\Modules\BalanceSheet\*` ke modul lain (SO, AR, Warehouse)
2. **JANGAN** import class dari modul lain ke `App\Modules\BalanceSheet\*`
3. **JANGAN** membuat relasi Eloquent langsung antar modul
4. **JANGAN** memodifikasi file di `App\Modules\BalanceSheet\*` saat mengerjakan task SO/AR/Warehouse
5. **JANGAN** share database table secara langsung (gunakan Events/Services jika perlu integrasi)

### ✅ DIPERBOLEHKAN (DO)

1. **BOLEH** menggunakan shared utilities dari `App\Services\*` atau `App\Helpers\*`
2. **BOLEH** menggunakan Laravel core (DB, Cache, Log, Auth, dll)
3. **BOLEH** berkomunikasi antar modul via **Events & Listeners**
4. **BOLEH** berkomunikasi antar modul via **API/Service Contracts**
5. **BOLEH** share User model (sebagai cross-cutting concern)

---

## 🔗 Komunikasi Antar Modul

### Pattern yang Digunakan: Events & Listeners

```
[Sales Order Module]                    [Balance Sheet Module]
        │                                       │
        │  ─── InvoicePaidEvent ────────────►  │
        │                                       │
        │                              JournalEntryListener
        │                              (create journal entry)
```

### Contoh Event Integration

```php
// Di Sales Order Module - TRIGGER EVENT
event(new \App\Events\Finance\InvoicePaid($invoice));

// Di Balance Sheet Module - LISTEN & REACT
// App\Modules\BalanceSheet\Listeners\CreateJournalOnInvoicePaid.php
```

### Service Contract (Jika butuh response)

```php
// Contract Interface (di App\Contracts)
interface BalanceSheetServiceContract {
    public function getAccountBalance(string $coaCode): float;
}

// Implementation (di Balance Sheet Module)
// App\Modules\BalanceSheet\Services\BalanceSheetService.php
```

---

## 📊 Modul: Balance Sheet

### Scope

| Termasuk | Tidak Termasuk |
|----------|----------------|
| Chart of Accounts (COA) | Invoice Management |
| Journal Entries | Payment Processing |
| General Ledger | Customer Management |
| Trial Balance | Stock Management |
| Balance Sheet Report | Sales Order |
| Profit & Loss Report | AR/AP Aging |

### Database Tables (Prefix: `bs_`)

| Table | Deskripsi |
|-------|-----------|
| `bs_coa` | Chart of Accounts |
| `bs_coa_categories` | Kategori COA |
| `bs_journal_entries` | Header Jurnal |
| `bs_journal_lines` | Detail Jurnal (Debit/Credit) |
| `bs_account_balances` | Saldo per Akun per Periode |
| `bs_periods` | Periode Akuntansi |

### File Locations

```
app/Modules/BalanceSheet/
├── Models/
│   ├── Coa.php
│   ├── CoaCategory.php
│   ├── JournalEntry.php
│   ├── JournalLine.php
│   ├── AccountBalance.php
│   └── Period.php
├── Services/
│   ├── JournalService.php
│   ├── BalanceSheetService.php
│   ├── TrialBalanceService.php
│   └── GeneralLedgerService.php
├── Filament/
│   ├── Resources/
│   │   ├── CoaResource.php
│   │   └── JournalEntryResource.php
│   ├── Pages/
│   │   ├── BalanceSheetReport.php
│   │   ├── TrialBalance.php
│   │   ├── GeneralLedger.php
│   │   └── ProfitLoss.php
│   └── Widgets/
│       └── AccountingSummaryWidget.php
├── Events/
│   └── JournalPosted.php
├── Listeners/
│   └── UpdateAccountBalance.php
├── database/
│   └── migrations/
│       ├── 2026_02_02_000001_create_bs_coa_categories_table.php
│       ├── 2026_02_02_000002_create_bs_coa_table.php
│       ├── 2026_02_02_000003_create_bs_periods_table.php
│       ├── 2026_02_02_000004_create_bs_journal_entries_table.php
│       ├── 2026_02_02_000005_create_bs_journal_lines_table.php
│       └── 2026_02_02_000006_create_bs_account_balances_table.php
├── routes/
│   └── web.php
├── config/
│   └── balance-sheet.php
└── Providers/
    └── BalanceSheetServiceProvider.php
```

---

## 🏷️ Naming Conventions

### Database

| Type | Convention | Example |
|------|------------|---------|
| Table | `{module_prefix}_{entity}` | `bs_coa`, `bs_journal_entries` |
| Foreign Key | `{entity}_id` | `coa_id`, `journal_entry_id` |
| Index | `{table}_{column}_index` | `bs_coa_code_index` |

### PHP Classes

| Type | Convention | Example |
|------|------------|---------|
| Model | Singular, PascalCase | `Coa`, `JournalEntry` |
| Service | `{Entity}Service` | `JournalService` |
| Event | `{Action}{Entity}` | `JournalPosted` |
| Listener | `{Action}On{Event}` | `UpdateBalanceOnJournalPosted` |

### Filament

| Type | Convention | Example |
|------|------------|---------|
| Resource | `{Model}Resource` | `CoaResource` |
| Page | `{Report}Page` | `BalanceSheetReport` |
| Widget | `{Name}Widget` | `AccountingSummaryWidget` |

---

## 🔒 Isolation Rules Summary

```
┌─────────────────────────────────────────────────────────────┐
│                    DOME APPLICATION                          │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌──────────────┐    Events    ┌──────────────────────┐    │
│  │              │  ─────────►  │                      │    │
│  │  Core App    │              │  Balance Sheet       │    │
│  │  (SO, AR,    │  ◄─────────  │  Module              │    │
│  │   Warehouse) │   Contracts  │  (ISOLATED)          │    │
│  │              │              │                      │    │
│  └──────────────┘              └──────────────────────┘    │
│         │                              │                    │
│         │         Shared               │                    │
│         └──────► Laravel Core ◄────────┘                    │
│                  (DB, Cache,                                │
│                   Auth, Log)                                │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## 📝 Checklist Sebelum Coding

### Untuk AI/Developer yang akan coding modul Balance Sheet:

- [ ] Pastikan file yang diedit ada di `app/Modules/BalanceSheet/`
- [ ] Pastikan migration table memiliki prefix `bs_`
- [ ] Pastikan tidak ada import dari `App\Models\SoHead`, `App\Models\ArCustomer`, dll
- [ ] Gunakan Events jika perlu trigger aksi di modul lain

### Untuk AI/Developer yang akan coding modul lain (SO, AR, Warehouse):

- [ ] **JANGAN** edit file apapun di `app/Modules/BalanceSheet/`
- [ ] Jika perlu data akuntansi, gunakan Event atau Contract
- [ ] Jika perlu integrasi, diskusikan dulu di dokumentasi

---

## 🗓️ Version History

| Date | Version | Changes |
|------|---------|---------|
| 2026-02-02 | 1.0.0 | Initial modular architecture setup |

