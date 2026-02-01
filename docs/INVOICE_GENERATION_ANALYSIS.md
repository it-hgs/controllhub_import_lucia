# Analisis: Di Mana Invoice Dimasukkan/Generate dalam Sistem DOME

**Tanggal:** 27 Januari 2026  
**Tujuan:** Memahami alur invoice generation dan penomoran dalam sistem DOME

---

## 📋 RINGKASAN EKSEKUTIF

### Jawaban Singkat

**Invoice TIDAK dimasukkan di SO Approval.**

Invoice di-generate **SETELAH** SO diapprove, sebagai langkah terpisah dalam alur bisnis. SO Approval hanya memutuskan apakah order boleh diproses atau tidak, bukan membuat invoice.

### Alur Lengkap

```
SO Import → Validasi → SO Approval → ✅ INVOICE GENERATION ✅ → Picking → Packing → Dispatch → Delivery
```

---

## 🔄 ALUR DETAIL: SO ke INVOICE

### Phase 1: Sales Order (SO)

```
┌─────────────────────────────────────────────────────────────┐
│  STEP 1: SO IMPORT & VALIDATION                              │
├─────────────────────────────────────────────────────────────┤
│  Location: DOME (MySQL Local)                               │
│  Table: so_heads                                            │
│                                                              │
│  User Action:                                                │
│  1. Upload CSV file                                         │
│  2. Validasi otomatis (retailer, SKU, stock, credit)       │
│  3. Pilih area & business unit                              │
│  4. Klik "Kirim ke RCM"                                     │
│                                                              │
│  Status: upload_status = 'pending' → 'sent'                 │
│          approval_status = NULL → 'pending_approval'        │
└─────────────────────────────────────────────────────────────┘
                           ↓
```

### Phase 2: SO Approval

```
┌─────────────────────────────────────────────────────────────┐
│  STEP 2: SO APPROVAL (MANUAL)                               │
├─────────────────────────────────────────────────────────────┤
│  Location: DOME (MySQL Local) + RCM Backup                 │
│  Table: so_approvals                                        │
│                                                              │
│  Supervisor Action:                                          │
│  1. Review SO (nilai, customer, credit status)              │
│  2. Check AR/Gantungan (BLOCKING jika ada)                 │
│  3. Keputusan: APPROVE atau REJECT                          │
│                                                              │
│  Jika APPROVE:                                              │
│  • so_approvals.status = 'APPROVED'                         │
│  • so_heads.approval_status = 'approved'                    │
│                                                              │
│  Jika REJECT:                                               │
│  • so_approvals.status = 'REJECTED'                         │
│  • so_heads.approval_status = 'rejected'                    │
│  • STOP - Order tidak diproses                              │
└─────────────────────────────────────────────────────────────┘
                           ↓ (jika APPROVED)
```

### Phase 3: Invoice Generation ⭐ **DI SINI!**

```
┌─────────────────────────────────────────────────────────────┐
│  STEP 3: INVOICE GENERATION                                  │
├─────────────────────────────────────────────────────────────┤
│  Location: RCM (SQL Server)                                 │
│  Trigger: Setelah SO APPROVED                               │
│                                                              │
│  Process Flow:                                               │
│                                                              │
│  1. CREATE DRAFT INVOICE                                     │
│     Table: tr_inv_draft_main                                │
│     • Tr_Inv_draft_main_Code = Generate Code                │
│       Format: DPC-TGU00XX-YYYYMM-XXXX                       │
│     • Tr_SO_main_Code = Link ke SO                          │
│     • Retailer_Code = Customer code                         │
│     • Value_Inv_Draft = Total SO value                      │
│     • Date_Inv_Draft = Tanggal buat draft                   │
│                                                              │
│     ↓                                                        │
│                                                              │
│  2. CREATE FINAL INVOICE (after approval/picking)           │
│     Table: Tr_Invoice_Main                                  │
│     • Tr_Inv_Main_Code = Generate Code (INVOICE NUMBER)     │
│       Format: GRC-TGU00XX-YYYYMMDD-XXXXX                    │
│     • Tr_Inv_draft_Code = Link ke draft                     │
│     • Tr_SO_Main_Code = Link ke SO                          │
│     • Ms_Costumer = Customer code                           │
│     • Value_Inv_Main = Invoice value                        │
│     • Date_Inv_Main = Invoice date                          │
│                                                              │
│     ↓                                                        │
│                                                              │
│  3. CREATE OUTSTANDING RECORD                                │
│     Table: tgu_tr_invoice_d                                 │
│     • inv_code = Generate Code                              │
│       Format: INV-YYYYMM-XXXX                               │
│     • inv_invoice_number = Invoice number untuk display     │
│       Format: IN/XXX/20/XXXXXX                              │
│     • inv_sales_order_number = SO reference                 │
│     • inv_retailer_code = Customer code                     │
│     • inv_value = Invoice value                             │
│     • inv_valuepay = 0 (belum bayar)                        │
│     • inv_statuspay = '01' (belum lunas)                    │
│                                                              │
│  4. CREATE INVOICE PRODUCT DETAILS                           │
│     Table: Tr_Invoice_main_product                          │
│     • Link per item/SKU ke invoice                          │
└─────────────────────────────────────────────────────────────┘
                           ↓
```

### Phase 4-8: Setelah Invoice

```
┌─────────────────────────────────────────────────────────────┐
│  STEP 4-8: WAREHOUSE & DELIVERY PROCESS                     │
├─────────────────────────────────────────────────────────────┤
│  4. PICKING - Ambil barang dari rak                         │
│  5. PACKING - Pack barang ke box                            │
│  6. DISPATCH - Load ke truck                                 │
│  7. DELIVERY - Kirim ke customer                            │
│  8. INVOICE OUT - Delivery confirmation                      │
└─────────────────────────────────────────────────────────────┘
```

---

## 📊 TABEL INVOICE di RCM SQL Server

### 1. tr_inv_draft_main (Draft Invoice)
**Purpose:** Invoice dalam tahap draft (sebelum final)  
**Records:** 414,404  
**Invoice Code:** `Tr_Inv_draft_main_Code` (Format: DPC-TGU00XX-YYYYMM-XXXX)

**Kapan dibuat?**
- Dibuat otomatis setelah SO diapprove
- Atau manual oleh sistem warehouse saat mulai proses picking

**Link:**
- `Tr_SO_main_Code` → Link ke SO yang sudah diapprove
- `Retailer_Code` → Link ke customer

### 2. Tr_Invoice_Main (Final Invoice)
**Purpose:** Invoice final yang sudah approved  
**Records:** 409,389  
**Invoice Code:** `Tr_Inv_Main_Code` ⭐ **INI NOMOR INVOICE UTAMA**  
**Format:** `GRC-TGU00XX-YYYYMMDD-XXXXX`

**Kapan dibuat?**
- Dibuat setelah draft invoice diapprove
- Biasanya setelah picking/packing selesai
- Sebelum barang dispatch ke customer

**Link:**
- `Tr_Inv_draft_Code` → Link ke draft invoice
- `Tr_SO_Main_Code` → Link ke SO
- `Ms_Costumer` → Link ke customer

### 3. tgu_tr_invoice_d (Outstanding/AR Tracking)
**Purpose:** Track piutang customer (untuk AR)  
**Records:** 347,142  
**Invoice Code:** `inv_code` + `inv_invoice_number`  

**Kapan dibuat?**
- Dibuat bersamaan dengan Final Invoice
- Untuk track outstanding payment

**Link:**
- `inv_sales_order_number` → Link ke SO
- `inv_retailer_code` → Link ke customer
- `inv_invoice_number` → Display invoice number (Format: IN/XXX/20/XXXXXX)

### 4. Tr_Invoice_main_product (Invoice Detail)
**Purpose:** Detail item/SKU per invoice  
**Records:** 3,293,322  

**Link:**
- `Tr_Inv_Main_Code` → Link ke Final Invoice

---

## 💡 NOMOR INVOICE: JENIS & FORMAT

### Invoice Code vs Invoice Number

| Jenis | Table | Column | Format | Purpose |
|-------|-------|--------|--------|---------|
| **Draft Code** | `tr_inv_draft_main` | `Tr_Inv_draft_main_Code` | `DPC-TGU00XX-YYYYMM-XXXX` | Internal tracking |
| **Main Code** ⭐ | `Tr_Invoice_Main` | `Tr_Inv_Main_Code` | `GRC-TGU00XX-YYYYMMDD-XXXXX` | **PRIMARY INVOICE #** |
| **Outstanding Code** | `tgu_tr_invoice_d` | `inv_code` | `INV-YYYYMM-XXXX` | AR tracking |
| **Display Number** | `tgu_tr_invoice_d` | `inv_invoice_number` | `IN/XXX/20/XXXXXX` | Customer facing |

### Contoh Real Data

```sql
-- Draft Invoice
Tr_Inv_draft_main_Code: DPC-TGU0002-202512-0123

-- Final Invoice (INVOICE NUMBER UTAMA)
Tr_Inv_Main_Code: GRC-TGU0002-20251215-00456

-- Outstanding Record
inv_code: INV-202512-0789
inv_invoice_number: IN/CRC/20/123456
```

---

## 🎯 REKOMENDASI: DI MANA GENERATE INVOICE?

### Opsi 1: Otomatis Setelah SO Approval ✅ **RECOMMENDED**

**Kapan:** Segera setelah SO di-approve  
**Di mana:** Background job/service di DOME  
**Process:**

```php
// Pseudo-code
After SO Approved:
  1. Generate Draft Invoice (tr_inv_draft_main)
     - Code: DPC-TGU{area}-{YYYYMM}-{sequence}
     - Link: Tr_SO_main_Code = SO order_code_h
  
  2. Generate Final Invoice (Tr_Invoice_Main) 
     - Code: GRC-TGU{area}-{YYYYMMDD}-{sequence}
     - Link: Tr_Inv_draft_Code + Tr_SO_Main_Code
  
  3. Generate Outstanding (tgu_tr_invoice_d)
     - Code: INV-{YYYYMM}-{sequence}
     - inv_invoice_number: IN/{AREA}/20/{sequence}
  
  4. Update SO status
     - so_heads.invoice_status = 'invoiced'
     - so_heads.invoice_number = Generated invoice number
```

**Kelebihan:**
- ✅ Otomatis, tidak perlu manual entry
- ✅ Konsisten dengan approval flow
- ✅ Invoice langsung tersedia untuk warehouse
- ✅ Mengurangi human error

**Kekurangan:**
- ⚠️ Perlu develop service baru
- ⚠️ Perlu sequence management

### Opsi 2: Manual di Warehouse Module

**Kapan:** Saat warehouse mulai proses picking  
**Di mana:** Filament Page/Resource khusus  
**Process:** User manual klik "Generate Invoice" untuk SO yang sudah approved

**Kelebihan:**
- ✅ Control lebih manual
- ✅ Bisa adjust sebelum picking

**Kekurangan:**
- ❌ Butuh manual step
- ❌ Bisa lupa/terlewat
- ❌ Bottleneck di warehouse

### Opsi 3: Hybrid (Draft Auto + Final Manual)

**Draft:** Auto-generate setelah approval  
**Final:** Manual convert saat picking selesai

**Kelebihan:**
- ✅ Balance antara automation & control
- ✅ Draft tersedia untuk planning
- ✅ Final hanya dibuat setelah picking confirm

---

## 🛠️ IMPLEMENTASI: Service untuk Generate Invoice

### File Structure
```
app/Services/
  └── InvoiceGenerationService.php  (NEW)
  
app/Jobs/
  └── GenerateInvoiceAfterApproval.php  (NEW - Background job)
```

### Service Method Examples

```php
class InvoiceGenerationService
{
    /**
     * Generate draft invoice setelah SO approved
     */
    public function generateDraftInvoice(SoHead $soHead)
    {
        // 1. Generate draft code
        $draftCode = $this->generateDraftCode($soHead->area_code);
        
        // 2. Insert to tr_inv_draft_main
        DB::connection('sqlsrv_tgu')->table('tr_inv_draft_main')->insert([
            'Tr_Inv_draft_main_Code' => $draftCode,
            'Tr_SO_main_Code' => $soHead->so_number,
            'Retailer_Code' => $soHead->retailer_code,
            'Value_Inv_Draft' => $soHead->order_amt,
            'Date_Inv_Draft' => now(),
            // ... other fields
        ]);
        
        return $draftCode;
    }
    
    /**
     * Generate final invoice
     */
    public function generateFinalInvoice($draftCode, SoHead $soHead)
    {
        // 1. Generate invoice code (MAIN)
        $invoiceCode = $this->generateInvoiceCode($soHead->area_code);
        
        // 2. Insert to Tr_Invoice_Main
        DB::connection('sqlsrv_tgu')->table('Tr_Invoice_Main')->insert([
            'Tr_Inv_Main_Code' => $invoiceCode,
            'Tr_Inv_draft_Code' => $draftCode,
            'Tr_SO_Main_Code' => $soHead->so_number,
            'Ms_Costumer' => $soHead->retailer_code,
            'Value_Inv_Main' => $soHead->order_amt,
            'Date_Inv_Main' => now(),
            // ... other fields
        ]);
        
        // 3. Insert to tgu_tr_invoice_d (Outstanding)
        $this->generateOutstandingRecord($invoiceCode, $soHead);
        
        // 4. Insert to Tr_Invoice_main_product (Details)
        $this->generateInvoiceDetails($invoiceCode, $soHead);
        
        return $invoiceCode;
    }
    
    /**
     * Generate invoice code dengan sequence
     */
    private function generateInvoiceCode($areaCode)
    {
        $prefix = "GRC-{$areaCode}";
        $date = date('Ymd');
        
        // Get last sequence
        $lastCode = DB::connection('sqlsrv_tgu')
            ->table('Tr_Invoice_Main')
            ->where('Tr_Inv_Main_Code', 'LIKE', "{$prefix}-{$date}%")
            ->orderBy('Tr_Inv_Main_Code', 'DESC')
            ->value('Tr_Inv_Main_Code');
        
        // Generate new sequence
        if ($lastCode) {
            $lastSeq = (int) substr($lastCode, -5);
            $newSeq = str_pad($lastSeq + 1, 5, '0', STR_PAD_LEFT);
        } else {
            $newSeq = '00001';
        }
        
        return "{$prefix}-{$date}-{$newSeq}";
    }
}
```

### Background Job

```php
class GenerateInvoiceAfterApproval implements ShouldQueue
{
    public function __construct(
        public int $soHeadId,
        public int $approvedBy
    ) {}
    
    public function handle(InvoiceGenerationService $service)
    {
        $soHead = SoHead::find($this->soHeadId);
        
        // Generate draft
        $draftCode = $service->generateDraftInvoice($soHead);
        
        // Generate final
        $invoiceCode = $service->generateFinalInvoice($draftCode, $soHead);
        
        // Update SO
        $soHead->update([
            'invoice_status' => 'invoiced',
            'invoice_number' => $invoiceCode,
            'invoice_generated_at' => now(),
        ]);
        
        Log::info("Invoice {$invoiceCode} generated for SO {$soHead->so_number}");
    }
}
```

### Trigger di SO Approval Action

```php
// Di SoApprovalsResource atau SoApprovalService
public function approveSingle(SoApproval $record, array $data)
{
    // ... existing approval logic ...
    
    // Dispatch job untuk generate invoice
    GenerateInvoiceAfterApproval::dispatch(
        $record->so_head_id,
        auth()->id()
    );
    
    return $record;
}
```

---

## 📝 CHECKLIST IMPLEMENTASI

### Phase 1: Setup
- [ ] Buat migration untuk kolom baru di `so_heads`:
  - `invoice_status` (enum: null, draft, invoiced)
  - `invoice_number` (string, nullable)
  - `invoice_generated_at` (timestamp, nullable)
- [ ] Buat `InvoiceGenerationService.php`
- [ ] Buat `GenerateInvoiceAfterApproval.php` job

### Phase 2: Service Logic
- [ ] Method `generateDraftCode()` dengan sequence
- [ ] Method `generateInvoiceCode()` dengan sequence
- [ ] Method `generateDraftInvoice()` - insert ke RCM
- [ ] Method `generateFinalInvoice()` - insert ke RCM
- [ ] Method `generateOutstandingRecord()` - insert ke tgu_tr_invoice_d
- [ ] Method `generateInvoiceDetails()` - insert ke Tr_Invoice_main_product

### Phase 3: Integration
- [ ] Hook ke SO Approval action (after approve)
- [ ] Update SO status setelah invoice generate
- [ ] Logging & error handling

### Phase 4: UI/UX
- [ ] Tampilkan invoice number di SO list (jika sudah di-generate)
- [ ] Badge/status untuk invoice status
- [ ] Button "View Invoice" link ke invoice detail
- [ ] Notification saat invoice berhasil di-generate

### Phase 5: Testing
- [ ] Test generate draft invoice
- [ ] Test generate final invoice
- [ ] Test sequence numbering
- [ ] Test error handling (rollback jika gagal)
- [ ] Test dengan berbagai area codes

---

## 🎓 KESIMPULAN

### Jawaban untuk Pertanyaan Anda

**Q: Di mana invoice dimasukkan di SO Approval?**  
**A:** Invoice **TIDAK** dimasukkan di SO Approval. SO Approval hanya keputusan APPROVE/REJECT.

**Q: Di mana generate nomor invoice?**  
**A:** Invoice di-generate **SETELAH** SO approved, melalui:
1. **Service** `InvoiceGenerationService` (recommended - otomatis)
2. **Background Job** setelah approval
3. **Manual** di warehouse module (alternatif)

**Nomor Invoice:**
- **Draft:** `DPC-TGU{area}-{YYYYMM}-{seq}` → tr_inv_draft_main
- **Final:** `GRC-TGU{area}-{YYYYMMDD}-{seq}` → Tr_Invoice_Main ⭐
- **Outstanding:** `INV-{YYYYMM}-{seq}` → tgu_tr_invoice_d
- **Display:** `IN/{area}/20/{seq}` → untuk customer

### Best Practice

✅ **Otomatis generate** setelah approval (background job)  
✅ **Sequence management** untuk nomor invoice unik  
✅ **Draft → Final** flow untuk flexibility  
✅ **Link** SO → Draft → Final → Outstanding  
✅ **Logging** setiap step untuk audit trail  

---

**Referensi Dokumen:**
- [ARCHITECTURE.md](./ARCHITECTURE.md) - Alur bisnis SO ke Invoice
- [SO_APPROVAL_WORKFLOW_FINAL.md](./SO_APPROVAL_WORKFLOW_FINAL.md) - Detail approval flow
- [ordertake_invoice_flow_report.md](./ordertake_invoice_flow_report.md) - Research invoice tables
- [DATABASE_TABLES.md](./DATABASE_TABLES.md) - Invoice table structures
