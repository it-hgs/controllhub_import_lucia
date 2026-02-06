# Balance Sheet Module - Planning Document

```
╔═══════════════════════════════════════════════════════════════════════════╗
║                                                                            ║
║   📊 BALANCE SHEET MODULE PLANNING                                        ║
║                                                                            ║
║   Status: 📝 DRAFT - MENUNGGU REVIEW                                      ║
║   Author: AI Assistant                                                    ║
║   Date: 2026-02-02                                                        ║
║                                                                           ║
║   ⚠️ JANGAN BUAT MIGRATION SEBELUM DOCUMENT INI DI-APPROVE!              ║
║                                                                           ║
╚═══════════════════════════════════════════════════════════════════════════╝
```

---

## 1. Overview

### 1.1 Tujuan Modul

Modul Balance Sheet adalah sistem akuntansi untuk:
- Mengelola Chart of Accounts (COA)
- Mencatat transaksi dalam bentuk Journal Entry (Double-Entry Bookkeeping)
- Menghasilkan laporan keuangan (Balance Sheet, P&L, Trial Balance)

### 1.2 Target User

- Finance/Accounting Team
- Management (view reports)

### 1.3 Key Features

| No | Feature | Priority | Status |
|----|---------|----------|--------|
| 1 | Chart of Accounts Management | HIGH | Planned |
| 2 | Journal Entry CRUD | HIGH | Planned |
| 3 | Journal Posting | HIGH | Planned |
| 4 | General Ledger Report | HIGH | Planned |
| 5 | Trial Balance Report | HIGH | Planned |
| 6 | Balance Sheet Report | HIGH | Planned |
| 7 | Profit & Loss Report | MEDIUM | Planned |
| 8 | Period Management | MEDIUM | Planned |
| 9 | Auto Journal from Events | LOW | Future |
| 10 | Budget vs Actual | LOW | Future |

---

## 2. Scope

### 2.1 IN SCOPE ✅

| Area | Details |
|------|---------|
| Chart of Accounts | CRUD, hierarchical structure, categories |
| Journal Entries | Create, edit (draft), post, void |
| Periods | Fiscal periods, close period |
| Reports | General Ledger, Trial Balance, Balance Sheet, P&L |
| Double-Entry | Debit = Credit validation |
| Audit Trail | Created by, posted by, timestamps |

### 2.2 OUT OF SCOPE ❌

| Area | Reason |
|------|--------|
| Invoice Management | Handled by AR/AP module |
| Payment Processing | Handled by Finance module |
| Bank Reconciliation | Future enhancement |
| Multi-Currency | Future enhancement |
| Consolidation | Future enhancement |
| Tax Calculation | Future enhancement |

---

## 3. Entities & ERD

### 3.1 Entity List

| No | Entity | Table Name | Description |
|----|--------|------------|-------------|
| 1 | CoaCategory | `bs_coa_categories` | Kategori pengelompokan COA |
| 2 | Coa | `bs_coa` | Chart of Accounts (Daftar Akun) |
| 3 | Period | `bs_periods` | Periode akuntansi |
| 4 | JournalEntry | `bs_journal_entries` | Header jurnal |
| 5 | JournalLine | `bs_journal_lines` | Detail jurnal (debit/credit) |
| 6 | AccountBalance | `bs_account_balances` | Saldo per akun per periode |

### 3.2 ERD Diagram

```
┌─────────────────────────┐
│   bs_coa_categories     │
├─────────────────────────┤
│ PK id                   │
│    parent_id → self     │
│    code                 │
│    name                 │
│    description          │
│    sort_order           │
│    created_at           │
│    updated_at           │
│    deleted_at           │
└───────────┬─────────────┘
            │
            │ 1:N
            ▼
┌─────────────────────────┐         ┌─────────────────────────┐
│        bs_coa           │         │      bs_periods         │
├─────────────────────────┤         ├─────────────────────────┤
│ PK id                   │         │ PK id                   │
│ FK category_id          │         │    name                 │
│    parent_id → self     │         │    code (YYYY-MM)       │
│    code (UNIQUE)        │         │    start_date           │
│    name                 │         │    end_date             │
│    type                 │         │    is_closed            │
│    normal_balance       │         │    closed_at            │
│    description          │         │    closed_by            │
│    is_active            │         │    created_at           │
│    is_header            │         │    updated_at           │
│    level                │         └───────────┬─────────────┘
│    created_at           │                     │
│    updated_at           │                     │
│    deleted_at           │                     │
└───────────┬─────────────┘                     │
            │                                   │
            │ 1:N                               │ 1:N
            │                                   │
            │         ┌─────────────────────────┼───────────────┐
            │         │                         │               │
            │         ▼                         ▼               │
            │  ┌─────────────────────────────────────────┐      │
            │  │        bs_journal_entries               │      │
            │  ├─────────────────────────────────────────┤      │
            │  │ PK id                                   │      │
            │  │    entry_number (UNIQUE)                │      │
            │  │    entry_date                           │      │
            │  │ FK period_id                            │      │
            │  │    description                          │      │
            │  │    reference_type (nullable)            │      │
            │  │    reference_id (nullable)              │      │
            │  │    status (draft/posted/void)           │      │
            │  │    posted_at                            │      │
            │  │    posted_by                            │      │
            │  │    voided_at                            │      │
            │  │    voided_by                            │      │
            │  │    void_reason                          │      │
            │  │    created_by                           │      │
            │  │    created_at                           │      │
            │  │    updated_at                           │      │
            │  │    deleted_at                           │      │
            │  └───────────┬─────────────────────────────┘      │
            │              │                                    │
            │              │ 1:N                                │
            │              ▼                                    │
            │  ┌─────────────────────────────────────────┐      │
            │  │        bs_journal_lines                 │      │
            │  ├─────────────────────────────────────────┤      │
            │  │ PK id                                   │      │
            └──│ FK journal_entry_id                     │      │
               │ FK coa_id                               │      │
               │    description (nullable)               │      │
               │    debit (decimal 18,2)                 │      │
               │    credit (decimal 18,2)                │      │
               │    created_at                           │      │
               │    updated_at                           │      │
               └─────────────────────────────────────────┘      │
                                                                │
            ┌───────────────────────────────────────────────────┘
            │
            ▼
┌─────────────────────────────────────────┐
│        bs_account_balances              │
├─────────────────────────────────────────┤
│ PK id                                   │
│ FK coa_id                               │
│ FK period_id                            │
│    opening_balance (decimal 18,2)       │
│    debit_total (decimal 18,2)           │
│    credit_total (decimal 18,2)          │
│    closing_balance (decimal 18,2)       │
│    created_at                           │
│    updated_at                           │
│    UNIQUE(coa_id, period_id)            │
└─────────────────────────────────────────┘
```

---

## 4. Business Rules

### 4.1 Chart of Accounts (COA)

| No | Rule | Description |
|----|------|-------------|
| BR-COA-01 | Code Unique | Kode COA harus unik |
| BR-COA-02 | Code Format | Kode 4 digit: 1xxx=Asset, 2xxx=Liability, 3xxx=Equity, 4xxx=Revenue, 5xxx=Expense |
| BR-COA-03 | Normal Balance | Asset & Expense = Debit; Liability, Equity & Revenue = Credit |
| BR-COA-04 | Cannot Delete Used | COA yang sudah ada transaksi tidak bisa dihapus (soft delete only) |
| BR-COA-05 | Header vs Detail | Header account tidak bisa digunakan di journal, hanya untuk grouping |

### 4.2 Journal Entry

| No | Rule | Description |
|----|------|-------------|
| BR-JRN-01 | Balance Required | Total Debit HARUS = Total Credit |
| BR-JRN-02 | Min 2 Lines | Minimal 2 baris (1 debit, 1 credit) |
| BR-JRN-03 | Draft Editable | Journal draft bisa diedit |
| BR-JRN-04 | Posted Locked | Journal posted TIDAK bisa diedit |
| BR-JRN-05 | Void Only Posted | Hanya journal posted yang bisa di-void |
| BR-JRN-06 | Void Reason Required | Void harus ada alasan |
| BR-JRN-07 | Period Check | Tidak bisa post ke period yang sudah closed |
| BR-JRN-08 | Auto Number | Nomor jurnal auto-generate: JRN/YYYYMM/XXXX |

### 4.3 Period

| No | Rule | Description |
|----|------|-------------|
| BR-PER-01 | No Overlap | Period tidak boleh overlap |
| BR-PER-02 | Sequential Close | Period harus ditutup berurutan |
| BR-PER-03 | Closed is Locked | Tidak bisa post/void journal di period closed |

### 4.4 Account Balance

| No | Rule | Description |
|----|------|-------------|
| BR-BAL-01 | Auto Calculate | Closing balance dihitung otomatis saat posting |
| BR-BAL-02 | Opening = Previous Closing | Opening balance = closing balance period sebelumnya |
| BR-BAL-03 | Formula Debit | Jika normal balance Debit: Closing = Opening + Debit - Credit |
| BR-BAL-04 | Formula Credit | Jika normal balance Credit: Closing = Opening + Credit - Debit |

---

## 5. Database Schema (Detail)

### 5.1 Table: bs_coa_categories

```sql
CREATE TABLE bs_coa_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id BIGINT UNSIGNED NULL,
    code VARCHAR(10) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (parent_id) REFERENCES bs_coa_categories(id) ON DELETE SET NULL,
    UNIQUE KEY uk_coa_categories_code (code)
);
```

### 5.2 Table: bs_coa

```sql
CREATE TABLE bs_coa (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NULL,
    parent_id BIGINT UNSIGNED NULL,
    code VARCHAR(10) NOT NULL,
    name VARCHAR(150) NOT NULL,
    type ENUM('asset', 'liability', 'equity', 'revenue', 'expense') NOT NULL,
    normal_balance ENUM('debit', 'credit') NOT NULL,
    description TEXT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    is_header BOOLEAN DEFAULT FALSE,
    level TINYINT DEFAULT 1,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (category_id) REFERENCES bs_coa_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (parent_id) REFERENCES bs_coa(id) ON DELETE SET NULL,
    UNIQUE KEY uk_coa_code (code),
    INDEX idx_coa_type (type),
    INDEX idx_coa_active (is_active)
);
```

### 5.3 Table: bs_periods

```sql
CREATE TABLE bs_periods (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(7) NOT NULL COMMENT 'YYYY-MM',
    name VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_closed BOOLEAN DEFAULT FALSE,
    closed_at TIMESTAMP NULL,
    closed_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uk_periods_code (code),
    INDEX idx_periods_dates (start_date, end_date)
);
```

### 5.4 Table: bs_journal_entries

```sql
CREATE TABLE bs_journal_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entry_number VARCHAR(30) NOT NULL,
    entry_date DATE NOT NULL,
    period_id BIGINT UNSIGNED NULL,
    description TEXT NOT NULL,
    reference_type VARCHAR(50) NULL COMMENT 'invoice, payment, adjustment, etc',
    reference_id BIGINT UNSIGNED NULL,
    status ENUM('draft', 'posted', 'void') DEFAULT 'draft',
    posted_at TIMESTAMP NULL,
    posted_by BIGINT UNSIGNED NULL,
    voided_at TIMESTAMP NULL,
    voided_by BIGINT UNSIGNED NULL,
    void_reason TEXT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (period_id) REFERENCES bs_periods(id) ON DELETE RESTRICT,
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    UNIQUE KEY uk_journal_number (entry_number),
    INDEX idx_journal_date (entry_date),
    INDEX idx_journal_status (status),
    INDEX idx_journal_reference (reference_type, reference_id)
);
```

### 5.5 Table: bs_journal_lines

```sql
CREATE TABLE bs_journal_lines (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_entry_id BIGINT UNSIGNED NOT NULL,
    coa_id BIGINT UNSIGNED NOT NULL,
    description VARCHAR(255) NULL,
    debit DECIMAL(18,2) DEFAULT 0,
    credit DECIMAL(18,2) DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (journal_entry_id) REFERENCES bs_journal_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (coa_id) REFERENCES bs_coa(id) ON DELETE RESTRICT,
    INDEX idx_journal_lines_coa (coa_id),
    INDEX idx_journal_lines_amounts (debit, credit)
);
```

### 5.6 Table: bs_account_balances

```sql
CREATE TABLE bs_account_balances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coa_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    opening_balance DECIMAL(18,2) DEFAULT 0,
    debit_total DECIMAL(18,2) DEFAULT 0,
    credit_total DECIMAL(18,2) DEFAULT 0,
    closing_balance DECIMAL(18,2) DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    
    FOREIGN KEY (coa_id) REFERENCES bs_coa(id) ON DELETE CASCADE,
    FOREIGN KEY (period_id) REFERENCES bs_periods(id) ON DELETE CASCADE,
    UNIQUE KEY uk_account_balance (coa_id, period_id),
    INDEX idx_balance_period (period_id)
);
```

---

## 6. API/Service Contracts

### 6.1 JournalServiceContract

```php
interface JournalServiceContract
{
    // Create new journal entry (draft)
    public function create(array $data): JournalEntry;
    
    // Update draft journal
    public function update(int $id, array $data): JournalEntry;
    
    // Post journal (make permanent)
    public function post(int $id): JournalEntry;
    
    // Void posted journal
    public function void(int $id, string $reason): JournalEntry;
    
    // Validate balance
    public function validateBalance(array $lines): bool;
    
    // Generate entry number
    public function generateNumber(): string;
}
```

### 6.2 BalanceSheetServiceContract

```php
interface BalanceSheetServiceContract
{
    // Get single account balance
    public function getAccountBalance(string $coaCode, ?string $period = null): float;
    
    // Get trial balance report
    public function getTrialBalance(string $period): array;
    
    // Get general ledger for an account
    public function getGeneralLedger(string $coaCode, string $startDate, string $endDate): array;
    
    // Generate balance sheet report
    public function generateBalanceSheet(string $asOfDate): array;
    
    // Generate profit & loss report
    public function generateProfitLoss(string $startDate, string $endDate): array;
    
    // Recalculate account balances for period
    public function recalculateBalances(string $period): void;
}
```

### 6.3 PeriodServiceContract

```php
interface PeriodServiceContract
{
    // Create new period
    public function create(string $code, string $name, string $startDate, string $endDate): Period;
    
    // Close period
    public function close(int $periodId): Period;
    
    // Get current period
    public function getCurrentPeriod(): ?Period;
    
    // Check if period is open
    public function isOpen(int $periodId): bool;
}
```

---

## 7. UI/UX Flow

### 7.1 Navigation Structure

```
📊 Balance Sheet (Sidebar Menu)
│
├── 📁 Master Data
│   ├── Chart of Accounts      → /balance-sheet/coa
│   └── COA Categories         → /balance-sheet/coa-categories
│
├── 📝 Transactions
│   └── Journal Entries        → /balance-sheet/journals
│       ├── List               → /balance-sheet/journals
│       ├── Create             → /balance-sheet/journals/create
│       └── View/Edit          → /balance-sheet/journals/{id}
│
├── 📆 Period
│   └── Manage Periods         → /balance-sheet/periods
│
└── 📈 Reports
    ├── General Ledger         → /balance-sheet/reports/general-ledger
    ├── Trial Balance          → /balance-sheet/reports/trial-balance
    ├── Balance Sheet          → /balance-sheet/reports/balance-sheet
    └── Profit & Loss          → /balance-sheet/reports/profit-loss
```

### 7.2 User Flows

#### Flow 1: Create Journal Entry

```
┌─────────┐     ┌───────────────┐     ┌────────────────┐     ┌─────────┐
│  Start  │ ──► │ Click "Create │ ──► │ Fill Header:   │ ──► │ Add     │
│         │     │ Journal"      │     │ - Date         │     │ Lines   │
└─────────┘     └───────────────┘     │ - Description  │     └────┬────┘
                                      └────────────────┘          │
                                                                  ▼
┌─────────┐     ┌───────────────┐     ┌────────────────┐     ┌─────────────┐
│  Done   │ ◄── │ Journal Saved │ ◄── │ Validate       │ ◄── │ For each    │
│ (Draft) │     │ as Draft      │     │ Debit=Credit   │     │ line:       │
└─────────┘     └───────────────┘     └────────────────┘     │ - Account   │
                                                             │ - Debit/Cre │
                                                             └─────────────┘
```

#### Flow 2: Post Journal

```
┌─────────┐     ┌───────────────┐     ┌────────────────┐     ┌─────────────┐
│  View   │ ──► │ Click "Post"  │ ──► │ Confirm Dialog │ ──► │ Update      │
│ Journal │     │ Button        │     │ "Are you sure?"│     │ Status to   │
│ (Draft) │     │               │     │                │     │ Posted      │
└─────────┘     └───────────────┘     └────────────────┘     └──────┬──────┘
                                                                    │
                                                                    ▼
┌─────────┐     ┌───────────────┐     ┌────────────────────────────────────┐
│  Done   │ ◄── │ Show Success  │ ◄── │ Update Account Balances            │
│         │     │ Notification  │     │ (Recalculate for affected accounts)│
└─────────┘     └───────────────┘     └────────────────────────────────────┘
```

---

## 8. Integration Points

### 8.1 Events (Modul Lain → Balance Sheet)

| Event | Source Module | Action in Balance Sheet |
|-------|---------------|------------------------|
| `InvoiceCreated` | Sales/AR | Create journal: DR Piutang, CR Penjualan |
| `InvoicePaid` | Finance | Create journal: DR Kas/Bank, CR Piutang |
| `PurchaseCreated` | Purchase/AP | Create journal: DR Pembelian, CR Hutang |
| `PurchasePaid` | Finance | Create journal: DR Hutang, CR Kas/Bank |
| `ExpenseRecorded` | Finance | Create journal: DR Beban, CR Kas/Bank |

### 8.2 Contracts (Balance Sheet → Modul Lain)

| Contract | Consumer Module | Purpose |
|----------|-----------------|---------|
| `getAccountBalance()` | Dashboard | Show cash/bank balance |
| `getTrialBalance()` | Reports | Financial summary |

### 8.3 Integration Rules

```
╔═══════════════════════════════════════════════════════════════════╗
║                                                                   ║
║   KOMUNIKASI ANTAR MODUL HANYA VIA:                               ║
║   1. Events & Listeners                                           ║
║   2. Service Contracts                                            ║
║                                                                   ║
║   DILARANG:                                                       ║
║   • Import Model langsung                                         ║
║   • Query table langsung                                          ║
║   • Eloquent relationship cross-module                            ║
║                                                                   ║
╚═══════════════════════════════════════════════════════════════════╝
```

---

## 9. Migration Plan

### 9.1 Migration Files (Urutan)

| Order | Migration File | Description |
|-------|----------------|-------------|
| 1 | `2026_02_02_000001_create_bs_coa_categories_table` | Kategori COA |
| 2 | `2026_02_02_000002_create_bs_coa_table` | Chart of Accounts |
| 3 | `2026_02_02_000003_create_bs_periods_table` | Periode akuntansi |
| 4 | `2026_02_02_000004_create_bs_journal_entries_table` | Header jurnal |
| 5 | `2026_02_02_000005_create_bs_journal_lines_table` | Detail jurnal |
| 6 | `2026_02_02_000006_create_bs_account_balances_table` | Saldo akun |

### 9.2 Seeder (Initial Data)

| Seeder | Description |
|--------|-------------|
| `BsCoaCategorySeeder` | Default categories |
| `BsCoaSeeder` | Default COA structure |
| `BsPeriodSeeder` | Current year periods |

---

## 10. Implementation Phases

### Phase 1: Foundation (Week 1)

- [ ] Create migrations
- [ ] Create models
- [ ] Create seeders
- [ ] Run migrations & seeders

### Phase 2: Master Data (Week 1-2)

- [ ] COA Categories Resource
- [ ] COA Resource
- [ ] Period Resource

### Phase 3: Journal (Week 2-3)

- [ ] JournalEntry Resource
- [ ] JournalLine management
- [ ] Post/Void functionality
- [ ] Balance calculation

### Phase 4: Reports (Week 3-4)

- [ ] General Ledger Report
- [ ] Trial Balance Report
- [ ] Balance Sheet Report
- [ ] Profit & Loss Report

### Phase 5: Integration (Week 4+)

- [ ] Event listeners
- [ ] Auto journal creation
- [ ] Dashboard widgets

---

## 11. Questions & Decisions Needed

| No | Question | Status | Decision |
|----|----------|--------|----------|
| 1 | Apakah perlu multi-company? | ❓ Pending | - |
| 2 | Apakah perlu multi-currency? | ❓ Pending | - |
| 3 | Format COA code (4 digit atau lebih)? | ❓ Pending | - |
| 4 | Apakah auto-create journal dari invoice? | ❓ Pending | - |
| 5 | Siapa yang bisa posting journal? | ❓ Pending | - |

---

## 12. Approval

| Role | Name | Date | Status |
|------|------|------|--------|
| Product Owner | - | - | ⏳ Pending |
| Tech Lead | - | - | ⏳ Pending |
| Developer | AI Assistant | 2026-02-02 | ✅ Drafted |

---

## 📝 Revision History

| Date | Version | Changes | Author |
|------|---------|---------|--------|
| 2026-02-02 | 0.1.0 | Initial draft | AI Assistant |

