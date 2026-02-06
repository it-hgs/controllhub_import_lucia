<div class="space-y-4">
    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-4">
        <div class="grid grid-cols-2 gap-4">
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Local Invoice Number</p>
                <p class="text-lg font-semibold text-gray-900 dark:text-gray-100 mt-1">
                    {{ $invoice->invoice_number }}
                </p>
            </div>
            
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">RCM Invoice Number</p>
                <p class="text-lg font-semibold text-primary-600 dark:text-primary-400 mt-1">
                    {{ $invoice->external_reference }}
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4">
        <div>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Sync Status</p>
            <p class="text-sm font-semibold text-success-600 dark:text-success-400 mt-1">
                {{ $invoice->sync_status }}
            </p>
        </div>

        <div>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Synced At</p>
            <p class="text-sm text-gray-900 dark:text-gray-100 mt-1">
                {{ $invoice->synced_at?->format('d M Y H:i') ?? 'N/A' }}
            </p>
        </div>

        <div>
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Sync Attempts</p>
            <p class="text-sm text-gray-900 dark:text-gray-100 mt-1">
                {{ $invoice->sync_attempts }}
            </p>
        </div>
    </div>

    @if($invoice->sync_message)
    <div class="rounded-lg bg-blue-50 dark:bg-blue-900/20 p-4 border border-blue-200 dark:border-blue-800">
        <p class="text-sm font-medium text-blue-800 dark:text-blue-300 mb-1">Sync Message</p>
        <p class="text-sm text-blue-700 dark:text-blue-400">
            {{ $invoice->sync_message }}
        </p>
    </div>
    @endif

    <div class="rounded-lg bg-gray-50 dark:bg-gray-800 p-4 border border-gray-200 dark:border-gray-700">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Invoice Details</p>
        <div class="grid grid-cols-2 gap-3 text-sm">
            <div>
                <span class="text-gray-500 dark:text-gray-400">SO Number:</span>
                <span class="text-gray-900 dark:text-gray-100 font-medium ml-2">{{ $invoice->so_number }}</span>
            </div>
            <div>
                <span class="text-gray-500 dark:text-gray-400">Customer:</span>
                <span class="text-gray-900 dark:text-gray-100 font-medium ml-2">{{ $invoice->retailer_code }}</span>
            </div>
            <div>
                <span class="text-gray-500 dark:text-gray-400">Grand Total:</span>
                <span class="text-gray-900 dark:text-gray-100 font-medium ml-2">Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</span>
            </div>
            <div>
                <span class="text-gray-500 dark:text-gray-400">Invoice Date:</span>
                <span class="text-gray-900 dark:text-gray-100 font-medium ml-2">{{ $invoice->invoice_date->format('d M Y') }}</span>
            </div>
        </div>
    </div>
</div>
