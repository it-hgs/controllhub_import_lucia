@php
    $record = $getRecord();
    $latitude = $record->latitude ?? null;
    $longitude = $record->longitude ?? null;
    
    // Cast to float and validate
    $lat = is_numeric($latitude) ? (float) $latitude : null;
    $lng = is_numeric($longitude) ? (float) $longitude : null;
    $hasCoordinates = $lat !== null && $lng !== null && $lat != 0 && $lng != 0;
    $storeName = $record->business_name ?? 'Toko';
@endphp

<div class="w-full">
    @if($hasCoordinates)
        <div class="rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
            {{-- OpenStreetMap Embed --}}
            <iframe 
                width="100%" 
                height="350" 
                frameborder="0" 
                scrolling="no" 
                marginheight="0" 
                marginwidth="0" 
                src="https://www.openstreetmap.org/export/embed.html?bbox={{ $lng - 0.005 }},{{ $lat - 0.005 }},{{ $lng + 0.005 }},{{ $lat + 0.005 }}&layer=mapnik&marker={{ $lat }},{{ $lng }}"
                style="border: 0;"
                class="w-full"
            ></iframe>
        </div>
        
        {{-- Action Buttons --}}
        <div class="mt-3 flex flex-wrap gap-2">
            <a 
                href="https://www.openstreetmap.org/?mlat={{ $lat }}&mlon={{ $lng }}#map=17/{{ $lat }}/{{ $lng }}" 
                target="_blank"
                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-900/50 dark:text-primary-300 dark:hover:bg-primary-900 transition-colors"
            >
                <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4" />
                Buka di OpenStreetMap
            </a>
            
            <a 
                href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}" 
                target="_blank"
                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/50 dark:text-blue-300 dark:hover:bg-blue-900 transition-colors"
            >
                <x-heroicon-o-map class="w-4 h-4" />
                Buka di Google Maps
            </a>
            
            <a 
                href="https://www.google.com/maps/dir/?api=1&destination={{ $lat }},{{ $lng }}" 
                target="_blank"
                class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg bg-green-50 text-green-700 hover:bg-green-100 dark:bg-green-900/50 dark:text-green-300 dark:hover:bg-green-900 transition-colors"
            >
                <x-heroicon-o-arrow-path class="w-4 h-4" />
                Petunjuk Arah
            </a>
        </div>
        
        <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
            📍 {{ $lat }}, {{ $lng }}
        </div>
    @else
        {{-- No Coordinates State --}}
        <div class="flex flex-col items-center justify-center py-8 px-4 bg-gray-50 dark:bg-gray-800 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600">
            <div class="text-gray-400 dark:text-gray-500 text-5xl mb-3">
                🗺️
            </div>
            <p class="text-gray-600 dark:text-gray-400 font-medium text-center">
                Lokasi Peta Belum Diatur
            </p>
            <p class="text-gray-500 dark:text-gray-500 text-sm text-center mt-1">
                Koordinat latitude dan longitude belum dimasukkan untuk toko ini/Tidak terbaca
            </p>
            <div class="mt-3 flex items-center gap-1 text-xs text-amber-600 dark:text-amber-400">
                <x-heroicon-o-exclamation-triangle class="w-4 h-4" />
                <span>Tambahkan koordinat untuk menampilkan peta</span>
            </div>
        </div>
    @endif
</div>
