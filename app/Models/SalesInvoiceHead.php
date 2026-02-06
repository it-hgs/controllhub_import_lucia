<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Prunable;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Contracts\Activity;

class SalesInvoiceHead extends Model
{
    use SoftDeletes, Prunable, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept(['last_updated_at']) // Exclude noisy internal timestamp updates
            ->useLogName('sales_invoice_head');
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

    protected $table = 'sales_invoice_heads';

    protected $primaryKey = 'id';
    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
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
        'upload_status',
        'uploaded_at',
        'upload_message',
        'is_retailer_valid',
        'is_terms_valid',
        'is_invoice_unique',
        'user_id',
        'import_batch',
        // Sync validation columns
        'so_invoice_h_id',
        'sync_validation_status',
        'sync_validation_message',
        'validated_at',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    protected $casts = [
        'invoice_date' => 'date',
        'sales_order_date' => 'date',
        'delivered_date' => 'date',
        'proof_of_delivery_date' => 'date',
        'last_updated_at' => 'datetime',

        'uploaded_at' => 'datetime',
        'validated_at' => 'datetime',

        'invoice_discount' => 'decimal:2',
        'invoice_discrepancy' => 'decimal:2',
        'promotional_discount' => 'decimal:2',
        'net_value' => 'decimal:2',
        'is_retailer_valid' => 'boolean',
        'is_terms_valid' => 'boolean',
        'is_invoice_unique' => 'boolean',
        'so_invoice_h_id' => 'integer',
    ];

    public function details()
    {
        return $this->hasMany(SalesInvoiceDetail::class, 'invoice_number', 'invoice_number')
                    ->where('user_id', $this->user_id);
    }

    /**
     * Relasi ke SO Invoice (data yang dikirim ke vendor)
     */
    public function soInvoice()
    {
        return $this->belongsTo(\App\Models\SoInvoiceH::class, 'so_invoice_h_id');
    }

    protected static function booted()
    {
        static::deleting(function (SalesInvoiceHead $head) {
            // Jangan ikut forceDelete, cukup softDelete detailnya juga
            if (! $head->isForceDeleting()) {
                $head->details()->delete();
            } else {
                // Jika suatu saat kamu forceDelete head, detail juga dihapus permanen
                $head->details()->forceDelete();
            }
        });
    }

    /**
     * Get the prunable model query.
     */
    public function prunable()
    {
        return static::withTrashed()
            ->where('upload_status', 'sent')
            ->where('uploaded_at', '<=', now()->subMonth());
    }
}
