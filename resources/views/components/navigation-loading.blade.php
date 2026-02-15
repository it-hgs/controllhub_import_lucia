{{-- Global Navigation Loading Indicator --}}
<div 
    x-data="{ 
        loading: false,
        progress: 0,
        progressInterval: null
    }" 
    x-init="
        document.addEventListener('livewire:navigate', () => {
            loading = true;
            progress = 0;
            
            // Animate progress bar
            progressInterval = setInterval(() => {
                if (progress < 90) {
                    progress += Math.random() * 10;
                }
            }, 100);
        });
        
        document.addEventListener('livewire:navigated', () => {
            progress = 100;
            setTimeout(() => {
                loading = false;
                progress = 0;
                clearInterval(progressInterval);
            }, 200);
        });
    "
    x-cloak
>
    {{-- Top Progress Bar --}}
    <div 
        x-show="loading"
        x-transition:enter="transition-opacity duration-150"
        x-transition:leave="transition-opacity duration-300"
        class="fixed top-0 left-0 right-0 z-[9999] h-1 bg-gray-200 dark:bg-gray-700"
    >
        <div 
            class="h-full bg-gradient-to-r from-primary-500 via-primary-400 to-primary-600 transition-all duration-150 ease-out"
            :style="{ width: progress + '%' }"
        ></div>
    </div>
    
    {{-- Center Overlay (optional - appears after 500ms) --}}
    <div 
        x-show="loading"
        x-transition:enter="transition-opacity duration-200 delay-500"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/10 dark:bg-black/30 backdrop-blur-[1px]"
    >
        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-2xl border border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
                {{-- Spinner --}}
                <svg class="animate-spin h-6 w-6 text-primary-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Memuat halaman...
                </span>
            </div>
        </div>
    </div>
</div>
