# Dokumentasi SO Sync ke RCM (3 Tabel)

## Ringkasan

Sync data Sales Order dari CSV lokal ke 3 tabel RCM SQL Server:

1. **TGU_tr_ordertake_sales_h_SO** (HEAD) - 1 per SO
2. **TGU_tr_ordertake_sales_d_SO** (DETAIL) - 1 per retailer dalam SO
3. **TGU_tr_ordertake_prod_d_SO** (PRODUCT) - 1 per SKU per retailer

---

## Contoh Data Real

### INPUT: 1 SO dengan 3 Retailer berbeda

| so_number | retailer_code  | SKU                                                           |
| --------- | -------------- | ------------------------------------------------------------- |
| SO-0062   | DAI-13780-7420 | 1107481, 1107480, 1101312, 1101316, 1101310, 1101318, 1018357 |
| SO-0062   | DAI-13780-8683 | 1018357                                                       |
| SO-0062   | DAI-13780-0060 | 1018357                                                       |

---

### OUTPUT: 3 Tabel RCM

#### 1️⃣ sales_h (1 record)

```
order_code_h: TGU0011-TOr-202512-0062
order_total_call: 605406
```

#### 2️⃣ sales_d (3 records)

| order_code_d                        | order_outlet_code |
| ----------------------------------- | ----------------- |
| TransOrder-TGU0011-251215-0062-0000 | DAI-13780-7420    |
| TransOrder-TGU0011-251215-0062-0001 | DAI-13780-8683    |
| TransOrder-TGU0011-251215-0062-0002 | DAI-13780-0060    |

#### 3️⃣ prod_d (9 records)

| order_code_d  | order_prod_code (SKU) |
| ------------- | --------------------- |
| ...-0062-0000 | 1107481               |
| ...-0062-0000 | 1107480               |
| ...-0062-0000 | 1101312               |
| ...-0062-0000 | 1101316               |
| ...-0062-0000 | 1101310               |
| ...-0062-0000 | 1101318               |
| ...-0062-0000 | 1018357               |
| ...-0062-0001 | 1018357               |
| ...-0062-0002 | 1018357               |

---

## Diagram Hubungan

```
HEAD (1 record)
order_code_h: TGU0011-TOr-202512-0062
    │
    ├── DETAIL-0000 (retailer: 7420) ── PRODUCT x7
    │
    ├── DETAIL-0001 (retailer: 8683) ── PRODUCT x1
    │
    └── DETAIL-0002 (retailer: 0060) ── PRODUCT x1
```

---

## Mapping Kolom

| RCM Kolom                  | Sumber                                                |
| -------------------------- | ----------------------------------------------------- |
| `order_code_h`             | Generated: `{area}-TOr-{YYYYMM}-{XXXX}`               |
| `order_code_d`             | Generated: `TransOrder-{area}-{YYMMDD}-{XXXX}-{XXXX}` |
| `order_outlet_code`        | CSV `retailer_code`                                   |
| `order_prod_code`          | CSV `principal_stock_keeping_unit`                    |
| `order_qty_pcs`            | CSV `order_quantity`                                  |
| `order_price`              | CSV `invoice_amt`                                     |
| `order_latitude/longitude` | Dari `tgu_ms_retailer`                                |
| `order_business_unit`      | Dipilih user saat sync                                |

---

## Cara Penggunaan

1. Import CSV → halaman Sales Orders
2. Validasi SKU
3. Klik **Kirim ke RCM** → pilih **Area** + **Business Unit**
4. SO dengan status `sent` tidak tampil lagi

---

## Files Terkait

-   `app/Services/SoSyncService.php`
-   `app/Models/SqlServer/OrdertakeSalesH.php`
-   `app/Models/SqlServer/OrdertakeSalesD.php`
-   `app/Models/SqlServer/OrdertakeProdD.php`
