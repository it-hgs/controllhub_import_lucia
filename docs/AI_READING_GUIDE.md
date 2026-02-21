# AI Reading Guide - Dome Project

**Last Updated:** 2026-02-18

## 📚 Dokumen yang AI **PASTI BACA** (Priority 1 - Always Read)

Dokumen ini WAJIB dibaca setiap kali AI mulai bekerja dengan project:

### 1. **DEVELOPMENT_RULES.md** ⚠️ (CRITICAL)
- **Kapan:** SELALU, sebelum coding apapun
- **Mengapa:** Berisi workflow wajib (Planning → Document → Review → Migrate → Code) + **MIGRATION APPROVAL RULES**
- **Isi:** 
  - Aturan development workflow (5 phases)
  - Checklist wajib sebelum coding (9 items untuk fitur baru)
  - 7 LARANGAN termasuk **"JANGAN jalankan migration tanpa izin user"**
  - Do's and don'ts
- **Status:** Mandatory untuk semua task
- **⚠️ CRITICAL RULE:** ALWAYS ask user permission before running ANY migration!

### 2. **DATABASE_TABLES.md** 📊 (REFERENCE)
- **Kapan:** Saat query database, membuat migration, atau membaca data
- **Mengapa:** Single source of truth untuk semua tabel (1,360 lines)
- **Isi:** 58+ tabel documented dengan:
  - Table statistics (records, primary keys)
  - ERD relationships (mermaid diagrams)
  - Table categories (Master, Transaction, etc)
  - Key column reference dengan tipe data
- **Coverage:**
  - Master Data (retailer, product, cabang, gudang, rack)
  - Vendor Invoice System (vendor SO, staging, compare, ready)
  - Sales Order System (ordertake RCM)
  - Invoice System (invoice import, draft, main)
  - Payment System (kasir closing, payment gateway)
  - Inventory (stock mutasi rack)
  - Distribution Flow (BKB, picking, dispatch)

### 3. **ARCHITECTURE.md** 🏗️ (FOUNDATION)
- **Kapan:** Saat membuat modul baru atau memahami struktur
- **Mengapa:** Arsitektur modular, service layer pattern, database connections
- **Isi:** 
  - Modular architecture (Invoice, Vendor SO, etc)
  - Service layer structure
  - Database connection strategy (MySQL DOME + SQL Server RCM)
  - Filament integration patterns

### 4. **DEVELOPER_GUIDE.md** 👨‍💻 (TECHNICAL)
- **Kapan:** Saat implementasi teknis (membuat Resource, Page, Widget)
- **Mengapa:** Panduan teknis Laravel 12 + Filament 4 + SQL Server
- **Isi:**
  - Tech stack (PHP 8.2, Laravel 12, Filament 4)
  - Project structure
  - Database connections (mysql, sqlsrv_tgu)
  - Creating Filament Resources/Pages/Widgets
  - SQL Server query patterns
  - N+1 optimization patterns
  - Testing & deployment

---

## 📖 Dokumen yang AI **HARUS BACA** (Priority 2 - Context-Specific)

Dibaca berdasarkan konteks task yang sedang dikerjakan:

### A. Saat Bekerja dengan **Vendor Invoice System**

1. **VENDOR_CSV_IMPORT_DOCUMENTATION.md**
   - Proses import CSV vendor SO
   - Validation rules (retailer, SKU, stock, gantungan)
   - CSV column mapping

2. **VENDOR_TO_RCM_FLOW.md**
   - Flow vendor SO → staging → ready → RCM
   - Workflow approval & send process

3. **VENDOR_SO_VALIDATION_SYSTEM.md**
   - Validation logic detail
   - Error handling & user feedback

4. **INVOICE_STAGING_SYSTEM.md**
   - Staging table structure
   - Invoice generation from vendor SO
   - Approval workflow

5. **COMPARE_CSV_IMPORT_DOCUMENTATION.md**
   - Reconciliation process
   - Matching & discrepancy detection

6. **INVOICE_MANAGEMENT_DOCUMENTATION.md**
   - Complete invoice management flow
   - Status transitions

### B. Saat Bekerja dengan **Sales Order (SO)**

1. **SO_APPROVAL_WORKFLOW_FINAL.md**
   - SO approval flow (single-level)
   - Approval status & transitions

2. **so_sync_documentation.md**
   - SO sync dari MySQL DOME ke SQL Server RCM
   - Sync service logic

3. **so_sync_flow.md** & **so_sync_logic.md**
   - Detailed sync workflow
   - Error handling

4. **so_sync_schema.dbml**
   - SO database schema (DBML format)

5. **SO_TRACKING_FEATURE.md**
   - SO tracking dari invoice → dispatch → picking → BKB → return
   - JOIN queries untuk tracking data

### C. Saat Bekerja dengan **Invoice/Gantungan**

1. **GANTUNGAN_INVOICE_FEATURE.md**
   - Gantungan invoice concept
   - Dual-path invoice system

2. **DUAL_PATH_INVOICE_SYSTEM.md**
   - Invoice Biasa vs Invoice Gantungan
   - Routing logic

3. **INVOICE_GENERATION_ANALYSIS.md**
   - Invoice generation process
   - Data transformation

4. **INVOICE_FIELD_MAPPING_ANALYSIS.md**
   - Field mapping antara tables
   - Data source untuk setiap column

5. **INVOICE_DATA_MAPPING_EXAMPLE.md**
   - Contoh konkret mapping data

### D. Saat Bekerja dengan **Finance/AR**

1. **FINANCE_UI_DOCUMENTATION.md**
   - AR Dashboard widgets
   - Payment history pages
   - Outstanding calculation logic

2. **PAYMENT_METHOD_FEATURE.md**
   - Payment method handling (Cash/Credit)
   - Payment gateway tables

### E. Saat Bekerja dengan **Stock/Warehouse**

1. **STOCK_CALCULATION_ANALYSIS.md**
   - Stock calculation dari TGU_tr_inv_main_mutasi_rack (5.7M records)
   - ROW_NUMBER() window functions

2. **WAREHOUSE_WORKFLOW_ANALYSIS.md**
   - Warehouse workflow (BKB → Picking → Dispatch)

3. **WAREHOUSE_MODULE_PLANNING.md**
   - Warehouse module architecture

### F. Saat Bekerja dengan **SKU Management**

1. **SKU_HISTORY_DOCUMENTATION.md**
   - SKU tracking melalui distribution flow
   - BKB → Picking → Dispatch → Invoice chain

2. **SKU_REPLACEMENT_FEATURE.md**
   - SKU replacement/deprecation logic

3. **SKU_DUPLICATE_DETECTION.md**
   - Duplicate SKU detection dalam SO/invoice

---

## 🔍 Dokumen yang AI **MUNGKIN BACA** (Priority 3 - Optional/Historical)

Dibaca hanya jika diperlukan untuk konteks mendalam atau debug:

### Analysis Documents (Historical Context)

- **INVOICE_TABLES_ANALYSIS.md** - Analysis of invoice table structure
- **INVOICE_SYNC_SERVICE_PLAN.md** - Planning document for sync service
- **INVOICE_VALIDATION_TESTING.md** - Testing documentation
- **SO_APPROVAL_FLOW_ANALYSIS.md** - Initial SO approval analysis
- **SO_APPROVAL_VALIDATION_DATA_SOURCES.md** - Data source reference
- **DISPATCH_RECONCILIATION_PLANNING.md** - Dispatch reconciliation planning
- **VISUAL_FIELD_COMPARISON.md** - Visual comparison charts

### Feature Updates & Reports

- **GANTUNGAN_INVOICE_UPDATE.md** - Update notes for gantungan
- **INVOICE_READY_UNIT_FIX.md** - Bug fix documentation
- **ar-gantungan-feature.md** - AR gantungan feature notes
- **ordertake_invoice_flow_report.md** - Flow report
- **WEEKLY_REPORT_*.md** - Weekly progress reports

### Architecture References

- **MODULAR_ARCHITECTURE.md** - Modular design principles
- **SO_INVOICE_APPROVAL_ARCHITECTURE.md** - Approval architecture
- **SIMPLIFIED_INVOICE_FLOW.md** - Simplified flow diagram

---

## 🎯 Workflow: Bagaimana AI Menggunakan Dokumen

### Scenario 1: Task Baru (Fitur/Modul Baru)

```
┌─────────────────────────────────────────────────┐
│ 1. BACA: DEVELOPMENT_RULES.md                   │
│    → Pahami workflow wajib (Planning → Code)    │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 2. BACA: ARCHITECTURE.md                        │
│    → Pahami modular structure & patterns        │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 3. BACA: DATABASE_TABLES.md                     │
│    → Cek tabel yang exist, relationships        │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 4. BACA: Module-specific docs (Priority 2)     │
│    → Vendor Invoice / SO / Finance / etc        │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 5. BUAT: Planning document di docs/modules/    │
│    → Ikuti format dari DEVELOPMENT_RULES.md    │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 6. TUNGGU: User approval planning               │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 7. BUAT: Migration file (jika perlu)           │
│    → Show migration content ke user            │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 8. MINTA IZIN: "Boleh jalankan migration?"     │
│    → TUNGGU user approval migration            │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 9. JALANKAN: Migration (setelah diapprove)     │
│    → Verify schema sudah benar                 │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 10. BACA: DEVELOPER_GUIDE.md                    │
│     → Implementasi dengan tech stack & patterns│
└─────────────────────────────────────────────────┘
```

### Scenario 2: Bug Fix atau Modifikasi Existing

```
┌─────────────────────────────────────────────────┐
│ 1. BACA: DATABASE_TABLES.md                     │
│    → Cari tabel terkait, understand structure   │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 2. BACA: Module-specific doc (Priority 2)      │
│    → Pahami current flow & business logic       │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 3. CARI: Related code dengan semantic_search   │
│    → Services, Resources, Migrations            │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 4. CEK: Apakah perlu migration?                │
│    → Jika YA: Buat migration → Minta izin user │
│    → Jika TIDAK: Langsung ke step 5            │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 5. FIX: Implement dengan test                  │
│    → Verify perubahan tidak break existing     │
└─────────────────────────────────────────────────┘
```

### Scenario 3: Database Query Task

```
┌─────────────────────────────────────────────────┐
│ 1. BACA: DATABASE_TABLES.md                     │
│    → Table statistics section                   │
│    → Relationship diagrams (ERD)                │
│    → Key column reference                       │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 2. CARI: Existing queries untuk pattern        │
│    → DirectStockQueryService                    │
│    → ArDashboard queries                        │
└─────────────────────────────────────────────────┘
                     ↓
┌─────────────────────────────────────────────────┐
│ 3. IMPLEMENTASI: Follow SQL Server patterns    │
│    → Use window functions jika perlu            │
│    → Consider indexes (5.7M records!)           │
└─────────────────────────────────────────────────┘
```

---

## ⚠️ CRITICAL REMINDER: Migration Approval Required

**WAJIB UNTUK AI: Sebelum Jalankan Migration**

### Step-by-Step Process:

1. **Buat migration file** berdasarkan planning yang approved
2. **Show migration content** ke user (read file + tampilkan)
3. **TANYA IZIN EKSPLISIT:**
   ```
   "Saya sudah membuat migration file '[nama_file].php'.
   
   Migration ini akan:
   - [Jelaskan perubahan, e.g., 'Menambahkan kolom tracking_status ke tabel vendor_sales_order_h']
   - [Jelaskan impact, e.g., 'Tabel existing tidak terpengaruh, hanya penambahan kolom']
   
   Boleh saya jalankan migration ini sekarang?"
   ```

4. **TUNGGU USER RESPONSE** - JANGAN langsung jalankan!
5. **Jalankan HANYA setelah** user approve (e.g., "OK", "run", "boleh")
6. **Konfirmasi sukses** dengan verify schema

### ❌ TIDAK BOLEH:

```
❌ "Migration berhasil dibuat dan dijalankan"
❌ "Saya sudah run migration..."
❌ Langsung jalankan tanpa tanya
```

### ✅ HARUS:

```
✅ "Migration sudah dibuat. Boleh saya jalankan?"
✅ Show migration content → Tanya izin → Tunggu approval → Run → Konfirmasi
✅ Transparansi penuh tentang perubahan database
```

### Dialog Example:

**AI:** "Saya telah membuat migration file `2026_02_18_create_tracking_logs_table.php` yang akan membuat tabel baru `tracking_logs` dengan kolom: id, vendor_so_h_id, event, description, timestamps. Boleh saya jalankan migration ini?"

**User:** "Show dulu isinya"

**AI:** [Shows migration file content]

**User:** "OK run"

**AI:** "✅ Migration berhasil dijalankan. Schema verified: tabel `tracking_logs` sudah dibuat dengan semua kolom sesuai planning."

---

## 📁 Struktur Organisasi Dokumen

```
docs/
├── [PRIORITY 1] MUST READ ALWAYS
│   ├── DEVELOPMENT_RULES.md         ⚠️ CRITICAL
│   ├── DATABASE_TABLES.md           📊 1,360 lines
│   ├── ARCHITECTURE.md              🏗️
│   └── DEVELOPER_GUIDE.md           👨‍💻 889 lines
│
├── [PRIORITY 2] MODULE-SPECIFIC (Read when needed)
│   ├── Vendor Invoice System/
│   │   ├── VENDOR_CSV_IMPORT_DOCUMENTATION.md
│   │   ├── VENDOR_TO_RCM_FLOW.md
│   │   ├── VENDOR_SO_VALIDATION_SYSTEM.md
│   │   ├── INVOICE_STAGING_SYSTEM.md
│   │   ├── COMPARE_CSV_IMPORT_DOCUMENTATION.md
│   │   └── INVOICE_MANAGEMENT_DOCUMENTATION.md
│   │
│   ├── Sales Order (SO)/
│   │   ├── SO_APPROVAL_WORKFLOW_FINAL.md
│   │   ├── so_sync_documentation.md
│   │   ├── so_sync_flow.md
│   │   ├── so_sync_logic.md
│   │   └── so_sync_schema.dbml
│   │
│   ├── Invoice & Gantungan/
│   │   ├── GANTUNGAN_INVOICE_FEATURE.md
│   │   ├── DUAL_PATH_INVOICE_SYSTEM.md
│   │   ├── INVOICE_GENERATION_ANALYSIS.md
│   │   ├── INVOICE_FIELD_MAPPING_ANALYSIS.md
│   │   └── INVOICE_DATA_MAPPING_EXAMPLE.md
│   │
│   ├── Finance & AR/
│   │   ├── FINANCE_UI_DOCUMENTATION.md
│   │   └── PAYMENT_METHOD_FEATURE.md
│   │
│   ├── Stock & Warehouse/
│   │   ├── STOCK_CALCULATION_ANALYSIS.md
│   │   ├── WAREHOUSE_WORKFLOW_ANALYSIS.md
│   │   └── WAREHOUSE_MODULE_PLANNING.md
│   │
│   └── SKU Management/
│       ├── SKU_HISTORY_DOCUMENTATION.md
│       ├── SKU_REPLACEMENT_FEATURE.md
│       └── SKU_DUPLICATE_DETECTION.md
│
└── [PRIORITY 3] OPTIONAL/HISTORICAL
    ├── Analysis/
    │   ├── INVOICE_TABLES_ANALYSIS.md
    │   ├── INVOICE_SYNC_SERVICE_PLAN.md
    │   ├── SO_APPROVAL_FLOW_ANALYSIS.md
    │   └── DISPATCH_RECONCILIATION_PLANNING.md
    │
    ├── Updates & Reports/
    │   ├── GANTUNGAN_INVOICE_UPDATE.md
    │   ├── INVOICE_READY_UNIT_FIX.md
    │   ├── WEEKLY_REPORT_*.md
    │   └── ordertake_invoice_flow_report.md
    │
    └── Architecture References/
        ├── MODULAR_ARCHITECTURE.md
        ├── SO_INVOICE_APPROVAL_ARCHITECTURE.md
        └── SIMPLIFIED_INVOICE_FLOW.md
```

---

## 📝 Instruksi File Khusus (Postman/API)

File instruksi ini ada di sistem dan akan otomatis diterapkan jika file matching dengan pattern `applyTo`:

| Instruction File | Apply To Pattern | Purpose |
|------------------|------------------|---------|
| `postman-collections-post-response.instructions.md` | `**/*-post-c-pm-*` | Post-response script untuk collection |
| `postman-collections-pre-request.instructions.md` | `**/*-pre-c-pm-*` | Pre-request script untuk collection |
| `postman-folder-post-response.instructions.md` | `**/*-post-f-pm-*` | Post-response script untuk folder |
| `postman-folder-pre-request.instructions.md` | `**/*-pre-f-pm-*` | Pre-request script untuk folder |
| `postman-http-request-post-response.instructions.md` | `**/*-post-r-pm-*` | Post-response script untuk request |
| `postman-http-request-pre-request.instructions.md` | `**/*-pre-r-pm-*` | Pre-request script untuk request |

**AI Task:** Jika bekerja dengan file Postman (pattern matching), baca instruction file yang sesuai dulu sebelum edit.

---

## 🎓 Best Practices untuk AI

### DO ✅

1. **Selalu mulai dengan Priority 1 docs** untuk orientation
2. **Gunakan DATABASE_TABLES.md** sebagai single source of truth untuk database
3. **Follow DEVELOPMENT_RULES.md workflow** untuk fitur baru (Planning → Document → Review → Migrate → Code)
4. **Baca module-specific docs** sebelum coding di module tersebut
5. **Minta izin user sebelum jalankan migration** - Always ask permission!
6. **Update dokumentasi** jika ada perubahan struktur/flow
7. **Gunakan semantic_search** untuk find existing patterns

### DON'T ❌

1. **Jangan skip DEVELOPMENT_RULES.md** - Ini WAJIB!
2. **Jangan langsung coding** tanpa baca docs terkait
3. **Jangan assume structure** - Cek DATABASE_TABLES.md
4. **Jangan buat migration** tanpa planning document
5. **Jangan jalankan migration tanpa izin user** - MINTA APPROVAL DULU!
6. **Jangan hardcode** - Cek DEVELOPER_GUIDE.md untuk patterns
7. **Jangan query tanpa** consider index (5.7M+ records!)

---

## 🔄 Maintenance: Update Dokumentasi

### Kapan Update?

1. **Setelah add/modify table** → Update DATABASE_TABLES.md
2. **Setelah add new module** → Create module docs di docs/modules/
3. **Setelah change workflow** → Update workflow docs
4. **Setelah fix critical bug** → Document di module docs
5. **End of week** → Create WEEKLY_REPORT.md

### Format Update DATABASE_TABLES.md

When adding new tables:

```markdown
1. Update Table Statistics section
   - Add table name, record count, last update, primary key

2. Update ERD Diagram section
   - Add relationships in mermaid diagram
   - Add to Relationship Details table

3. Update Table Categories section
   - Add table description dengan:
     - Purpose
     - Key Columns (dengan description)
     - Business context

4. Update Key Column Reference section
   - Add new table's key columns dengan:
     - Column name, type, description
```

---

## 📊 Summary: Reading Priority Matrix

| Priority | When | Documents | Count | Read Time |
|----------|------|-----------|-------|-----------|
| **P1** | Always | DEVELOPMENT_RULES, DATABASE_TABLES, ARCHITECTURE, DEVELOPER_GUIDE | 4 | ~15 min |
| **P2** | Context-specific | Module docs (Vendor Invoice, SO, Finance, etc) | ~25 | As needed |
| **P3** | Optional | Analysis, Reports, Architecture references | ~20+ | If needed |

**Total Documentation:** 50+ files, ~15,000+ lines

**AI Efficiency Tips:**
- Start with P1 (4 docs) = Quick orientation
- Jump to P2 based on task context
- Use semantic_search for code patterns
- Reference DATABASE_TABLES.md frequently (it's comprehensive!)

---

## 🚀 Quick Start Checklist for AI

Starting a new task? Follow this checklist:

- [ ] Read DEVELOPMENT_RULES.md (2 min) - **INCLUDES MIGRATION APPROVAL RULES!**
- [ ] Scan DATABASE_TABLES.md Table of Contents (1 min)
- [ ] Check ARCHITECTURE.md for module structure (2 min)
- [ ] Identify related module docs from Priority 2 list
- [ ] Read module-specific docs (5-10 min)
- [ ] Search for existing code patterns with semantic_search
- [ ] Proceed with task following workflow
- [ ] **If migration needed:** Show content → Ask permission → Wait approval → Run → Verify

**Total orientation time:** ~15-20 minutes for complex tasks, ~5 minutes for simple fixes.

**⚠️ CRITICAL: NEVER run migration without explicit user approval!**

---

**Navigation:**
- [← Back to Main Documentation](README.md)
- [DEVELOPMENT_RULES.md](DEVELOPMENT_RULES.md) ⚠️
- [DATABASE_TABLES.md](DATABASE_TABLES.md) 📊
- [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) 👨‍💻
