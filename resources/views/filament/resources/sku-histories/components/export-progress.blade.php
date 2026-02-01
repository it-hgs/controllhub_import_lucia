<div x-data="{ progress: 0, show: false }" 
     x-show="show"
     @show-export-progress.window="
        show = true;
        progress = 0;
        let interval = setInterval(() => {
            if (progress < 90) {
                progress += Math.random() * 15;
            }
        }, 800);
        
        setTimeout(() => {
            clearInterval(interval);
            progress = 100;
            setTimeout(() => {
                show = false;
            }, 1000);
        }, 12000);
     "
     class="fixed bottom-4 right-4 z-50 bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-200 dark:border-gray-700 p-5 max-w-sm"
     style="display: none;"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 transform translate-y-4 scale-95"
     x-transition:enter-end="opacity-100 transform translate-y-0 scale-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 scale-100"
     x-transition:leave-end="opacity-0 scale-95">
    
    <div class="flex items-center mb-3">
        <div class="flex-shrink-0">
            <svg class="animate-spin h-6 w-6 text-success-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>
        <div class="ml-3 flex-1">
            <p class="text-sm font-semibold text-gray-900 dark:text-white">Memproses Export CSV</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                <span x-text="Math.round(progress) + '%'"></span> selesai
            </p>
        </div>
    </div>
    
    <div class="relative w-full bg-gray-200 rounded-full h-3 dark:bg-gray-700 overflow-hidden">
        <div class="absolute top-0 left-0 h-full bg-gradient-to-r from-success-500 to-success-600 rounded-full transition-all duration-500 ease-out shadow-sm" 
             :style="`width: ${Math.min(progress, 100)}%`">
            <div class="absolute inset-0 bg-white opacity-20 animate-pulse"></div>
        </div>
    </div>
    
    <div class="flex items-center mt-3 text-xs text-gray-600 dark:text-gray-400">
        <svg class="w-4 h-4 mr-1.5 text-info-600" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
        </svg>
        <span>Anda akan menerima notifikasi saat selesai</span>
    </div>
</div>

