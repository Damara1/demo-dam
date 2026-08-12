/* Agent location verification page */
document.addEventListener('DOMContentLoaded', () => {
  const mapEl = document.getElementById('agent-map');
  if (!mapEl || typeof L === 'undefined') return;

  const puLat = Number(mapEl.dataset.puLat);
  const puLng = Number(mapEl.dataset.puLng);
  const tolerance = Number(mapEl.dataset.tolerance || 500);
  const puName = mapEl.dataset.puName || 'Polling Unit';

  const map = L.map(mapEl).setView([puLat, puLng], 15);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  L.marker([puLat, puLng]).addTo(map).bindPopup(puName).openPopup();
  L.circle([puLat, puLng], { radius: tolerance, color: '#2d6a4f', fillOpacity: 0.1 }).addTo(map);

  let myMarker = null;

  function haversine(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = (d) => (d * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  async function check() {
    const status = document.getElementById('loc-status');
    status.textContent = 'Getting GPS…';
    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        document.getElementById('my-coords').textContent = `${lat.toFixed(7)}, ${lng.toFixed(7)}`;
        const dist = haversine(puLat, puLng, lat, lng);
        document.getElementById('my-distance').textContent = `${dist.toFixed(1)} m`;

        if (myMarker) map.removeLayer(myMarker);
        myMarker = L.circleMarker([lat, lng], { radius: 8, color: '#fff', fillColor: '#175cd3', fillOpacity: 1, weight: 2 }).addTo(map);
        map.fitBounds(L.latLngBounds([puLat, puLng], [lat, lng]).pad(0.4));

        try {
          const res = await fetch('../api/verify_location.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ latitude: lat, longitude: lng }),
          });
          const data = await res.json();
          const badge = document.getElementById('verify-badge');
          if (data.verified) {
            badge.innerHTML = '<span class="badge badge-ok">Location verified — you are within the polling unit radius</span>';
            status.textContent = 'Verification successful.';
          } else {
            badge.innerHTML = `<span class="badge badge-warn">Outside tolerance (${data.distance_meters}m > ${data.tolerance}m)</span>`;
            status.textContent = 'You appear to be away from the assigned polling unit.';
          }
        } catch (e) {
          status.textContent = 'Server verification failed; distance shown from local calculation.';
          const badge = document.getElementById('verify-badge');
          badge.innerHTML =
            dist <= tolerance
              ? '<span class="badge badge-ok">Within tolerance (local check)</span>'
              : '<span class="badge badge-warn">Outside tolerance (local check)</span>';
        }
      },
      (err) => {
        document.getElementById('loc-status').textContent = 'GPS error: ' + err.message;
      },
      { enableHighAccuracy: true, timeout: 15000 }
    );
  }

  const btn = document.getElementById('btn-check-location');
  if (btn) btn.addEventListener('click', check);
  check();
});
