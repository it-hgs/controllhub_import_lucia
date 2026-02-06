<?php

/**
 * ===========================================
 * SIMPLIFIED INVOICE FLOW - DOCUMENTATION
 * ===========================================
 * 
 * FLOW BARU (SIMPEL):
 * 
 * 1. CSV Compare (Final dari Heinz)
 *    ↓
 * 2. Import langsung
 *    ↓
 * 3. Kirim ke RCM (3 tables)
 * 
 * 
 * GANTUNGAN (HISTORY ONLY):
 * - vendor_sales_order_h/d = history SO yang pernah masuk
 * - Bisa di-export ke CSV untuk keperluan lain
 * - TIDAK dipakai untuk proses kirim ke RCM
 * 
 * 
 * TABLES YANG DIPAKAI:
 * 
 * LOCAL (MySQL):
 * - invoice_compare_h/d → Data dari CSV Compare (FINAL)
 * - vendor_sales_order_h/d → Gantungan/History saja
 * 
 * RCM (SQL Server):
 * - tgu_tr_invoice_h_import → Header invoice
 * - tgu_tr_invoice_d_import → Detail invoice
 * - tr_inv_draft_main → Draft invoice
 * 
 * 
 * AKSI DI UI:
 * 
 * 1. "Import CSV Compare" → invoice_compare_h/d
 * 2. "Kirim ke RCM" → dari invoice_compare langsung ke SQL Server
 * 
 * Tidak perlu:
 * - invoice_staging_h/d (redundant)
 * - Proses matching/sync
 * - View comparison
 */
