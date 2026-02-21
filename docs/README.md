# 📚 DOME Documentation Index

**Welcome to DOME System Documentation!**

Last Updated: 2026-02-18

---

## 🚀 Quick Start

### For AI Assistants & New Developers

**START HERE:** [AI_READING_GUIDE.md](AI_READING_GUIDE.md)

This guide tells you exactly which documents to read and in what order:
- **Priority 1:** Always read (4 essential docs)
- **Priority 2:** Read based on task context (module-specific)
- **Priority 3:** Optional reference materials

### Essential Documents (MUST READ)

| Document | Purpose | Read Time |
|----------|---------|-----------|
| [DEVELOPMENT_RULES.md](DEVELOPMENT_RULES.md) ⚠️ | Development workflow & rules | 5 min |
| [DATABASE_TABLES.md](DATABASE_TABLES.md) 📊 | Database reference (58+ tables, 1,360 lines) | 10 min |
| [ARCHITECTURE.md](ARCHITECTURE.md) 🏗️ | System architecture | 5 min |
| [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) 👨‍💻 | Technical implementation (889 lines) | 15 min |

---

## 📖 Documentation Structure

### 1. Foundation & Rules

| Document | Description |
|----------|-------------|
| [DEVELOPMENT_RULES.md](DEVELOPMENT_RULES.md) | ⚠️ **CRITICAL** - Development workflow (Planning → Document → Review → Migrate → Code) |
| [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) | Technical guide: Laravel 12, Filament 4, SQL Server patterns |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Modular architecture, service layer, database connections |
| [DOC_DOME_RULES.md](DOC_DOME_RULES.md) | Documentation system rules (dome_doc_* tables) |
| [MODULAR_ARCHITECTURE.md](MODULAR_ARCHITECTURE.md) | Modular design principles |

### 2. Database Reference

| Document | Description |
|----------|-------------|
| [DATABASE_TABLES.md](DATABASE_TABLES.md) | 📊 **Main Reference** - 58+ tables documented with ERD, relationships, column reference |
| [so_sync_schema.dbml](so_sync_schema.dbml) | DBML schema for SO sync module |

### 3. Module Documentation

#### A. Vendor Invoice System (NEW - Feb 2026)

| Document | Description |
|----------|-------------|
| [VENDOR_CSV_IMPORT_DOCUMENTATION.md](VENDOR_CSV_IMPORT_DOCUMENTATION.md) | CSV import process & validation |
| [VENDOR_TO_RCM_FLOW.md](VENDOR_TO_RCM_FLOW.md) | Complete workflow: Vendor SO → RCM |
| [VENDOR_SO_VALIDATION_SYSTEM.md](VENDOR_SO_VALIDATION_SYSTEM.md) | Validation logic detail |
| [INVOICE_STAGING_SYSTEM.md](INVOICE_STAGING_SYSTEM.md) | Staging & approval workflow |
| [COMPARE_CSV_IMPORT_DOCUMENTATION.md](COMPARE_CSV_IMPORT_DOCUMENTATION.md) | Invoice reconciliation |
| [INVOICE_MANAGEMENT_DOCUMENTATION.md](INVOICE_MANAGEMENT_DOCUMENTATION.md) | Complete invoice management |

#### B. Sales Order (SO) System

| Document | Description |
|----------|-------------|
| [SO_APPROVAL_WORKFLOW_FINAL.md](SO_APPROVAL_WORKFLOW_FINAL.md) | SO approval flow (single-level) |
| [so_sync_documentation.md](so_sync_documentation.md) | SO sync DOME → RCM |
| [so_sync_flow.md](so_sync_flow.md) | Detailed sync workflow |
| [so_sync_logic.md](so_sync_logic.md) | Sync logic & error handling |
| [SO_TRACKING_FEATURE.md](SO_TRACKING_FEATURE.md) | SO tracking through distribution |

#### C. Invoice & Gantungan

| Document | Description |
|----------|-------------|
| [DUAL_PATH_INVOICE_SYSTEM.md](DUAL_PATH_INVOICE_SYSTEM.md) | Dual-path invoice processing |
| [GANTUNGAN_INVOICE_FEATURE.md](GANTUNGAN_INVOICE_FEATURE.md) | Gantungan invoice concept |
| [GANTUNGAN_INVOICE_UPDATE.md](GANTUNGAN_INVOICE_UPDATE.md) | Updates & fixes |
| [ar-gantungan-feature.md](ar-gantungan-feature.md) | AR gantungan features |
| [INVOICE_GENERATION_ANALYSIS.md](INVOICE_GENERATION_ANALYSIS.md) | Invoice generation process |
| [INVOICE_FIELD_MAPPING_ANALYSIS.md](INVOICE_FIELD_MAPPING_ANALYSIS.md) | Field mapping between tables |
| [INVOICE_DATA_MAPPING_EXAMPLE.md](INVOICE_DATA_MAPPING_EXAMPLE.md) | Concrete mapping examples |
| [SIMPLIFIED_INVOICE_FLOW.md](SIMPLIFIED_INVOICE_FLOW.md) | Simplified flow diagram |

#### D. Finance & AR

| Document | Description |
|----------|-------------|
| [FINANCE_UI_DOCUMENTATION.md](FINANCE_UI_DOCUMENTATION.md) | Finance UI: AR Dashboard, Payment History |
| [PAYMENT_METHOD_FEATURE.md](PAYMENT_METHOD_FEATURE.md) | Payment method handling (Cash/Credit) |

#### E. Stock & Warehouse

| Document | Description |
|----------|-------------|
| [STOCK_CALCULATION_ANALYSIS.md](STOCK_CALCULATION_ANALYSIS.md) | Stock calculation from 5.7M records |
| [WAREHOUSE_WORKFLOW_ANALYSIS.md](WAREHOUSE_WORKFLOW_ANALYSIS.md) | Warehouse workflow (BKB → Picking → Dispatch) |
| [WAREHOUSE_MODULE_PLANNING.md](WAREHOUSE_MODULE_PLANNING.md) | Warehouse module architecture |

#### F. SKU Management

| Document | Description |
|----------|-------------|
| [SKU_HISTORY_DOCUMENTATION.md](SKU_HISTORY_DOCUMENTATION.md) | SKU tracking through distribution flow |
| [SKU_REPLACEMENT_FEATURE.md](SKU_REPLACEMENT_FEATURE.md) | SKU replacement/deprecation |
| [SKU_DUPLICATE_DETECTION.md](SKU_DUPLICATE_DETECTION.md) | Duplicate SKU detection |

### 4. Analysis & Planning Documents

| Document | Description |
|----------|-------------|
| [INVOICE_TABLES_ANALYSIS.md](INVOICE_TABLES_ANALYSIS.md) | RCM invoice table structure analysis |
| [INVOICE_SYNC_SERVICE_PLAN.md](INVOICE_SYNC_SERVICE_PLAN.md) | Planning for sync service |
| [INVOICE_VALIDATION_TESTING.md](INVOICE_VALIDATION_TESTING.md) | Testing documentation |
| [SO_APPROVAL_FLOW_ANALYSIS.md](SO_APPROVAL_FLOW_ANALYSIS.md) | Initial SO approval analysis |
| [SO_APPROVAL_VALIDATION_DATA_SOURCES.md](SO_APPROVAL_VALIDATION_DATA_SOURCES.md) | Data source reference |
| [SO_INVOICE_APPROVAL_ARCHITECTURE.md](SO_INVOICE_APPROVAL_ARCHITECTURE.md) | Approval architecture |
| [DISPATCH_RECONCILIATION_PLANNING.md](DISPATCH_RECONCILIATION_PLANNING.md) | Dispatch reconciliation planning |
| [VISUAL_FIELD_COMPARISON.md](VISUAL_FIELD_COMPARISON.md) | Visual comparison charts |

### 5. Updates & Reports

| Document | Description |
|----------|-------------|
| [INVOICE_READY_UNIT_FIX.md](INVOICE_READY_UNIT_FIX.md) | Bug fix documentation |
| [ordertake_invoice_flow_report.md](ordertake_invoice_flow_report.md) | Flow report |
| [WEEKLY_REPORT_2026-02-01_to_2026-02-07.md](WEEKLY_REPORT_2026-02-01_to_2026-02-07.md) | Weekly progress report |
| [WEEKLY_REPORT_2026-02-08_to_2026-02-12.md](WEEKLY_REPORT_2026-02-08_to_2026-02-12.md) | Weekly progress report |
| [branch-filter-documentation.md](branch-filter-documentation.md) | Branch filter feature |
| [CHAT_SYSTEM_DOCUMENTATION.md](CHAT_SYSTEM_DOCUMENTATION.md) | Chat system documentation |

### 6. User Documentation

| Document | Description |
|----------|-------------|
| [USER_MANUAL.md](USER_MANUAL.md) | End-user manual |
| [SUMMARY.md](SUMMARY.md) | System overview & summary |

---

## 🎯 Common Workflows

### For AI: Starting a New Task

```
1. Read AI_READING_GUIDE.md
2. Follow Priority 1 docs (15 min orientation)
3. Jump to relevant Priority 2 module docs
4. Search existing code with semantic_search
5. Follow DEVELOPMENT_RULES.md workflow
```

### For Developers: Implementing New Feature

```
1. Read DEVELOPMENT_RULES.md (workflow)
2. Check DATABASE_TABLES.md (existing tables)
3. Read ARCHITECTURE.md (modular structure)
4. Create planning document (docs/modules/)
5. Get approval → Migrate → Code
6. Follow DEVELOPER_GUIDE.md (tech patterns)
```

### For Database Work

```
1. Read DATABASE_TABLES.md
   - Table Statistics section
   - ERD Relationships
   - Key Column Reference
2. Check existing queries (DirectStockQueryService, etc)
3. Consider indexes (5.7M+ records!)
4. Follow SQL Server patterns from DEVELOPER_GUIDE.md
```

---

## 📊 Documentation Statistics

- **Total Documents:** 50+ files
- **Total Lines:** ~15,000+ lines
- **Tables Documented:** 58+ tables
- **Modules Covered:** 6 major modules
- **Last Major Update:** 2026-02-18 (Vendor Invoice System added)

---

## 🔍 Quick Search Guide

**Looking for...**

| Topic | Document |
|-------|----------|
| Development workflow | [DEVELOPMENT_RULES.md](DEVELOPMENT_RULES.md) |
| Database tables & ERD | [DATABASE_TABLES.md](DATABASE_TABLES.md) |
| System architecture | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Technical implementation | [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) |
| Vendor invoice flow | [VENDOR_TO_RCM_FLOW.md](VENDOR_TO_RCM_FLOW.md) |
| SO approval workflow | [SO_APPROVAL_WORKFLOW_FINAL.md](SO_APPROVAL_WORKFLOW_FINAL.md) |
| Finance/AR features | [FINANCE_UI_DOCUMENTATION.md](FINANCE_UI_DOCUMENTATION.md) |
| Stock calculation | [STOCK_CALCULATION_ANALYSIS.md](STOCK_CALCULATION_ANALYSIS.md) |
| SKU tracking | [SKU_HISTORY_DOCUMENTATION.md](SKU_HISTORY_DOCUMENTATION.md) |
| Invoice generation | [INVOICE_GENERATION_ANALYSIS.md](INVOICE_GENERATION_ANALYSIS.md) |

---

## 🛠️ Maintenance

### When to Update Documentation

1. **After database changes** → Update [DATABASE_TABLES.md](DATABASE_TABLES.md)
2. **After new module** → Create module docs in `docs/modules/`
3. **After workflow changes** → Update relevant workflow docs
4. **After critical bug fix** → Document in module docs
5. **End of week** → Create WEEKLY_REPORT.md

### Documentation Format Guidelines

See [DOC_DOME_RULES.md](DOC_DOME_RULES.md) for:
- Naming conventions (`dome_doc_*`)
- ERD documentation format
- Relationship documentation
- JSON schema formats

---

## 📞 Need Help?

1. **Can't find what you need?** Check [AI_READING_GUIDE.md](AI_READING_GUIDE.md)
2. **Understanding database?** See [DATABASE_TABLES.md](DATABASE_TABLES.md)
3. **Code patterns?** Check [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md)
4. **Workflow unclear?** Read [DEVELOPMENT_RULES.md](DEVELOPMENT_RULES.md)

---

**Navigation:**
- [↑ Back to Project Root](../README.md)
- [→ Summary](SUMMARY.md)
- [→ AI Reading Guide](AI_READING_GUIDE.md)
- [→ Development Rules](DEVELOPMENT_RULES.md)
- [→ Database Tables](DATABASE_TABLES.md)
