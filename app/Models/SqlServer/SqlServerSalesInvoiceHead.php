<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class SqlServerSalesInvoiceHead extends Model
{
    protected $connection = 'sqlsrv_tgu'; // sesuaikan dengan nama koneksi SQL Server kamu
    protected $table = 'tgu_tr_invoice_h_import';

    public $timestamps = false; 

    protected $primaryKey = 'invoice_number'; // Assuming invoice_number is a better candidate for PK or composite, but keeping it simple for now or strictly following the image which shows keys.
    // Image shows rec_comcode, rec_areacode, invimp_code, invoice_number as keys. 
    // Laravel doesn't support composite keys well by default without traits. 
    // For now, I'll stick to the fillables and table name update as requested.
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'rec_usercreated',
        'rec_userupdate',
        'rec_datecreated',
        'rec_dateupdate',
        'rec_status',
        'rec_comcode',
        'rec_areacode',
        'invimp_code',
        'site_code',
        'invoice_number',
        'sales_order_number',
        'type',
        'van_eod_number',
        'cashbill_number',
        'retailer_code',
        'retailer_name',
        'sales_representative_code',
        'invoice_date',
        'sales_order_date',
        'delivered_date',
        'proof_of_delivery_date',
        'terms',
        'remarks',
        'billing_retailer_code',
        'billing_retailer_name',
        'invoice_discount',
        'invoice_discrepancy',
        'promotional_discount',
        'line_count',
        'net_value',
        'remarks2',
        'customer_purchase_order_number',
        'last_updated_at',
        'branch_code',
        'status',
        'movloc_code',
        'inv_code_lucia',
        'status_operasi',
        'value_payment_lucia',
        'date',
        'double',
        'no_plan',
        'client',
        'client_status',
        'Dispatch_to',
        'Kulier',
        'value_print',
        'impval_code',
        'impval_code_status',
        'generator_code_print',
        'date_generator_code_print',
        'status_invoice_jasa',
    ];
}
