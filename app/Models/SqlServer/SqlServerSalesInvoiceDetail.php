<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class SqlServerSalesInvoiceDetail extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'tgu_tr_invoice_d_import';

    public $timestamps = false;

    protected $fillable = [
        'rec_comcode',
        'rec_areacode',
        'invimp_code',
        'invimp_no',
        'site_code',
        'invoice_number',
        'type',
        'line_number',
        'distributor_stock_keeping_unit',
        'unit_quantity',
        'unit',
        'eaches_quantity',
        'unit_price',
        'gross_value',
        'discount_percentage',
        'net_value',
        'last_updated_at',
        'no_plan',
        'margin',
        'harga_beli',
        'harga_beli_pricelist',
        'cogs',
        'cogs_harga_terakhir_pcs',
        'cogs_harga_terakhir_ctn',
        'cogs_by_price_list_pcs',
        'cogs_by_price_list_ctn',
        'cogs_invoice',
        'cogs_harga_terakhir_pcs_invoice',
        'cogs_harga_terakhir_ctn_invoice',
        'cogs_by_price_list_pcs_invoice',
        'cogs_by_price_list_ctn_invoice',
    ];
}
