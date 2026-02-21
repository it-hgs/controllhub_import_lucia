# RCM Production Database (SQL Server)

> Connection: `sqlsrv_tgu`
> Tables: 18
> Auto-generated on 2026-02-18 12:30:46

---
## `ms_cabang` (Branch Master)

**Purpose:** Master data cabang untuk mapping site_code.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `cab_code` | `varchar(50)` | NO | Kode cabang (PK) | - |
| `cab_desc` | `varchar(255)` | YES | Nama cabang | - |

### Notes

READ ONLY. Digunakan untuk lookup nama cabang dari site_code.


---

## `TGU_dispatch_d` (Dispatch Detail (Product))

**Purpose:** Detail produk per invoice di trip. 1 record = 1 product line.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `dispatch_code` | `varchar(100)` | NO | Dispatch code (FK) | → TGU_dispatch_main.dispatch_code |
| `inv_code` | `varchar(100)` | NO | Invoice code | - |
| `line_no` | `int` | NO | Line number | - |
| `prod_code` | `varchar(100)` | NO | Kode produk | - |
| `qty` | `int` | YES | Jumlah | - |

### Notes

READ ONLY.


---

## `TGU_dispatch_h` (Dispatch Header (Invoice))

**Purpose:** Invoice yang ada di 1 trip. 1 record = 1 invoice assigned to trip.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `dispatch_code` | `varchar(100)` | NO | Dispatch code (FK) | → TGU_dispatch_main.dispatch_code |
| `inv_code` | `varchar(100)` | NO | Invoice code | - |
| `retailer_code` | `varchar(100)` | YES | Kode retailer | - |
| `sequence` | `int` | YES | Urutan delivery | - |

### Notes

READ ONLY. Sequence = urutan pengiriman.


---

## `TGU_dispatch_main` (Dispatch Main (Trip))

**Purpose:** Assignment truck dan driver per trip. 1 trip = 1 truck + 1 driver + multiple invoices.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `dispatch_code` | `varchar(100)` | NO | Dispatch code (PK) | - |
| `truck_no` | `varchar(50)` | YES | Nomor truk | - |
| `driver_code` | `varchar(50)` | YES | Kode driver | - |
| `dispatch_date` | `date` | YES | Tanggal dispatch | - |
| `status` | `varchar(50)` | YES | Status trip | - |

### Notes

READ ONLY. Trip assignment untuk delivery.


---

## `TGU_ms_gudang` (Warehouse Master)

**Purpose:** Master data gudang.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `gudang_code` | `varchar(50)` | NO | Kode gudang (PK) | - |
| `gudang_desc` | `varchar(255)` | YES | Deskripsi gudang | - |
| `unit_bisnis` | `varchar(50)` | YES | Unit bisnis | - |

### Notes

READ ONLY. Lookup untuk nama gudang.


---

## `tgu_ms_product_Business` (Product Business)

**Purpose:** Master produk per unit bisnis. Digunakan untuk validasi SKU dan mendapatkan harga.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `prod_code` | `varchar(100)` | NO | Kode produk/SKU | - |
| `unit_bisnis` | `varchar(50)` | NO | Unit bisnis (Heinz/Heinz Project) | - |
| `prod_desc` | `varchar(255)` | YES | Deskripsi produk | - |
| `sell_price` | `decimal(18,2)` | YES | Harga jual | - |
| `buy_price` | `decimal(18,2)` | YES | Harga beli | - |

### Notes

READ ONLY. Composite key: prod_code + unit_bisnis.


---

## `TGU_ms_product_price` (Product Price)

**Purpose:** Harga produk per SKU per cabang.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `prod_code` | `varchar(100)` | NO | Kode produk/SKU | - |
| `cab_code` | `varchar(50)` | NO | Kode cabang | - |
| `price` | `decimal(18,2)` | YES | Harga produk | - |

### Notes

READ ONLY. Harga bisa berbeda per cabang.


---

## `tgu_ms_retailer` (Retailer Master)

**Purpose:** Master data retailer/outlet. Digunakan untuk validasi retailer di Invoice dan SO.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `code` | `varchar(100)` | NO | Kode unik retailer (PK) | - |
| `sales_attribute` | `varchar(50)` | YES | Atribut sales (MT/GT) | - |
| `name` | `varchar(255)` | YES | Nama retailer/toko | - |
| `address` | `varchar(500)` | YES | Alamat lengkap | - |
| `latitude` | `decimal(10,8)` | YES | Koordinat latitude | - |
| `longitude` | `decimal(11,8)` | YES | Koordinat longitude | - |
| `npwp` | `varchar(50)` | YES | NPWP retailer | - |
| `credit_limit` | `decimal(18,2)` | YES | Batas kredit | - |

### Notes

READ ONLY dari RCM. Digunakan untuk lookup/validasi retailer code.


---

## `TGU_tr_inv_main_mutasi_rack` (Mutasi Rack (Stock))

**Purpose:** Stok produk per rak gudang. Digunakan untuk cek ketersediaan stok SO.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `prod_code` | `varchar(100)` | NO | Kode produk/SKU | - |
| `unit_bisnis` | `varchar(50)` | NO | Unit bisnis | - |
| `gudang_code` | `varchar(50)` | NO | Kode gudang | → TGU_ms_gudang.gudang_code |
| `qty` | `int` | NO | Jumlah stok | - |

### Notes

READ ONLY. Digunakan untuk validasi ketersediaan stok saat approval SO.


---

## `TGU_tr_inv_out_h` (SKU History (Outbound))

**Purpose:** History outbound inventory per SKU.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `out_code` | `varchar(100)` | NO | Outbound code (PK) | - |
| `prod_code` | `varchar(100)` | NO | Kode produk | - |
| `qty` | `int` | YES | Jumlah keluar | - |
| `out_date` | `datetime` | YES | Tanggal keluar | - |

### Notes

READ ONLY. SKU outbound tracking.


---

## `TGU_tr_invoice_d_driver` (Invoice Driver Detail)

**Purpose:** Detail invoice di serah terima driver.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `handover_code` | `varchar(100)` | NO | Handover code (FK) | → TGU_tr_invoice_h_driver.handover_code |
| `inv_code` | `varchar(100)` | NO | Invoice code | - |
| `status` | `varchar(50)` | YES | Status serah terima | - |

### Notes

READ ONLY.


---

## `tgu_tr_invoice_d_import` (Invoice Detail Import (RCM))

**Purpose:** Tabel tujuan sync invoice detail dari DOME ke RCM.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `inv_imp_code` | `varchar(100)` | NO | Invoice import code (FK) | → tgu_tr_invoice_h_import.inv_imp_code |
| `inv_imp_line` | `int` | NO | Line number | - |
| `prod_code` | `varchar(100)` | NO | Kode produk | - |
| `qty` | `int` | NO | Jumlah | - |
| `price` | `decimal(18,2)` | YES | Harga satuan | - |
| `discount` | `decimal(18,2)` | YES | Diskon | - |
| `cogs` | `decimal(18,2)` | YES | Cost of Goods Sold | - |

### Notes

WRITE dari DOME. Composite key: inv_imp_code + inv_imp_line.


---

## `TGU_tr_invoice_h_driver` (Invoice Driver Header)

**Purpose:** Header serah terima invoice ke driver.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `handover_code` | `varchar(100)` | NO | Handover code (PK) | - |
| `dispatch_code` | `varchar(100)` | YES | Dispatch code | → TGU_dispatch_main.dispatch_code |
| `driver_code` | `varchar(50)` | YES | Kode driver | - |
| `handover_date` | `datetime` | YES | Tanggal serah terima | - |

### Notes

READ ONLY. Links to dispatch_main.


---

## `tgu_tr_invoice_h_import` (Invoice Header Import (RCM))

**Purpose:** Tabel tujuan sync invoice header dari DOME ke RCM.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `inv_imp_code` | `varchar(100)` | NO | Invoice import code (PK) | - |
| `retailer_code` | `varchar(100)` | NO | Kode retailer | → tgu_ms_retailer.code |
| `invoice_date` | `date` | NO | Tanggal invoice | - |
| `total_amount` | `decimal(18,2)` | YES | Total invoice | - |
| `status` | `varchar(50)` | YES | Status invoice | - |

### Notes

WRITE dari DOME. Target tabel untuk sync invoice.


---

## `TGU_tr_ordertake_prod_d` (Ordertake Product Detail)

**Purpose:** Detail produk per ordertake. Source untuk import SO.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `call_id` | `varchar(100)` | NO | Call session ID (FK) | → TGU_tr_ordertake_sales_h.call_id |
| `prod_code` | `varchar(100)` | NO | Kode produk | - |
| `qty` | `int` | NO | Jumlah order | - |
| `price` | `decimal(18,2)` | YES | Harga satuan | - |
| `discount` | `decimal(18,2)` | YES | Diskon | - |

### Notes

READ ONLY. Product-level details with qty, pricing, discount.


---

## `TGU_tr_ordertake_sales_d` (Ordertake Sales Detail)

**Purpose:** Detail per outlet dari ordertake.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `call_id` | `varchar(100)` | NO | Call session ID (FK) | → TGU_tr_ordertake_sales_h.call_id |
| `retailer_code` | `varchar(100)` | NO | Kode retailer | - |
| `gps_lat` | `decimal(10,8)` | YES | GPS Latitude | - |
| `gps_lng` | `decimal(11,8)` | YES | GPS Longitude | - |
| `payment_method` | `varchar(50)` | YES | Metode pembayaran | - |

### Notes

READ ONLY.


---

## `TGU_tr_ordertake_sales_h` (Ordertake Sales Header)

**Purpose:** Header ordertake (call session salesman). Source data untuk SO import.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `call_id` | `varchar(100)` | NO | Call session ID (PK) | - |
| `retailer_code` | `varchar(100)` | NO | Kode retailer | → tgu_ms_retailer.code |
| `open_time` | `datetime` | YES | Waktu buka call | - |
| `close_time` | `datetime` | YES | Waktu tutup call | - |
| `so_number` | `varchar(100)` | YES | Nomor SO | - |

### Notes

READ ONLY. Source untuk import SO ke DOME.


---

## `tr_inv_draft_main` (Invoice Draft Main)

**Purpose:** Invoice draft staging untuk proses picking/packing.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `draft_code` | `varchar(100)` | NO | Draft code (PK) | - |
| `inv_code` | `varchar(100)` | YES | Invoice code jika sudah final | - |
| `status` | `varchar(50)` | YES | Status draft | - |
| `validation_status` | `varchar(50)` | YES | Status validasi | - |

### Notes

Workflow: Draft → Pick → Pack → Final Invoice.


---

