<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class TrInvDraftMain extends Model
{
    protected $connection = 'sqlsrv_tgu'; // Sesuaikan dengan nama koneksi SQL Server
    protected $table = 'tr_inv_draft_main';

    public $timestamps = false;

    // Composite primary key: Tr_Inv_draft_main_Code (Key 1), invoice_number (Key 2)
    // Laravel doesn't support composite keys well by default
    protected $primaryKey = 'Tr_Inv_draft_main_Code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        // Audit Fields
        'rec_usercreated',
        'rec_userupdate',
        'rec_datecreated',
        'rec_dateupdate',
        'rec_status',
        'rec_comcode',
        'rec_areacode',

        // Key Fields
        'Tr_Inv_draft_main_Code',
        'invoice_number',

        // Transaction Fields
        'Tr_SO_main_Code',
        'Inv_Date',
        'Date_Inv_Draft',
        'Value_Inv_Draft',
        'Ms_bisnis',
        'Picking_Check',          // Comment: Picking-Packing-Done
        'Valid_Check',            // Comment: Allocated - pickpack - Cancel - Confirm
        'Retailer_Code',
        'generator_code_print',
        'date_generator_code_print',
        'inv_status_pod',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'Inv_Date' => 'datetime',
        'Date_Inv_Draft' => 'datetime',
        'Value_Inv_Draft' => 'decimal:4',
        'date_generator_code_print' => 'datetime',
    ];
}
