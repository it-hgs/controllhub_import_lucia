<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SoInvoiceH extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'so_invoice_h';

    protected $fillable = [
        'order_code_h',
        'so_number',
        'retailer_code',
        'business_name',
        'so_date',
        'sr_code',
        'sr_name',
        'route',
        'name',
        'rec_areacode',
        'branch',
        'cat1',
        'cat2',
        'payment_method',
        'preferred_unit_bisnis',
        'total_items',
        'total_quantity',
        'total_amount',
        'tax_amount',
        'grand_total',
        'category',
        'so_status',
        'approval_status',
        'approved_by',
        'approved_at',
        'approval_notes',
        'invoice_status',
        'invoice_number',
        'invoice_date',
        'invoice_generated_at',
        'sync_status',
        'external_reference',
        'synced_at',
        'sync_message',
        'sync_attempts',
        // Vendor sync validation fields
        'sales_invoice_head_id',
        'vendor_invoice_number',
    ];

    protected $casts = [
        'so_date' => 'date',
        'total_items' => 'integer',
        'total_quantity' => 'integer',
        'total_amount' => 'decimal:3',
        'tax_amount' => 'decimal:3',
        'grand_total' => 'decimal:3',
        'approved_at' => 'datetime',
        'invoice_date' => 'date',
        'invoice_generated_at' => 'datetime',
        'synced_at' => 'datetime',
        'sync_attempts' => 'integer',
        'deleted_at' => 'datetime',
        'sales_invoice_head_id' => 'integer',
    ];

    /**
     * Get the user who approved this invoice
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get all detail items
     */
    public function details(): HasMany
    {
        return $this->hasMany(SoInvoiceD::class, 'so_invoice_h_id');
    }

    /**
     * Scope for pending invoices
     */
    public function scopePending($query)
    {
        return $query->where('approval_status', 'PENDING');
    }

    /**
     * Scope for approved invoices
     */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'APPROVED');
    }

    /**
     * Scope for generated invoices
     */
    public function scopeGenerated($query)
    {
        return $query->where('invoice_status', 'GENERATED');
    }

    /**
     * Scope for synced invoices
     */
    public function scopeSynced($query)
    {
        return $query->where('sync_status', 'SYNCED');
    }

    /**
     * Relasi ke Sales Invoice dari vendor
     */
    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoiceHead::class, 'sales_invoice_head_id');
    }
}
