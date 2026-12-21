<?php
use App\Services\LocationIntelligenceService;
$browserKey = LocationIntelligenceService::browserMapsKey();
?>
<div class="card" style="padding:14px;box-shadow:none;margin-bottom:14px;" id="locationIntelligenceBox">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
        <strong style="font-size:0.9rem;">Smart Location Lookup (Google Places / GPS / Manual)</strong>
        <button type="button" class="btn btn-outline btn-sm" id="btnUseGpsLocation">Use My Current Location</button>
    </div>
    <div class="form-group" style="margin-bottom:6px;">
        <input type="text" id="googlePlaceSearchInput" class="form-control" placeholder="<?= $browserKey !== '' ? 'Search city, locality, or address via Google Places...' : 'Google Places key not configured — use GPS or manual selection below' ?>">
    </div>
    <div id="locationLookupStatus" class="muted" style="font-size:0.78rem;"></div>
    <input type="hidden" name="google_place_id" id="locGooglePlaceId" value="">
    <input type="hidden" name="latitude" id="locLatitude" value="">
    <input type="hidden" name="longitude" id="locLongitude" value="">
    <input type="hidden" name="formatted_address" id="locFormattedAddress" value="">
    <input type="hidden" name="postal_code" id="locPostalCode" value="">
</div>
<script>
(() => {
    const btn = document.getElementById('btnUseGpsLocation');
    const statusEl = document.getElementById('locationLookupStatus');
    if (!btn || !statusEl) return;

    btn.addEventListener('click', () => {
        if (!navigator.geolocation) {
            statusEl.textContent = 'Geolocation is not supported by your browser. Please select your city manually.';
            return;
        }
        statusEl.textContent = 'Requesting location permission...';
        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                const lat = pos.coords.latitude.toFixed(6);
                const lng = pos.coords.longitude.toFixed(6);
                document.getElementById('locLatitude').value = lat;
                document.getElementById('locLongitude').value = lng;
                try {
                    const res = await fetch('/api/location/reverse-geocode?lat=' + encodeURIComponent(lat) + '&lng=' + encodeURIComponent(lng));
                    const data = await res.json();
                    if (data.ok && data.location) {
                        document.getElementById('locGooglePlaceId').value = data.location.google_place_id || '';
                        document.getElementById('locFormattedAddress').value = data.location.formatted_address || '';
                        document.getElementById('locPostalCode').value = data.location.postal_code || '';
                        statusEl.textContent = 'Detected: ' + (data.location.formatted_address || (lat + ', ' + lng)) + '. Please confirm your City & Locality.';
                    } else {
                        statusEl.textContent = (data.error || 'Coordinates captured (' + lat + ', ' + lng + ').') + ' Please select your City manually.';
                    }
                } catch (e) {
                    statusEl.textContent = 'Coordinates captured (' + lat + ', ' + lng + '). Please select your City manually.';
                }
            },
            (err) => {
                if (err.code === 1) statusEl.textContent = 'Location permission denied. Please choose your location manually.';
                else if (err.code === 3) statusEl.textContent = 'Location request timed out. Please choose your location manually.';
                else statusEl.textContent = 'Location unavailable. Please choose your location manually.';
            },
            { timeout: 8000, enableHighAccuracy: false }
        );
    });
})();
</script>
<?php if ($browserKey !== ''): ?>
<script>
window.initCollabzaPlaces = function () {
    const input = document.getElementById('googlePlaceSearchInput');
    if (!input || !window.google || !google.maps || !google.maps.places) return;
    const ac = new google.maps.places.Autocomplete(input, { fields: ['place_id', 'formatted_address', 'geometry', 'address_components'] });
    ac.addListener('place_changed', () => {
        const place = ac.getPlace();
        if (!place) return;
        document.getElementById('locGooglePlaceId').value = place.place_id || '';
        document.getElementById('locFormattedAddress').value = place.formatted_address || '';
        if (place.geometry && place.geometry.location) {
            document.getElementById('locLatitude').value = place.geometry.location.lat();
            document.getElementById('locLongitude').value = place.geometry.location.lng();
        }
        document.getElementById('locationLookupStatus').textContent = 'Selected: ' + (place.formatted_address || 'Location') + '. Confirm City & Locality below.';
    });
};
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= urlencode($browserKey) ?>&libraries=places&callback=initCollabzaPlaces"></script>
<?php endif; ?>
