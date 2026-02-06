<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Retailer extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'tgu_ms_retailer';
    public $timestamps = false;
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'code', 
        'business_name',
        'sales_attribute', 
        'latitude', 
        'longitude', 
        'credit_limit',
        'telephone',
        'mobile',
        'email',
        'fax',
        'contact_person',
        
        // Primary Address
        'address_line1',
        'address_line2',
        'address_line3',
        'city',
        'postcode',
        'state',
        'district',
        'sub_district',
        'village',
        'country',
        
        // Alternative Address 2
        'retailer_address_address_line1_2',
        'retailer_address_address_line2_2',
        'retailer_address_address_line3_2',
        'retailer_address_district_2',
        'retailer_address_sub_district_2',
        'retailer_address_village_2',
        'retailer_address_city_2',
        'retailer_address_postcode_2',
        'retailer_address_state_2',
        'retailer_address_contact_person_2',
        
        // Tax Information
        'company_tax_identifier',
        'retailer_tax_identifier',
        'tax_registration_date',
        'tax_name',
        'customer_tax_name',
        'customer_tax_address_line1',
        'customer_tax_address_line2',
        'customer_tax_address_line3',
        'customer_tax_district',
        'customer_tax_sub_district',
        'customer_tax_postcode',
        'customer_tax_city',
        'customer_tax_state',
        'customer_tax_country',
        'customer_tax_area',
        'customer_tax_contact_person',
        
        'Branch',
        'special_retail',
        'status',
        'rec_usercreated',
        'rec_userupdate',
        'rec_datecreated',
        'rec_dateupdate',
        'rec_status',
    ];

    /**
     * Cast attributes
     */
    protected $casts = [
        'special_retail' => 'boolean',
        'credit_limit' => 'float',
    ];

    /**
     * Get the store type based on sales_attribute.
     * 
     * @return string Cash, Credit, or Unknown
     */
    public function getStoreTypeAttribute(): string
    {
        $attr = strtolower(trim((string) $this->sales_attribute));
        
        // Direct match for Cash or Credit
        if (in_array($attr, ['cash', 'tunai', '0', 'cash/ transfer'])) {
            return 'Cash';
        }
        
        if (in_array($attr, ['credit', 'kredit', 'tempo'])) {
            return 'Credit';
        }
        
        // Check if it's a number (credit terms in days)
        if (is_numeric($attr) && (int)$attr > 0) {
            return 'Credit';
        }
        
        return 'Unknown';
    }

    /**
     * Check if the store is a credit store.
     */
    public function isCreditStore(): bool
    {
        return $this->store_type === 'Credit';
    }

    /**
     * Check if the store is a cash store.
     */
    public function isCashStore(): bool
    {
        return $this->store_type === 'Cash';
    }

    /**
     * Check if retailer has valid coordinates for map
     */
    public function hasCoordinates(): bool
    {
        return !empty($this->latitude) 
            && !empty($this->longitude) 
            && $this->latitude !== '0' 
            && $this->longitude !== '0';
    }

    /**
     * Check if retailer has mobile phone (WhatsApp ready)
     */
    public function hasMobile(): bool
    {
        return !empty($this->mobile);
    }

    /**
     * Get formatted WhatsApp link
     */
    public function getWhatsAppLinkAttribute(): ?string
    {
        if (!$this->hasMobile()) {
            return null;
        }
        
        $phone = preg_replace('/[^0-9]/', '', $this->mobile);
        
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }
        
        return "https://wa.me/{$phone}";
    }

    /**
     * Get full address
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address_line1,
            $this->address_line2,
            $this->address_line3,
            $this->city,
        ]);
        
        return implode(', ', $parts);
    }

    /**
     * Check if retailer is Heinz customer
     */
    public function isHeinzCustomer(): bool
    {
        return DB::connection('sqlsrv_tgu')
            ->table('retailer_company_principal')
            ->where('retailer_code_com', $this->code)
            ->where('company_principal_xref-code', 'LIKE', '%heinz%')
            ->exists();
    }

    /**
     * Get credit limit from retailer_company_principal (Heinz)
     */
    public function getHeinzCreditLimitAttribute(): ?float
    {
        $rcp = DB::connection('sqlsrv_tgu')
            ->table('retailer_company_principal')
            ->where('retailer_code_com', $this->code)
            ->where('company_principal_xref-code', 'LIKE', '%heinz%')
            ->first();
        
        return $rcp ? (float) $rcp->credit_limit : null;
    }

    /**
     * Get outstanding amount
     */
    public function getOutstandingAttribute(): float
    {
        $result = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_d')
            ->where('inv_retailer_code', $this->code)
            ->where('inv_statuspay', '01')
            ->selectRaw('SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as outstanding')
            ->first();
        
        return (float) ($result->outstanding ?? 0);
    }

    /**
     * Get remaining credit limit
     */
    public function getRemainingLimitAttribute(): float
    {
        $creditLimit = $this->heinz_credit_limit ?? $this->credit_limit ?? 0;
        return $creditLimit - $this->outstanding;
    }

    /**
     * Scope for Heinz customers only
     */
    public function scopeHeinzOnly($query)
    {
        return $query->whereExists(function ($q) {
            $q->select(DB::raw(1))
              ->from('retailer_company_principal')
              ->whereColumn('retailer_code_com', 'tgu_ms_retailer.code')
              ->where('company_principal_xref-code', 'LIKE', '%heinz%');
        });
    }

    /**
     * Scope for retailers with coordinates
     */
    public function scopeWithCoordinates($query)
    {
        return $query->whereNotNull('latitude')
            ->where('latitude', '!=', '')
            ->where('latitude', '!=', '0')
            ->whereNotNull('longitude')
            ->where('longitude', '!=', '')
            ->where('longitude', '!=', '0');
    }

    /**
     * Scope for retailers with mobile phone
     */
    public function scopeWithMobile($query)
    {
        return $query->whereNotNull('mobile')
            ->where('mobile', '!=', '');
    }
    
    /**
     * Get order activity stats for this retailer (1 year)
     * Uses tgu_tr_invoice_d (detail invoice table with retailer info)
     */
    public function getOrderActivityAttribute(): array
    {
        $oneYearAgo = now()->subYear()->format('Y-m-d');
        
        $stats = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_d')
            ->where('inv_retailer_code', $this->code)
            ->where('inv_invoice_date', '>=', $oneYearAgo)
            ->selectRaw('
                COUNT(DISTINCT inv_invoice_number) as total_orders,
                SUM(inv_value) as total_value,
                MIN(inv_invoice_date) as first_order,
                MAX(inv_invoice_date) as last_order
            ')
            ->first();
        
        return [
            'total_orders' => (int) ($stats->total_orders ?? 0),
            'total_value' => (float) ($stats->total_value ?? 0),
            'first_order' => $stats->first_order,
            'last_order' => $stats->last_order,
            'days_since_last' => $stats->last_order 
                ? now()->diffInDays(\Carbon\Carbon::parse($stats->last_order)) 
                : null,
        ];
    }
    
    /**
     * Get activity level label
     */
    public function getActivityLevelAttribute(): string
    {
        $activity = $this->order_activity;
        $orders = $activity['total_orders'];
        
        if ($orders > 12) return 'Sangat Aktif';
        if ($orders >= 6) return 'Aktif';
        if ($orders >= 1) return 'Kurang Aktif';
        return 'Tidak Aktif';
    }
    
    /**
     * Get activity level color for badge
     */
    public function getActivityColorAttribute(): string
    {
        $activity = $this->order_activity;
        $orders = $activity['total_orders'];
        
        if ($orders > 12) return 'success';
        if ($orders >= 6) return 'info';
        if ($orders >= 1) return 'warning';
        return 'danger';
    }
}
