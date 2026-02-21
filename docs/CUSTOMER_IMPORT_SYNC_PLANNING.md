# Customer Import & Sync - Planning Document

> Created: 2026-02-18
> Status: Planning Phase
> Priority: High

---

## 1. Business Requirements

### Who Needs This?
- **Admin/Data Manager** - Perlu sync data customer dari sistem eksternal (Lucia)
- **Sales Team** - Perlu data customer yang up-to-date dan accurate
- **System Integration** - Perlu tracking source data untuk audit

### Why Do They Need It?
- Customer data ada di multiple systems (DOME internal + Lucia)
- Data bisa berbeda antara DOME dan Lucia (address, phone, etc.)
- Perlu approval sebelum overwrite data existing (prevent accidental data loss)
- Perlu audit trail untuk compliance

### What Problem Does It Solve?
1. **Data Inconsistency** - Data customer berbeda di DOME vs Lucia
2. **Manual Reconciliation** - Saat ini harus manual compare dan update
3. **No Audit Trail** - Tidak ada history siapa yang update apa
4. **Risk of Data Loss** - Update langsung tanpa approval bisa overwrite data penting

---

## 2. Technical Requirements

### Database Tables Needed

1. **`customer_imports`** (Staging Table)
   - Temporarily holds imported data before approval
   - Allows comparison with existing data
   - Can be rejected/approved

2. **`customers`** (Master Table - Existing)
   - Add field: `source` (varchar) - 'internal', 'lucia', etc.
   - Add field: `synced_at` (timestamp) - Last sync datetime
   - Add field: `sync_status` (enum) - 'active', 'pending_update', 'archived'

3. **`customer_sync_logs`** (Audit/History Table)
   - Tracks all changes to customer data
   - Record: what changed, who approved, when, from what source

### External Integrations
- Import from Lucia system (CSV/API?)
- May need API endpoint to receive data

### Performance Requirements
- Bulk import should handle 1000+ customers
- Comparison page should load < 2 seconds
- History query should be indexed

---

## 3. User Stories

### Story 1: Import Customer Data
**As a** Data Manager  
**I want to** import customer data from Lucia  
**So that** I can keep DOME data up-to-date without manual entry

**Acceptance Criteria:**
- Can upload CSV file with customer data
- System validates required fields
- Data goes to staging table (not directly to master)
- Shows summary: X new, Y updates, Z duplicates

### Story 2: Review & Compare Changes
**As a** Data Manager  
**I want to** see side-by-side comparison of existing vs imported data  
**So that** I can review changes before approving

**Acceptance Criteria:**
- List shows all imported customers
- For existing customers, shows: Existing | New | Changed fields highlighted
- For new customers, shows all fields
- Can filter: New only, Updates only, No changes

### Story 3: Approve Updates
**As a** Data Manager  
**I want to** approve/reject individual customers or bulk  
**So that** I have control over what data gets updated

**Acceptance Criteria:**
- Can approve single customer
- Can approve multiple customers (bulk action)
- Can reject and keep existing data
- Approval creates log entry
- Approved data updates master table + marks source

### Story 4: View Change History
**As a** Admin  
**I want to** see history of all changes to a customer  
**So that** I can audit who changed what and when

**Acceptance Criteria:**
- Customer detail shows "History" tab
- Shows timeline of changes
- Each entry shows: date, user, field changed, old value, new value, source
- Can filter by date range, user, field

### Story 5: Source Tracking
**As a** Developer/Analyst  
**I want to** know which customers came from which source  
**So that** I can track data quality by source

**Acceptance Criteria:**
- Customer table has `source` field
- Can filter customers by source
- Dashboard shows breakdown by source
- Export includes source information

---

## 4. Database Design

### Table: `customer_imports`

| Field | Type | Null | Description |
|-------|------|------|-------------|
| `id` | bigint | NO | PK |
| `import_batch_id` | varchar(100) | NO | Group imports together |
| `source` | varchar(50) | NO | 'lucia', 'manual', etc. |
| `retailer_code` | varchar(100) | NO | Customer code |
| `name` | varchar(255) | YES | Customer name |
| `address` | text | YES | Full address |
| `city` | varchar(100) | YES | City |
| `phone` | varchar(50) | YES | Phone number |
| `mobile` | varchar(50) | YES | Mobile/HP |
| `email` | varchar(255) | YES | Email |
| `pic_name` | varchar(255) | YES | PIC name |
| `latitude` | decimal(10,8) | YES | GPS latitude |
| `longitude` | decimal(11,8) | YES | GPS longitude |
| `credit_limit` | decimal(18,2) | YES | Credit limit |
| `store_type` | varchar(50) | YES | 'cash', 'credit' |
| `existing_customer_id` | bigint | YES | Link to existing customer if found |
| `status` | enum | NO | 'pending', 'approved', 'rejected' |
| `changes_detected` | json | YES | Array of fields that are different |
| `approved_by` | bigint | YES | User ID who approved |
| `approved_at` | timestamp | YES | Approval datetime |
| `rejection_reason` | text | YES | Why rejected |
| `created_at` | timestamp | NO | Import time |
| `updated_at` | timestamp | NO | Last update |

**Indexes:**
- `retailer_code` - For matching with existing
- `import_batch_id` - For bulk operations
- `status` - For filtering pending/approved
- `existing_customer_id` - For joining with customers

### Table: `customers` (Add Fields)

**New Fields to Add:**

| Field | Type | Null | Default | Description |
|-------|------|------|---------|-------------|
| `source` | varchar(50) | NO | 'internal' | 'internal', 'lucia', 'manual' |
| `synced_at` | timestamp | YES | NULL | Last sync from external source |
| `sync_status` | enum | NO | 'active' | 'active', 'pending_update', 'archived' |
| `last_verified_at` | timestamp | YES | NULL | Last time data was verified correct |
| `verified_by` | bigint | YES | NULL | User who verified |

### Table: `customer_sync_logs`

| Field | Type | Null | Description |
|-------|------|------|-------------|
| `id` | bigint | NO | PK |
| `customer_id` | bigint | NO | FK to customers |
| `import_id` | bigint | YES | FK to customer_imports if from import |
| `action` | enum | NO | 'created', 'updated', 'verified', 'archived' |
| `source` | varchar(50) | NO | Where change came from |
| `field_name` | varchar(100) | YES | Which field changed (NULL for create) |
| `old_value` | text | YES | Previous value |
| `new_value` | text | YES | New value |
| `changed_by` | bigint | NO | User ID |
| `ip_address` | varchar(45) | YES | IP address of user |
| `user_agent` | text | YES | Browser/client info |
| `notes` | text | YES | Optional notes from user |
| `created_at` | timestamp | NO | When change happened |

**Indexes:**
- `customer_id` - For querying history
- `changed_by` - For user audit
- `created_at` - For timeline queries
- `field_name` - For field-specific analysis

---

## 5. Workflow Design

### Import Workflow

```mermaid
graph TD
    A[Upload CSV/API] --> B[Validate Format]
    B --> C[Insert to customer_imports]
    C --> D[Match with Existing]
    D --> E{Match Found?}
    E -->|Yes| F[Mark as Update - Store customer_id]
    E -->|No| G[Mark as New Customer]
    F --> H[Detect Changed Fields]
    G --> I[Status = Pending]
    H --> I
    I --> J[Show in Review UI]
```

### Review Workflow

```mermaid
graph TD
    A[Review Page] --> B{Filter}
    B -->|New Only| C[Show New Customers]
    B -->|Updates Only| D[Show Updates with Comparison]
    B -->|All| E[Show All Pending]
    
    D --> F[Side-by-side View]
    F --> G{User Action}
    G -->|Approve| H[Update Master + Log]
    G -->|Reject| I[Mark Rejected + Reason]
    G -->|Edit| J[Modify Import Data]
    J --> F
    
    H --> K[Set status = approved]
    H --> L[Update customers table]
    H --> M[Create sync_log entry]
    
    C --> N{User Action}
    N -->|Approve| O[Insert to customers]
    N -->|Reject| I
    O --> M
```

### Comparison Logic

```
For each imported customer:
  1. Find existing by retailer_code
  2. If found:
     - Compare each field
     - If different: add to changes_detected array
       {
         "field": "phone",
         "existing": "021-1234",
         "new": "021-5678",
         "changed": true
       }
     - Count total changes
  3. If not found:
     - Mark as new customer
```

---

## 6. UI/UX Design

### Page 1: Import Page

**Location:** `/admin/customer-imports`

**Components:**
1. **Import Card**
   - File upload (CSV/Excel)
   - Source dropdown (Lucia, Manual, Other)
   - Validate button
   - Import button

2. **Import History**
   - List of past imports (batch_id, date, source, status)
   - Summary per batch: X new, Y updates, Z rejected
   - Click to view details

### Page 2: Review & Approve

**Location:** `/admin/customer-imports/review/{batch_id}`

**Layout:**
```
+------------------------------------------+
| Filter: [New Only] [Updates] [All]      |
| Bulk Actions: [Approve Selected]        |
+------------------------------------------+
| Customer Code | Name | Status | Actions |
+------------------------------------------+
| CUS001       | Toko A | UPDATE | [View] |
|              |        | 3 changes       |
+------------------------------------------+
| CUS002       | Toko B | NEW    | [View] |
+------------------------------------------+
```

**Detail Modal (Update):**
```
+-----------------------------------------------+
| Customer: CUS001 - Toko A                     |
+-----------------------------------------------+
| Field    | Existing      | Imported    | Δ   |
+-----------------------------------------------+
| Phone    | 021-1234      | 021-5678    | ✓   |
| Address  | Jl. A No. 1   | Jl. A No. 1 |     |
| Email    | old@mail.com  | new@mail.com| ✓   |
+-----------------------------------------------+
| [Approve Update] [Reject] [Edit Imported]    |
+-----------------------------------------------+
```

**Detail Modal (New):**
```
+-----------------------------------------------+
| New Customer: CUS002 - Toko B                 |
+-----------------------------------------------+
| Code:     CUS002                              |
| Name:     Toko B                              |
| Address:  Jl. B No. 2                         |
| Phone:    021-9999                            |
| ...                                           |
+-----------------------------------------------+
| [Approve & Create] [Reject]                   |
+-----------------------------------------------+
```

### Page 3: Customer Detail - History Tab

**Location:** `/admin/customers/{id}/history`

**Layout:**
```
+-----------------------------------------------+
| Customer: CUS001 - Toko A                     |
+-----------------------------------------------+
| Tabs: [Info] [Invoices] [History]            |
+-----------------------------------------------+
| Timeline View                                 |
+-----------------------------------------------+
| 2026-02-18 10:30 - Updated by Admin           |
| Source: lucia                                 |
|   • Phone: 021-1234 → 021-5678                |
|   • Email: old@mail.com → new@mail.com        |
+-----------------------------------------------+
| 2026-02-15 14:20 - Verified by Sales Manager  |
| Source: manual                                |
|   • Verified data accuracy                    |
+-----------------------------------------------+
| 2026-02-01 09:00 - Created by System          |
| Source: internal                              |
+-----------------------------------------------+
```

---

## 7. Implementation Checklist

### Phase 1: Database & Models
- [ ] Create migration `create_customer_imports_table`
- [ ] Create migration `add_sync_fields_to_customers_table`
- [ ] Create migration `create_customer_sync_logs_table`
- [ ] Create model `CustomerImport` with relationships
- [ ] Create model `CustomerSyncLog` with relationships
- [ ] Update model `Customer` with new fields
- [ ] Document tables in `DomeDocSeeder`
- [ ] Run `php artisan dome:sync-docs`

### Phase 2: Backend Services
- [ ] Create `CustomerImportService`
  - [ ] `importFromCsv(file, source)`
  - [ ] `matchExistingCustomers(batchId)`
  - [ ] `detectChanges(importId)`
  - [ ] `approveImport(importId, userId)`
  - [ ] `rejectImport(importId, userId, reason)`
  - [ ] `bulkApprove(importIds, userId)`
- [ ] Create `CustomerSyncService`
  - [ ] `syncToMaster(importId)`
  - [ ] `createSyncLog(customerId, action, changes, userId)`
  - [ ] `getCustomerHistory(customerId)`
- [ ] Write validation rules
- [ ] Write unit tests for services

### Phase 3: Filament Resources
- [ ] Create `CustomerImportResource`
  - [ ] List page with filters
  - [ ] Import action
  - [ ] Review page
  - [ ] Bulk actions (approve/reject)
- [ ] Update `CustomerResource`
  - [ ] Add source badge
  - [ ] Add history relation manager
  - [ ] Add "Last synced" info
- [ ] Create custom pages:
  - [ ] `CustomerImportReviewPage`
  - [ ] `CustomerComparisonModal`

### Phase 4: UI Components
- [ ] CSV Import form with validation
- [ ] Comparison table component
- [ ] Bulk approval confirmation modal
- [ ] Timeline component for history
- [ ] Source badge component

### Phase 5: Testing
- [ ] Test CSV import (valid/invalid formats)
- [ ] Test duplicate detection
- [ ] Test change detection logic
- [ ] Test approval workflow
- [ ] Test rejection workflow
- [ ] Test bulk operations
- [ ] Test history logging
- [ ] Test UI responsiveness

### Phase 6: Documentation
- [ ] Update `USER_MANUAL.md` - Add Customer Import section
- [ ] Create workflow in `dome_doc_workflows`
- [ ] Create concept in `dome_doc_concepts`
- [ ] Run `php artisan dome:sync-docs`
- [ ] Create video tutorial (optional)

---

## 8. Success Criteria

### Functional Criteria
- ✓ Can import 1000+ customers in single batch (< 30 seconds)
- ✓ Can detect all field differences accurately
- ✓ Can approve individual or bulk customers
- ✓ All changes are logged with user, timestamp, old/new values
- ✓ Can view full history timeline per customer
- ✓ Source is tracked for all customers
- ✓ No data loss during update process

### User Experience Criteria
- ✓ Import process is intuitive (< 5 clicks)
- ✓ Comparison view is clear (color-coded changes)
- ✓ Bulk approval works smoothly
- ✓ History is readable and searchable

### Performance Criteria
- ✓ Import upload: < 10 seconds for 1000 rows
- ✓ Review page load: < 2 seconds
- ✓ Approval action: < 1 second
- ✓ History query: < 2 seconds

---

## 9. Risks & Mitigation

| Risk | Impact | Mitigation |
|------|--------|------------|
| **Duplicate retailer codes** | High - Cannot match existing | Validate uniqueness, show warning, allow manual mapping |
| **Large CSV files** | Medium - Timeout | Implement queue for large imports (Job) |
| **Concurrent approvals** | Medium - Race condition | Use database locks, validate before update |
| **Missing required fields** | Low - Import fails | Comprehensive validation before insert |
| **Wrong source selected** | Low - Incorrect attribution | Allow edit source after import, log changes |

---

## 10. Dependencies

### Internal Dependencies
- **Customer Model** - Existing model needs modification
- **User Authentication** - For approval tracking
- **Filament** - For UI components

### External Dependencies
- **Lucia System** - CSV export format must be standardized
- **Excel/CSV Parser** - Laravel Excel package

---

## 11. Future Enhancements

1. **Auto-sync API** - Scheduled job to fetch from Lucia API directly
2. **Smart Merging** - ML to suggest which field value is more accurate
3. **Conflict Resolution** - User can choose field-by-field (keep existing or use new)
4. **Multi-source Priority** - Define which source is "authoritative" for each field
5. **Rollback Feature** - Undo an approval batch
6. **Notification** - Alert users when new imports need review

---

## 12. Open Questions

| Question | Decision Needed By | Status |
|----------|-------------------|--------|
| What is CSV format from Lucia? | Data Team | Pending |
| Should we allow editing imported data before approval? | Product Owner | Yes - decided |
| How long to keep rejected imports? | System Admin | Default 90 days |
| Should approval be single-person or require 2 approvers? | Management | Single for now |
| Email notification on import? | Product Owner | Phase 2 |

---

## 13. Estimation

| Phase | Effort | Duration |
|-------|--------|----------|
| Database & Models | 4 hours | 1 day |
| Backend Services | 8 hours | 1 day |
| Filament Resources | 8 hours | 1 day |
| UI Components | 6 hours | 1 day |
| Testing | 4 hours | 0.5 day |
| Documentation | 2 hours | 0.5 day |
| **TOTAL** | **32 hours** | **5 days** |

---

## 14. Approval

| Role | Name | Status | Date |
|------|------|--------|------|
| Requested by | User | ✓ Approved | 2026-02-18 |
| Technical Lead | [Name] | Pending | - |
| Product Owner | [Name] | Pending | - |

---

**Next Steps:**
1. Review this planning with team
2. Get approval from stakeholders
3. Create documentation in `dome_doc_*` tables
4. Create implementation todo list
5. Start Phase 1: Database & Models
