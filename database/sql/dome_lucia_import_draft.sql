-- ============================================================================
-- DOME Lucia Import Draft Tables
-- Created for: SQL Server RCM Database (sqlsrv_tgu connection)
-- Purpose: Store imported SO data from Lucia before validation & sync to RCM
-- 
-- Naming Convention: dome_{source}_{purpose}_{type}
-- - dome_   : DOME application namespace (not RCM native)
-- - lucia_  : Data source (Lucia vendor)
-- - import_draft_ : Purpose (draft before sync)
-- - h/d     : Header/Detail
-- ============================================================================

-- ============================================================================
-- TABLE: dome_lucia_import_draft_h (Header)
-- ============================================================================
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'dome_lucia_import_draft_h')
BEGIN
    CREATE TABLE dome_lucia_import_draft_h (
        -- Primary Key
        id BIGINT IDENTITY(1,1) PRIMARY KEY,
        
        -- ==================== CSV DATA (from Lucia) ====================
        site_code NVARCHAR(50) NOT NULL,
        sales_order_number NVARCHAR(100) NOT NULL,
        type NVARCHAR(50) NULL,
        auxiliary_number NVARCHAR(100) NULL,
        company_code NVARCHAR(50) NULL,
        customer_purchase_order_number NVARCHAR(100) NULL,
        van_eod_number NVARCHAR(100) NULL,
        cashbill_number NVARCHAR(100) NULL,
        retailer_code NVARCHAR(100) NOT NULL,
        sales_representative_code NVARCHAR(100) NULL,
        order_date DATE NULL,
        terms INT DEFAULT 0,
        payment_method INT DEFAULT 0, -- 0=Cash, 1=Credit
        remarks NVARCHAR(500) NULL,
        billing_retailer_code NVARCHAR(100) NULL,
        invoice_discount DECIMAL(18,2) DEFAULT 0,
        line_count INT DEFAULT 0,
        net_value DECIMAL(18,2) DEFAULT 0,
        vendor_status NVARCHAR(50) NULL,
        vendor_last_updated_at DATETIME2 NULL,
        
        -- ==================== RCM AREA ====================
        rec_areacode NVARCHAR(50) NULL,
        rec_comcode NVARCHAR(50) NULL,
        preferred_unit_bisnis NVARCHAR(100) NULL,
        
        -- ==================== VALIDATION FLAGS ====================
        is_format_valid BIT DEFAULT 0,
        is_retailer_valid BIT NULL,
        is_terms_valid BIT NULL,
        is_sku_valid BIT NULL,
        is_stock_valid BIT NULL,
        is_duplicate BIT DEFAULT 0,
        has_gantungan BIT DEFAULT 0,
        gantungan_amount DECIMAL(18,2) DEFAULT 0,
        available_stock INT DEFAULT 0,
        total_qty_ordered INT DEFAULT 0,
        is_stock_sufficient BIT NULL,
        is_business_name_valid BIT NULL,
        rcm_business_name NVARCHAR(200) NULL,
        valid_sku_count INT DEFAULT 0,
        invalid_sku_count INT DEFAULT 0,
        validation_message NVARCHAR(MAX) NULL,
        validated_at DATETIME2 NULL,
        
        -- ==================== INVOICE ====================
        invoice_status NVARCHAR(50) DEFAULT 'PENDING',
        invoice_number NVARCHAR(100) NULL,
        invoice_date DATE NULL,
        invoice_generated_at DATETIME2 NULL,
        
        -- ==================== APPROVAL ====================
        approval_status NVARCHAR(50) DEFAULT 'PENDING',
        approved_by INT NULL,
        approved_at DATETIME2 NULL,
        approval_notes NVARCHAR(MAX) NULL,
        
        -- ==================== SYNC TO RCM ====================
        sync_status NVARCHAR(50) DEFAULT 'PENDING',
        synced_at DATETIME2 NULL,
        sync_message NVARCHAR(MAX) NULL,
        sync_attempts INT DEFAULT 0,
        
        -- ==================== IMPORT METADATA ====================
        import_timestamp DATETIME2 NOT NULL DEFAULT GETDATE(),
        import_filename NVARCHAR(500) NOT NULL,
        import_folder NVARCHAR(500) NULL,
        import_user_id INT NULL,
        import_user_name NVARCHAR(200) NULL,
        import_batch NVARCHAR(100) NULL,
        import_row_number INT NULL,
        import_file_size BIGINT NULL,
        import_file_modified_at DATETIME2 NULL,
        import_source_system NVARCHAR(100) DEFAULT 'LUCIA',
        import_metadata NVARCHAR(MAX) NULL, -- JSON for additional metadata
        
        -- ==================== DEPRECATED SKU ====================
        has_deprecated_sku BIT DEFAULT 0,
        deprecated_sku_count INT DEFAULT 0,
        deprecated_sku_details NVARCHAR(MAX) NULL, -- JSON
        
        -- ==================== SOFT DELETE ====================
        deleted_at DATETIME2 NULL,
        
        -- ==================== TIMESTAMPS ====================
        created_at DATETIME2 NOT NULL DEFAULT GETDATE(),
        updated_at DATETIME2 NOT NULL DEFAULT GETDATE()
    );

    -- Indexes
    CREATE INDEX idx_lucia_draft_h_so_number ON dome_lucia_import_draft_h(sales_order_number);
    CREATE INDEX idx_lucia_draft_h_retailer ON dome_lucia_import_draft_h(retailer_code);
    CREATE INDEX idx_lucia_draft_h_order_date ON dome_lucia_import_draft_h(order_date);
    CREATE INDEX idx_lucia_draft_h_import_batch ON dome_lucia_import_draft_h(import_batch);
    CREATE INDEX idx_lucia_draft_h_sync_status ON dome_lucia_import_draft_h(sync_status);
    CREATE INDEX idx_lucia_draft_h_approval_status ON dome_lucia_import_draft_h(approval_status);
    CREATE INDEX idx_lucia_draft_h_import_timestamp ON dome_lucia_import_draft_h(import_timestamp);
    CREATE INDEX idx_lucia_draft_h_deleted_at ON dome_lucia_import_draft_h(deleted_at);
    
    PRINT 'Table dome_lucia_import_draft_h created successfully';
END
ELSE
BEGIN
    PRINT 'Table dome_lucia_import_draft_h already exists';
END
GO

-- ============================================================================
-- TABLE: dome_lucia_import_draft_d (Detail)
-- ============================================================================
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'dome_lucia_import_draft_d')
BEGIN
    CREATE TABLE dome_lucia_import_draft_d (
        -- Primary Key
        id BIGINT IDENTITY(1,1) PRIMARY KEY,
        
        -- Foreign Key to Header
        dome_lucia_import_draft_h_id BIGINT NOT NULL,
        
        -- ==================== CSV DATA ====================
        site_code NVARCHAR(50) NOT NULL,
        sales_order_number NVARCHAR(100) NOT NULL,
        type NVARCHAR(50) NULL,
        line_number INT NOT NULL,
        stock_keeping_unit NVARCHAR(100) NOT NULL,
        unit_quantity DECIMAL(18,3) DEFAULT 0,
        unit NVARCHAR(50) NULL,
        eaches_quantity DECIMAL(18,3) DEFAULT 0,
        unit_price DECIMAL(18,3) DEFAULT 0,
        gross_value DECIMAL(18,3) DEFAULT 0,
        discount_percentage DECIMAL(18,2) DEFAULT 0,
        line_net_value DECIMAL(18,3) DEFAULT 0,
        vendor_last_updated_at DATETIME2 NULL,
        
        -- ==================== VALIDATION ====================
        is_sku_valid BIT NULL,
        is_stock_available BIT NULL,
        available_stock DECIMAL(18,3) DEFAULT 0,
        validation_message NVARCHAR(MAX) NULL,
        
        -- ==================== DEPRECATED SKU ====================
        is_deprecated_sku BIT DEFAULT 0,
        replacement_sku NVARCHAR(100) NULL,
        deprecated_sku_message NVARCHAR(500) NULL,
        
        -- ==================== SKU CHANGE TRACKING ====================
        original_sku NVARCHAR(100) NULL,
        sku_change_note NVARCHAR(500) NULL,
        sku_changed_at DATETIME2 NULL,
        sku_changed_by INT NULL,
        
        -- ==================== IMPORT METADATA ====================
        import_timestamp DATETIME2 NOT NULL DEFAULT GETDATE(),
        import_filename NVARCHAR(500) NOT NULL,
        import_folder NVARCHAR(500) NULL,
        import_batch NVARCHAR(100) NULL,
        import_row_number INT NULL,
        import_metadata NVARCHAR(MAX) NULL, -- JSON
        
        -- ==================== SOFT DELETE ====================
        deleted_at DATETIME2 NULL,
        
        -- ==================== TIMESTAMPS ====================
        created_at DATETIME2 NOT NULL DEFAULT GETDATE(),
        updated_at DATETIME2 NOT NULL DEFAULT GETDATE(),
        
        -- Foreign Key Constraint
        CONSTRAINT fk_lucia_draft_d_header 
            FOREIGN KEY (dome_lucia_import_draft_h_id) 
            REFERENCES dome_lucia_import_draft_h(id) 
            ON DELETE CASCADE
    );

    -- Indexes
    CREATE INDEX idx_lucia_draft_d_header_id ON dome_lucia_import_draft_d(dome_lucia_import_draft_h_id);
    CREATE INDEX idx_lucia_draft_d_so_number ON dome_lucia_import_draft_d(sales_order_number);
    CREATE INDEX idx_lucia_draft_d_sku ON dome_lucia_import_draft_d(stock_keeping_unit);
    CREATE INDEX idx_lucia_draft_d_import_batch ON dome_lucia_import_draft_d(import_batch);
    CREATE INDEX idx_lucia_draft_d_import_timestamp ON dome_lucia_import_draft_d(import_timestamp);
    CREATE INDEX idx_lucia_draft_d_deleted_at ON dome_lucia_import_draft_d(deleted_at);
    
    PRINT 'Table dome_lucia_import_draft_d created successfully';
END
ELSE
BEGIN
    PRINT 'Table dome_lucia_import_draft_d already exists';
END
GO

-- ============================================================================
-- SAMPLE QUERIES
-- ============================================================================
/*
-- Get all imports from today
SELECT * FROM dome_lucia_import_draft_h 
WHERE CAST(import_timestamp AS DATE) = CAST(GETDATE() AS DATE)
ORDER BY import_timestamp DESC;

-- Get imports by filename
SELECT h.*, COUNT(d.id) as detail_count 
FROM dome_lucia_import_draft_h h
LEFT JOIN dome_lucia_import_draft_d d ON h.id = d.dome_lucia_import_draft_h_id
WHERE h.import_filename LIKE '%lucia%'
GROUP BY h.id, h.sales_order_number, h.retailer_code, h.import_timestamp, h.import_filename
ORDER BY h.import_timestamp DESC;

-- Get pending sync records
SELECT * FROM dome_lucia_import_draft_h
WHERE sync_status = 'PENDING' 
AND approval_status = 'APPROVED'
AND is_retailer_valid = 1
AND is_sku_valid = 1
AND deleted_at IS NULL;

-- Get validation summary by import batch
SELECT 
    import_batch,
    COUNT(*) as total_records,
    SUM(CASE WHEN is_retailer_valid = 1 THEN 1 ELSE 0 END) as retailer_valid,
    SUM(CASE WHEN is_sku_valid = 1 THEN 1 ELSE 0 END) as sku_valid,
    SUM(CASE WHEN sync_status = 'SYNCED' THEN 1 ELSE 0 END) as synced
FROM dome_lucia_import_draft_h
WHERE deleted_at IS NULL
GROUP BY import_batch;
*/
