# SO Tracking Feature Documentation

## Overview
SO Tracking provides real-time tracking of Sales Order (SO) from creation through dispatch, invoice generation, and delivery, including return tracking. This feature helps monitor the complete lifecycle of a sales order with visual timeline representation.

## Module Location
- **Page**: `app/Filament/Pages/SoTracking.php`
- **View**: `resources/views/filament/pages/so-tracking.blade.php`
- **Navigation**: `History & Reports` → `SO Tracking`

## Features

### 1. Search Interface
- **Input Field**: Enter SO Number to track
- **Search Action**: Fetches complete SO data and timeline
- **Empty State**: Shows initial prompt when no SO searched
- **Not Found State**: Displays message when SO doesn't exist

### 2. Sales Order Information Card
Displays basic SO details:
- **SO Number**: Sales order identifier
- **Invoice Number**: Generated invoice code
- **Client**: Business unit (e.g., TGU01, TGU02)
- **Customer Name**: End customer
- **Order Date**: When SO was created
- **Invoice Date**: When invoice was generated
- **Net Value**: Total order value (formatted as Rupiah)

### 3. Visual Timeline
Shows complete order lifecycle with color-coded status:

**Timeline Phases**:
1. **SO Created** (Blue) - Order placement date
2. **Dispatch** (Purple) - Dispatch document generated
   - Shows dispatch date and code
3. **Invoice Generated** (Indigo) - Invoice creation
   - Shows invoice date and number
4. **Delivered** (Green) - Order completion
   - Shows delivery date

**Visual Elements**:
- **Vertical line**: Continuous timeline connector
- **Icons**: Phase-specific icons (document, truck, receipt, check)
- **Color coding**: Each phase has distinct color
- **Date stamps**: Shows when each phase occurred

**Technical Implementation**:
- Absolute positioned vertical line (`absolute top-0 bottom-0 left-5 w-0.5`)
- Flex layout for phase items with proper spacing
- Icon with `flex-shrink-0` to prevent distortion
- Content with `min-w-0` for text truncation support

### 4. Product Detail Table
Shows all SKUs in the order with return tracking:

**Columns** (bordered grid layout):
1. **No**: Sequential number
2. **SKU**: Product code (monospace font)
3. **Nama Produk**: Product description
   - Shows return info if applicable (below product name)
4. **Qty**: Ordered quantity (right-aligned, bold)
5. **Unit**: Unit of measure (centered)
6. **Status**: Order status badge (centered)
   - ✓ **Terkirim** (Green) - Fully delivered
   - ⚠ **Sebagian Return** (Yellow) - Partial return
   - ✗ **Full Return** (Red) - Complete return
7. **Harga/Unit**: Unit price (right-aligned)
8. **Total**: Net value (right-aligned, green, bold)

**Footer**:
- **Grand Total**: Sum of all line items

**Styling**:
- `border-collapse` table with full grid borders
- Consistent column widths (w-12, w-16, w-20, w-24, w-32, w-36)
- Hover effect on rows
- Color-coded status badges
- Dark mode support

### 5. Return Details Section
Displayed only if returns exist:

**Section Header**:
- Warning icon (arrow-uturn-left)
- Shows count of returned items

**Description**:
- Total quantity returned
- Return code
- Return date and timestamp
- Return description/reason
- **Bundled Shipment Warning**: Shows alert if return quantity exceeds sent quantity (indicates multiple SOs in one shipment)

**Return Table Columns** (bordered grid layout):
1. **No**: Sequential number
2. **SKU**: Product code
   - "(dari SO lain)" label if SKU not in current SO
3. **Nama Produk**: Product name
4. **Qty Kirim**: Quantity sent (blue)
5. **Qty Return**: Quantity returned (orange, bold)
   - Shows CTN quantity if available
6. **Net (Diterima)**: Net received (green, bold)
   - Shows "Full Return" label if net = 0
   - Shows "N/A" if SKU from different SO
7. **Alasan**: Return reason

**Footer**:
- Total of all sent quantities (from this SO only)
- Total of all returned quantities
- Net total (delivered - returned)

**Visual Indicators**:
- Background highlight for SKUs from other SOs
- Color-coded quantities (blue=sent, orange=return, green=net)
- Warning background color theme

## Database Structure

### Primary Tables
1. **vendor_sales_order_h** - SO header
   - Fields: `so_number`, `order_date`, `customer_name`, `client`
   
2. **tgu_tr_invoice_h_import** - Invoice header
   - Fields: `invoice_number`, `sales_order_number`, `invoice_date`, `client`, `net_value`
   
3. **tgu_tr_invoice_d_import** - Invoice details (line items)
   - Fields: `invoice_number`, `distributor_stock_keeping_unit`, `unit_quantity`, `unit`, `unit_price`, `net_value`
   
4. **TGU_dispatch_h** - Dispatch records
   - Fields: `Dpcth_code_h`, `Dpcth_SO`, `Dpcth_trans_date`
   
5. **tgu_ms_product_Business** - Product master (with Business filter)
   - Fields: `SKU_Business`, `Business`, `SKU_description`
   - **CRITICAL**: Must filter by `Business` column to prevent duplicates
   
6. **TGU_return_h** - Return header
   - Fields: `retur_code_h`, `InvNo_Retur`, `rec_dateupdate`, `description`
   
7. **TGU_return_d** - Return details
   - Fields: `retur_code_h`, `req_sku_retur`, `req_qty_retur_pcs`, `req_qty_retur_ctn`, `reason_retur`

## Query Logic

### Main Query Structure
```php
// Invoice Header
DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import as inv')
    ->where('inv.sales_order_number', $soNumber)
    ->select(['invoice_number', 'sales_order_number', 'invoice_date', 'client', 'net_value'])
    ->first()

// Invoice Details with Product Info
DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_d_import as invd')
    ->leftJoin('tgu_ms_product_Business as p', function($join) use ($client) {
        $join->on('invd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
             ->where('p.Business', '=', $client); // BUSINESS FILTER
    })
    ->where('invd.invoice_number', $invoiceNumber)
    ->select([...])
    ->get()

// Dispatch Info
DB::connection('sqlsrv_tgu')
    ->table('TGU_dispatch_h')
    ->where('Dpcth_SO', $invoiceNumber)
    ->select('Dpcth_code_h', 'Dpcth_trans_date')
    ->first()

// Return Header
DB::connection('sqlsrv_tgu')
    ->table('TGU_return_h')
    ->where('InvNo_Retur', $invoiceNumber)
    ->select('retur_code_h', 'rec_dateupdate', 'description')
    ->first()

// Return Details
DB::connection('sqlsrv_tgu')
    ->table('TGU_return_d')
    ->where('retur_code_h', $returnCode)
    ->select([...])
    ->get()
    ->map(function($item) {
        // Calculate total return quantity
        $item->qty_return_total = ($item->req_qty_retur_ctn * 24) + $item->req_qty_retur_pcs;
        return $item;
    })
```

### Status Calculation Logic
```php
$qtyReturn = $returnData ? $returnData->qty_return_total : 0;
$qtyNet = $detail->qty - $qtyReturn;

if ($qtyReturn == 0) {
    $status = 'Terkirim';
    $statusColor = 'success'; // Green
    $statusIcon = '✓';
} elseif ($qtyNet == 0) {
    $status = 'Full Return';
    $statusColor = 'danger'; // Red
    $statusIcon = '✗';
} else {
    $status = 'Sebagian Return';
    $statusColor = 'warning'; // Yellow
    $statusIcon = '⚠';
}
```

## Common Issues and Solutions

### 1. Duplicate SKU Rows
**Problem**: Each SKU appears multiple times in product detail table

**Root Cause**: ProductBusiness join without Business filter returns all business units

**Solution**: Add `whereColumn` filter on Business:
```php
->leftJoin('tgu_ms_product_Business as p', function($join) use ($client) {
    $join->on('invd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
         ->where('p.Business', '=', $client);
})
```

**Files Fixed**:
- `app/Filament/Pages/SoTracking.php` - Line ~117 (product detail query)

### 2. isEmpty() Error on $returns
**Problem**: Error "Call to a member function isEmpty() on array"

**Root Cause**: `$returns` initialized as array `[]` but used as Collection

**Solution**: Initialize as Collection:
```php
$returns = collect(); // Instead of $returns = []
```

**Files Fixed**:
- `app/Filament/Pages/SoTracking.php` - Line ~163

### 3. Timeline Misalignment
**Problem**: Vertical line breaks between timeline items, icons misaligned

**Root Cause**: Using `border-l-2` on each timeline item creates broken lines

**Solution**: Use absolute positioned div for continuous line:
```html
<!-- Container with relative positioning -->
<div class="relative pl-12">
    <!-- Continuous vertical line -->
    <div class="absolute top-0 bottom-0 left-5 w-0.5 bg-gray-200"></div>
    
    <!-- Timeline items -->
    @foreach($timeline as $track)
    <div class="relative flex gap-4 pb-8">
        <!-- Icon with flex-shrink-0 -->
        <div class="relative z-10 flex-shrink-0 w-10 h-10 ...">
            <x-heroicon-o-document ... />
        </div>
        <!-- Content with min-w-0 -->
        <div class="flex-1 min-w-0">...</div>
    </div>
    @endforeach
</div>
```

### 4. Table Borders Misaligned
**Problem**: Table header and body cells not aligned, no grid borders

**Solution**: Apply consistent border styling:
```html
<table class="w-full text-sm border-collapse">
    <thead>
        <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 w-12">...</th>
    </thead>
    <tbody>
        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3">...</td>
    </tbody>
    <tfoot>
        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3">...</td>
    </tfoot>
</table>
```

**Key Points**:
- Use `border-collapse` on table
- Apply same border classes to all th/td elements
- Use width classes (w-12, w-16, etc.) for column consistency
- Remove `divide-y` classes when using borders

**Files Fixed**:
- `resources/views/filament/pages/so-tracking.blade.php` - Lines ~130-220, ~220-310

## UI/UX Features

### 1. Color Scheme
- **Blue** (#3b82f6): SO Created, Qty Sent
- **Purple** (#8b5cf6): Dispatch phase
- **Indigo** (#6366f1): Invoice phase
- **Green** (#22c55e): Delivered, Net Received
- **Orange** (#f59e0b): Qty Return
- **Yellow** (#eab308): Partial Return warning
- **Red** (#ef4444): Full Return

### 2. Responsive Design
- Tables with `overflow-x-auto` for mobile
- Proper padding and spacing
- Dark mode support throughout

### 3. Data Formatting
- **Dates**: `d M Y H:i` format (e.g., "12 Feb 2026 14:30")
- **Prices**: Indonesian format with Rp prefix and thousand separators
- **Quantities**: Thousand separators for readability

### 4. Visual Hierarchy
- Card-based sections
- Clear section headers with icons
- Spacing between major sections
- Hover effects on interactive elements

## Performance Considerations

1. **Business Filter**: Reduces join result set significantly
2. **Lazy Loading**: Returns only loaded when exist
3. **Product Join**: Left join allows for missing product data
4. **Collection Methods**: Used for efficient data transformation

## Future Enhancements
1. **Export**: CSV export of SO tracking data
2. **Print**: Dedicated print view
3. **Multi-SO Search**: Track multiple SOs at once
4. **Timeline Phases**: Add more granular phases (payment, warehouse, etc.)
5. **Notifications**: Alert on status changes
6. **Historical View**: Show all status changes with timestamps

## Related Documentation
- [SKU History Documentation](SKU_HISTORY_DOCUMENTATION.md)
- [Invoice Management](INVOICE_MANAGEMENT_DOCUMENTATION.md)
- [Database Tables](DATABASE_TABLES.md)

## Change Log

### 2026-02-12
- **Business Filter Fix**: Added Business filter to ProductBusiness join to prevent duplicate SKUs
- **Collection Fix**: Changed `$returns = []` to `$returns = collect()` to fix isEmpty() error
- **Timeline Layout**: Fixed vertical line positioning with absolute div, proper icon/content alignment
- **Table Borders**: Implemented consistent grid borders across all tables (product detail, return detail)
- **Visual Polish**: Added proper widths, alignment, and spacing to table columns
- **Documentation Created**

---
**Last Updated**: February 12, 2026
**Version**: 1.0
**Module Status**: Active - Production Ready
