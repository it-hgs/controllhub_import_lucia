<x-filament-widgets::widget>
    <x-filament::section>
        <div 
            x-data="{ 
                time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
                date: new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })
            }" 
            x-init="setInterval(() => {
                time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            }, 1000)" 
            class="flex flex-col items-center justify-center py-2"
        >
            <div class="text-2xl font-bold text-primary-600 dark:text-primary-400" x-text="time"></div>
            <div class="mt-2 text-base text-gray-500 dark:text-gray-400" x-text="date"></div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
