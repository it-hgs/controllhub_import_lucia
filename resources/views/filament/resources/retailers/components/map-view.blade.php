@php
    $latitude = $getRecord()->latitude ?? null;
    $longitude = $getRecord()->longitude ?? null;
    $businessName = $getRecord()->business_name ?? 'Toko';
    $address = $getRecord()->full_address ?? '';
@endphp

@if($latitude && $longitude && $latitude != '0' && $longitude != '0')
    <div class="rounded-lg overflow-hidden border border-gray-300 dark:border-gray-600">
        <div id="map-{{ $getRecord()->code }}" style="height: 400px; width: 100%;"></div>
    </div>

    <div class="mt-3 flex gap-2 flex-wrap">
        <a href="https://www.google.com/maps?q={{ $latitude }},{{ $longitude }}" 
           target="_blank"
           class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
            </svg>
            Buka di Google Maps
        </a>

        <a href="https://www.openstreetmap.org/?mlat={{ $latitude }}&mlon={{ $longitude }}&zoom=16" 
           target="_blank"
           class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
            </svg>
            Buka di OpenStreetMap
        </a>

        <button onclick="navigator.clipboard.writeText('{{ $latitude }}, {{ $longitude }}')" 
                class="inline-flex items-center gap-2 px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
            </svg>
            Copy Koordinat
        </button>
    </div>

    @push('scripts')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mapId = 'map-{{ $getRecord()->code }}';
            const mapElement = document.getElementById(mapId);
            
            if (mapElement && !mapElement.classList.contains('leaflet-container')) {
                const lat = {{ $latitude }};
                const lng = {{ $longitude }};
                
                const map = L.map(mapId).setView([lat, lng], 16);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);
                
                const marker = L.marker([lat, lng]).addTo(map);
                marker.bindPopup(`
                    <div class="text-sm">
                        <strong>{{ $businessName }}</strong><br>
                        {{ $address }}<br>
                        <small class="text-gray-600">{{ $latitude }}, {{ $longitude }}</small>
                    </div>
                `).openPopup();
            }
        });
    </script>
    @endpush
@endif
