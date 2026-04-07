<?php

/**
 * CSV Format Configuration
 * 
 * Format CSV yang diharapkan dari vendor.
 * Jika format berubah, importer akan menolak dan memberikan peringatan.
 * 
 * Last Updated: 2026-04-07
 * Source: dome747_salesorders_20260407-1753.csv, dome747_salesorder_items_20260407-1753.csv
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Vendor Sales Order Header Format
    |--------------------------------------------------------------------------
    |
    | Expected columns for: dome747_salesorders_*.csv
    | Total: 19 columns
    |
    */
    'vendor_sales_order_h' => [
        'name' => 'Vendor Sales Order Header',
        'file_pattern' => 'dome*_salesorders_*.csv',
        'version' => '1.0.0',
        'last_verified' => '2026-04-07',
        
        // Required columns - must exist exactly
        'required_columns' => [
            'site_code',
            'sales_order_number',
            'type',
            'auxiliary_number',
            'company_code',
            'customer_purchase_order_number',
            'van_eod_number',
            'cashbill_number',
            'retailer_code',
            'sales_representative_code',
            'date',
            'terms',
            'remarks',
            'billing_retailer_code',
            'invoice_discount',
            'line_count',
            'net_value',
            'status',
            'last_updated_at',
        ],
        
        // Column order matters (for strict validation)
        'strict_order' => true,
        
        // Sample data for reference
        'sample_values' => [
            'site_code' => 'GT_JAKARTA_BARAT',
            'sales_order_number' => 'SO-005567-HH',
            'type' => 'SO',
            'retailer_code' => 'LOLY0001',
            'date' => '07/04/2026',
            'terms' => '0',
            'net_value' => '348,670',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Vendor Sales Order Detail Format
    |--------------------------------------------------------------------------
    |
    | Expected columns for: dome747_salesorder_items_*.csv
    | Total: 13 columns
    |
    */
    'vendor_sales_order_d' => [
        'name' => 'Vendor Sales Order Detail',
        'file_pattern' => 'dome*_salesorder_items_*.csv',
        'version' => '1.0.0',
        'last_verified' => '2026-04-07',
        
        // Required columns - must exist exactly
        'required_columns' => [
            'site_code',
            'sales_order_number',
            'type',
            'line_number',
            'stock_keeping_unit',
            'unit_quantity',
            'unit',
            'eaches_quantity',
            'unit_price',
            'gross_value',
            'discount_percentage',
            'line_net_value',
            'last_updated_at',
        ],
        
        // Column order matters (for strict validation)
        'strict_order' => true,
        
        // Sample data for reference
        'sample_values' => [
            'site_code' => 'GT_JAKARTA_BARAT',
            'sales_order_number' => 'SO-005567-HH',
            'stock_keeping_unit' => '100220',
            'unit_quantity' => '2',
            'unit' => 'SLOF',
            'unit_price' => '6,790',
            'gross_value' => '13,580',
            'line_net_value' => '13,580',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sales Invoice Header Format (Legacy)
    |--------------------------------------------------------------------------
    */
    'sales_invoice_head' => [
        'name' => 'Sales Invoice Header',
        'file_pattern' => '*invoice*.csv',
        'version' => '1.0.0',
        'last_verified' => '2026-04-07',
        
        'required_columns' => [
            'so_date',
            'retailer_code',
            'business_name',
            'route',
            'sr_code',
            'sr_name',
            'principal_stock_keeping_unit',
            'description',
            'order_quantity',
            'order_amt',
            'invoice_number',
        ],
        
        'strict_order' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation Settings
    |--------------------------------------------------------------------------
    */
    'validation' => [
        // Abort import if format mismatch
        'abort_on_mismatch' => true,
        
        // Allow extra columns not in required list
        'allow_extra_columns' => true,
        
        // Trim whitespace from headers before comparison
        'trim_headers' => true,
        
        // Case-insensitive comparison
        'case_insensitive' => true,
        
        // Log format mismatches
        'log_mismatches' => true,
    ],

];
