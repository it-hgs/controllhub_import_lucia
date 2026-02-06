<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceStagingH extends Model
{
    use SoftDeletes;

    protected $table = 'invoice_staging_h';

    protected $fillable = [
        'vendor_so_id',
        'vendor_so_code',
        'vendor_so_number',
        'invimp_code',
        'invoice_number',
        'sales_order_number',
        // Vendor fields untuk export
        'type',
        'auxiliary_number',
        'company_code',
        'customer_purchase_order_number',
        'van_eod_number',
        'cashbill_number',
        'retailer_code',
        'original_retailer_code',
        'sales_representative_code',
        'business_name',
        'header_order_date',
        'header_request_delivery_date',
        'terms',
        'remarks',
        'billing_retailer_code',
        'invoice_discount',
        'invoice_date',
        'delivered_date',
        'gross_value',
        'original_gross_value',
        'discount_value',
        'ppn_value',
        'original_ppn_value',
        'net_value',
        'original_net_value',
        'line_count',
        'original_item_count',
        'original_items_summary',
        'rec_comcode',
        'rec_areacode',
        'site_code',
        'payment_method',
        'order_type',
        'status',
        'vendor_status',
        'vendor_last_updated_at',
        'synced_with_compare',
        'synced_at',
        'sync_changes_log',
        'approved_for_sending',
        'approved_at',
        'approved_by',
        'error_message',
        'sent_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'header_order_date' => 'datetime',
        'header_request_delivery_date' => 'datetime',
        'invoice_date' => 'datetime',
        'delivered_date' => 'datetime',
        'sent_at' => 'datetime',
        'synced_at' => 'datetime',
        'approved_at' => 'datetime',
        'synced_with_compare' => 'boolean',
        'approved_for_sending' => 'boolean',
        'gross_value' => 'decimal:3',
        'original_gross_value' => 'decimal:2',
        'discount_value' => 'decimal:3',
        'ppn_value' => 'decimal:3',
        'original_ppn_value' => 'decimal:2',
        'net_value' => 'decimal:3',
        'original_net_value' => 'decimal:2',
        'line_count' => 'integer',
        'original_item_count' => 'integer',
        'sync_changes_log' => 'array',
        'original_items_summary' => 'array',
    ];

    /**
     * Relation ke Detail Items
     */
    public function details(): HasMany
    {
        return $this->hasMany(InvoiceStagingD::class, 'invoice_staging_h_id');
    }

    /**
     * Relation ke Vendor Sales Order Header (source)
     */
    public function vendorSalesOrder(): BelongsTo
    {
        return $this->belongsTo(VendorSalesOrderH::class, 'vendor_so_id');
    }

    /**
     * Generate Invoice Number
     * Format: INV-{area_code}-{YYMMDD}-{sequence}
     */
    public function generateInvoiceNumber(): string
    {
        $date = $this->invoice_date ?? now();
        $areaCode = $this->rec_areacode ?? 'TGU';
        
        // Get last sequence for today
        $lastInvoice = static::where('invoice_number', 'like', "INV-{$areaCode}-{$date->format('ymd')}-%")
            ->orderBy('invoice_number', 'desc')
            ->first();
        
        if ($lastInvoice && preg_match('/INV-.*-(\d+)$/', $lastInvoice->invoice_number, $matches)) {
            $sequence = intval($matches[1]) + 1;
        } else {
            $sequence = 1;
        }
        
        return sprintf('INV-%s-%s-%04d', $areaCode, $date->format('ymd'), $sequence);
    }

    /**
     * Calculate totals from detail items
     */
    public function calculateTotals(): void
    {
        $details = $this->details;
        
        $this->gross_value = $details->sum('gross_value');
        $this->discount_value = $details->sum('discount_value');
        $this->ppn_value = $details->sum('ppn_value');
        $this->net_value = $details->sum('net_value');
        $this->line_count = $details->count();
    }

    /**
     * Check if ready to send to RCM
     * Must be approved and have invoice number
     */
    public function isReadyToSend(): bool
    {
        // Must be approved for sending
        if (!$this->approved_for_sending) {
            return false;
        }
        
        // Must not already be sent
        if ($this->status === 'sent') {
            return false;
        }
        
        // Must have invoice number
        if (empty($this->invoice_number)) {
            return false;
        }
        
        // Must have details
        if ($this->details()->count() === 0) {
            return false;
        }
        
        return true;
    }

    /**
     * Mark as sent
     */
    public function markAsSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Mark as error
     */
    public function markAsError(string $message): void
    {
        $this->update([
            'status' => 'error',
            'error_message' => $message,
        ]);
    }
}
