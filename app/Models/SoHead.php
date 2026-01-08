<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Contracts\Activity;

class SoHead extends Model
{
    use SoftDeletes, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('so_head');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $props = $activity->properties->toArray();
        $props = array_merge($props, [
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
        $activity->properties = collect($props);
    }

    protected $table = 'so_heads';

    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'import_batch',
        'so_date',
        'so_number',
        'retailer_code',
        'business_name',
        'cat1',
        'cat2',
        'route',
        'name',
        'sr_code',
        'sr_name',
        'product_business_group',
        'principal_stock_keeping_unit',
        'description',
        'order_quantity',
        'order_amt',
        'confirmed_quantity',
        'confirmed_amt',
        'picked_quantity',
        'picked_amt',
        'packed_quantity',
        'packed_amt',
        'delivered_quantity',
        'invoice_amt',
        'sales_before_tax_amt',
        'tax_amt',
        'category',
        'invoice_discount',
        'so_status',
        'upload_status',
        'uploaded_at',
        'upload_message',
        'is_retailer_valid',
        'is_business_name_valid',
        'is_sku_valid',
        'available_stock',
        'stock_heinz',
        'stock_heinz_project',
        'preferred_unit_bisnis',
        'rec_areacode',
        'rec_comcode',
    ];

    protected $casts = [
        'so_date' => 'date',
        'uploaded_at' => 'datetime',

        'order_quantity' => 'integer',
        'confirmed_quantity' => 'integer',
        'picked_quantity' => 'integer',
        'packed_quantity' => 'integer',
        'delivered_quantity' => 'integer',

        'order_amt' => 'decimal:3',
        'confirmed_amt' => 'decimal:3',
        'picked_amt' => 'decimal:3',
        'packed_amt' => 'decimal:3',
        'invoice_amt' => 'decimal:3',
        'sales_before_tax_amt' => 'decimal:3',
        'tax_amt' => 'decimal:3',
        'invoice_discount' => 'decimal:3',

        'is_retailer_valid' => 'boolean',
        'is_sku_valid' => 'boolean',
    ];

    /**
     * Relationship to User
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Scope untuk filter by upload status
     */
    public function scopePending($query)
    {
        return $query->where('upload_status', 'pending');
    }

    public function scopeSent($query)
    {
        return $query->where('upload_status', 'sent');
    }

    public function scopeFailed($query)
    {
        return $query->where('upload_status', 'failed');
    }
}
