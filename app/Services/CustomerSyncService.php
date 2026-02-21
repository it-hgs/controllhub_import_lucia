<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerImport;
use App\Models\CustomerSyncLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CustomerSyncService
{
    /**
     * Sync approved import to master customers table
     */
    public function syncToMaster(CustomerImport $import, int $userId): Customer
    {
        DB::beginTransaction();
        
        try {
            if ($import->isNewCustomer()) {
                $customer = $this->createNewCustomer($import, $userId);
            } else {
                $customer = $this->updateExistingCustomer($import, $userId);
            }
            
            DB::commit();
            
            Log::info("Customer synced to master", [
                'customer_id' => $customer->id,
                'import_id' => $import->id,
                'action' => $import->isNewCustomer() ? 'created' : 'updated',
            ]);
            
            return $customer;
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error("Customer sync failed", [
                'import_id' => $import->id,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Create new customer from import
     */
    protected function createNewCustomer(CustomerImport $import, int $userId): Customer
    {
        $customer = Customer::create([
            'retailer_code' => $import->retailer_code,
            'name' => $import->name,
            'address' => $import->address,
            'city' => $import->city,
            'phone' => $import->phone,
            'mobile' => $import->mobile,
            'email' => $import->email,
            'pic_name' => $import->pic_name,
            'latitude' => $import->latitude,
            'longitude' => $import->longitude,
            'credit_limit' => $import->credit_limit ?? 0,
            'store_type' => $import->store_type ?? 'cash',
            'is_active' => true,
            // Sync tracking
            'source' => $import->source,
            'synced_at' => now(),
            'sync_status' => 'active',
        ]);
        
        // Create audit log for creation
        $this->createLog(
            customer: $customer,
            import: $import,
            action: 'created',
            source: $import->source,
            userId: $userId
        );
        
        return $customer;
    }

    /**
     * Update existing customer from import
     */
    protected function updateExistingCustomer(CustomerImport $import, int $userId): Customer
    {
        $customer = $import->existingCustomer;
        
        if (! $customer) {
            throw new \Exception("Existing customer not found for import #{$import->id}");
        }
        
        $changes = $import->changes_detected ?? [];
        
        if (empty($changes)) {
            // No changes, just update sync tracking
            $customer->update([
                'source' => $import->source,
                'synced_at' => now(),
            ]);
            
            return $customer;
        }
        
        // Apply changes and create logs for each field
        foreach ($changes as $field => $change) {
            $oldValue = $customer->$field;
            $newValue = $import->$field;
            
            // Update the field
            $customer->$field = $newValue;
            
            // Create audit log for this field change
            $this->createLog(
                customer: $customer,
                import: $import,
                action: 'updated',
                source: $import->source,
                userId: $userId,
                fieldName: $field,
                oldValue: $oldValue,
                newValue: $newValue
            );
        }
        
        // Update sync tracking
        $customer->source = $import->source;
        $customer->synced_at = now();
        $customer->sync_status = 'active';
        
        $customer->save();
        
        return $customer;
    }

    /**
     * Create sync log entry
     */
    public function createLog(
        Customer $customer,
        ?CustomerImport $import = null,
        string $action = 'updated',
        string $source = 'internal',
        int $userId = null,
        ?string $fieldName = null,
        ?string $oldValue = null,
        ?string $newValue = null,
        ?string $notes = null
    ): CustomerSyncLog {
        return CustomerSyncLog::create([
            'customer_id' => $customer->id,
            'import_id' => $import?->id,
            'action' => $action,
            'source' => $source,
            'field_name' => $fieldName,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'changed_by' => $userId ?? auth()->id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'notes' => $notes,
        ]);
    }

    /**
     * Verify customer data as correct
     */
    public function verifyCustomerData(Customer $customer, int $userId, ?string $notes = null): bool
    {
        try {
            $customer->update([
                'last_verified_at' => now(),
                'verified_by' => $userId,
            ]);
            
            $this->createLog(
                customer: $customer,
                action: 'verified',
                source: 'internal',
                userId: $userId,
                notes: $notes ?? 'Data verified as correct'
            );
            
            Log::info("Customer data verified", [
                'customer_id' => $customer->id,
                'verified_by' => $userId,
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            Log::error("Customer verification failed", [
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Archive customer
     */
    public function archiveCustomer(Customer $customer, int $userId, ?string $reason = null): bool
    {
        DB::beginTransaction();
        
        try {
            $customer->update([
                'is_active' => false,
                'sync_status' => 'archived',
            ]);
            
            $this->createLog(
                customer: $customer,
                action: 'archived',
                source: 'internal',
                userId: $userId,
                notes: $reason ?? 'Customer archived'
            );
            
            // Soft delete
            $customer->delete();
            
            DB::commit();
            
            Log::info("Customer archived", [
                'customer_id' => $customer->id,
                'archived_by' => $userId,
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error("Customer archival failed", [
                'customer_id' => $customer->id,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Get customer sync history
     */
    public function getCustomerHistory(Customer $customer, int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return CustomerSyncLog::where('customer_id', $customer->id)
            ->with(['changedBy', 'import'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Get recent sync activity
     */
    public function getRecentActivity(int $days = 7, int $limit = 100): \Illuminate\Database\Eloquent\Collection
    {
        return CustomerSyncLog::with(['customer', 'changedBy', 'import'])
            ->where('created_at', '>=', now()->subDays($days))
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Get sync statistics
     */
    public function getSyncStats(?string $source = null, ?int $days = 30): array
    {
        $query = CustomerSyncLog::query();
        
        if ($source) {
            $query->where('source', $source);
        }
        
        if ($days) {
            $query->where('created_at', '>=', now()->subDays($days));
        }
        
        $logs = $query->get();
        
        return [
            'total_changes' => $logs->count(),
            'created' => $logs->where('action', 'created')->count(),
            'updated' => $logs->where('action', 'updated')->count(),
            'verified' => $logs->where('action', 'verified')->count(),
            'archived' => $logs->where('action', 'archived')->count(),
            'by_source' => $logs->groupBy('source')->map->count(),
            'unique_customers' => $logs->pluck('customer_id')->unique()->count(),
            'unique_users' => $logs->pluck('changed_by')->unique()->count(),
        ];
    }

    /**
     * Cleanup old rejected imports (90+ days)
     */
    public function cleanupOldImports(int $days = 90): int
    {
        $deleted = CustomerImport::where('status', 'rejected')
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
        
        Log::info("Cleaned up old rejected imports", [
            'deleted' => $deleted,
            'older_than_days' => $days,
        ]);
        
        return $deleted;
    }
}
