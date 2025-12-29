<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Contracts\Activity;

class SalesInvoiceDetail extends Model
{
    use SoftDeletes, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept(['last_updated_at'])
            ->useLogName('sales_invoice_detail');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $props = $activity->properties->toArray();
        $props = array_merge($props, [
            'ip'         => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
        $activity->properties = collect($props);
    }


    protected $table = 'sales_invoice_details';

    protected $fillable = [
        'invoice_number',
        'site_code',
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
        'user_id',
        'is_sku_valid',
        'is_unique',
        'import_batch',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    protected $casts = [
        'unit_quantity' => 'decimal:2',
        'eaches_quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'gross_value' => 'decimal:2',
        'net_value' => 'decimal:2',
        'last_updated_at' => 'datetime',
        'is_sku_valid' => 'boolean',
        'is_unique' => 'boolean',
    ];

    public function head()
    {
        return $this->belongsTo(
            SalesInvoiceHead::class,
            'invoice_number',
            'invoice_number'
        );
    }
}
