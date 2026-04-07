# Admin Panel Structure

## Panel Configuration

| Setting | Value |
|---------|-------|
| **Panel ID** | `admin` |
| **Path** | `/admin` |
| **Brand** | (default) |
| **Color** | Blue |
| **Provider** | `AdminPanelProvider.php` |

## Resources (16)

| Resource | Navigation Group | Model | Connection |
|----------|------------------|-------|------------|
| `SalesOrderHResource` | Vendor SO & Draft Ready | VendorSalesOrderH | mysql |
| `SalesOrderDResource` | Vendor SO & Draft Ready | VendorSalesOrderD | mysql |
| `InvoiceReadyHResource` | Vendor SO & Draft Ready | InvoiceReadyH | mysql |
| `InvoiceReadyDResource` | Vendor SO & Draft Ready | InvoiceReadyD | mysql |
| `SkuHistoryResource` | Vendor SO & Draft Ready | SkuHistory | sqlsrv_tgu |
| `SoRejectedResource` | Vendor SO & Draft Ready | SoRejected | mysql |
| `CekremaksResource` | Invoice Management | SalesInvoiceHead | mysql |
| `ArCustomerResource` | Finance | ArCustomer | sqlsrv_tgu |
| `PaymentHistoryResource` | Finance | PaymentHistory | sqlsrv_tgu |
| `DispatchMonitoringResource` | Warehouse | Dispatch | sqlsrv_tgu |
| `PjpAssignmentResource` | PJP Management | PjpAssignment | mysql |
| `CustomerImportResource` | Customer Management | CustomerImport | mysql |
| `RetailerResource` | Master Data | Retailer | sqlsrv_tgu |
| `SkuReplacementResource` | Master Data | SkuReplacement | mysql |
| `UserResource` | App Settings | User | mysql |
| `ActivityLogResource` | App Settings | ActivityLog | mysql |

## Pages (18)

| Page | Navigation Group | Path |
|------|------------------|------|
| `VendorSoDashboard` | Vendor SO & Draft Ready | `/admin/vendor-so` |
| `SoTracking` | Vendor SO & Draft Ready | `/admin/so-tracking` |
| `ArDashboard` | Finance | `/admin/ar-dashboard` |
| `ArCustomerList` | Finance | `/admin/ar-customers` |
| `ArCustomerDetail` | - | `/admin/ar-customer/{id}` |
| `PaymentHistoryList` | Finance | `/admin/payment-history` |
| `VendorAnalyticsDashboard` | Analytics | `/admin/vendor-analytics` |
| `SalesAnalytics` | Analytics | `/admin/sales-analytics` |
| `CustomerAnalytics` | Analytics | `/admin/customer-analytics` |
| `StockDashboard` | Warehouse | `/admin/stock` |
| `StockRealtime` | Warehouse | `/admin/stock-realtime` |
| `StockDetail` | - | `/admin/stock/{sku}` |
| `StockRackDetail` | - | `/admin/stock-rack/{id}` |
| `SkuTracking` | Warehouse | `/admin/sku-tracking` |
| `DispatchDashboard` | Warehouse | `/admin/dispatch` |
| `DispatchReconciliationDashboard` | Dispatch Monitoring | `/admin/dispatch-reconciliation` |
| `TutorialImport` | Bantuan | `/admin/tutorial` |
| `Documentation` | System | `/admin/docs` |
| `ChatRoom` | - | `/admin/chat` |

## Auth Pages

| Page | Path |
|------|------|
| `Login` | `/admin/login` |
| `Register` | `/admin/register` |

## Widgets (23)

### Location: `app/Filament/Widgets/`

```
Widgets/
├── Analytics/
│   ├── CustomerOverviewWidget.php
│   ├── CustomerSegmentWidget.php
│   ├── PaymentAgingWidget.php
│   ├── SalesByCityWidget.php
│   ├── SalesBySalespersonWidget.php
│   ├── SalesComparisonWidget.php
│   ├── SalesTrendWidget.php
│   ├── TopCustomersWidget.php
│   └── TopProductsWidget.php
├── Ar/
│   ├── ArByStoreTypeWidget.php
│   ├── ArSummaryWidget.php
│   ├── ArTopCustomersWidget.php
│   ├── CollectionPerformanceWidget.php
│   ├── PaymentMethodWidget.php
│   └── PaymentSourceWidget.php
├── VendorSo/
│   ├── VendorSoDailyImportWidget.php
│   ├── VendorSoFlowChartWidget.php
│   ├── VendorSoRejectedByStoreWidget.php
│   ├── VendorSoRejectedSkuWidget.php
│   ├── VendorSoRejectionTypeWidget.php
│   └── VendorSoStatsWidget.php
└── ClockWidget.php
```

## Navigation Groups (Defined Order)

```php
->navigationGroups([
    'Vendor SO & Draft Ready',
    'Invoice Management',
    'Finance',
    'Analytics',
    'Warehouse',
    'Dispatch Monitoring',
    'PJP Management',
    'Customer Management',
    'History',
    'Master Data',
    'App Settings',
    'Bantuan',
    'System',
])
```

## Plugins

| Plugin | Purpose |
|--------|---------|
| FilamentShield | Role & Permission management |

## Importers

| Importer | Model | CSV Source |
|----------|-------|------------|
| `SalesInvoiceHeadImporter` | SalesInvoiceHead | Invoice headers |
| `SalesInvoiceDetailImporter` | SalesInvoiceDetail | Invoice details |
| `VendorSalesOrderHImporter` | VendorSalesOrderH | SO headers |
| `VendorSalesOrderDImporter` | VendorSalesOrderD | SO details |
| `CustomerImportImporter` | CustomerImport | Customer data |
| `PjpAssignmentImporter` | PjpAssignment | PJP assignments |
| `SkuReplacementImporter` | SkuReplacement | SKU replacements |

## File Structure

```
app/Filament/
├── Exports/
├── Imports/
│   ├── CustomerImportImporter.php
│   ├── PjpAssignmentImporter.php
│   ├── SalesInvoiceDetailImporter.php
│   ├── SalesInvoiceHeadImporter.php
│   ├── SkuReplacementImporter.php
│   ├── VendorSalesOrderDImporter.php
│   └── VendorSalesOrderHImporter.php
├── Pages/
│   ├── Analytics/
│   ├── Ar/
│   ├── Auth/
│   ├── Dispatch/
│   ├── Finance/
│   ├── Stock/
│   ├── VendorSo/
│   ├── ChatRoom.php
│   ├── Documentation.php
│   └── TutorialImport.php
├── Resources/
│   ├── ArCustomerResource/
│   ├── CustomerImports/
│   ├── DispatchMonitoringResource/
│   ├── InvoiceReady/
│   ├── Pjp/
│   ├── Retailers/
│   ├── SalesInvoice/
│   ├── SalesOrder/
│   ├── SkuReplacement/
│   ├── ActivityLogResource.php
│   ├── PaymentHistoryResource.php
│   ├── SkuHistoryResource.php
│   ├── SoRejectedResource.php
│   └── UserResource.php
└── Widgets/
    ├── Analytics/
    ├── Ar/
    ├── VendorSo/
    └── ClockWidget.php
```

---

**Last Updated:** April 2026
