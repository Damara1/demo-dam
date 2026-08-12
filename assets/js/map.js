async function initMapMonitor() {
  const mapEl = document.getElementById('map');
  if (!mapEl || typeof L === 'undefined') return;

  const map = L.map('map').setView([9.082, 8.6753], 6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  const layer = L.layerGroup().addTo(map);

  async function load() {
    const res = await fetch((window.APP_BASE || '') + '/api/map_data.php', { credentials: 'same-origin' });
    if (!res.ok) return;
    const data = await res.json();
    layer.clearLayers();

    const bounds = [];
    (data.units || []).forEach((u) => {
      if (u.latitude == null || u.longitude == null) return;
      const lat = Number(u.latitude);
      const lng = Number(u.longitude);
      bounds.push([lat, lng]);

      const color =
        u.result_status === 'verified' || u.result_status === 'collated'
          ? '#1f7a4d'
          : u.result_status === 'pending'
            ? '#a66b12'
            : u.result_status === 'rejected'
              ? '#a33b2d'
              : '#6d7a72';

      const marker = L.circleMarker([lat, lng], {
        radius: 9,
        color: '#fff',
        weight: 2,
        fillColor: color,
        fillOpacity: 0.9,
      }).addTo(layer);

      marker.bindPopup(`
        <strong>${u.name}</strong><br>
        Code: ${u.code}<br>
        Status: ${u.result_status || 'awaiting'}<br>
        Votes cast: ${u.total_votes_cast ?? '—'}<br>
        Location verified: ${u.location_verified == 1 ? 'Yes' : u.location_verified == 0 ? 'No' : '—'}
      `);

      if (u.radius_meters) {
        L.circle([lat, lng], {
          radius: Number(u.radius_meters),
          color,
          weight: 1,
          fillOpacity: 0.05,
        }).addTo(layer);
      }
    });

    if (bounds.length) {
      map.fitBounds(bounds, { padding: [40, 40], maxZoom: 11 });
    }

    const legend = document.getElementById('mapLegendCounts');
    if (legend && data.summary) {
      legend.textContent = `${data.summary.submitted} submitted · ${data.summary.verified} verified · ${data.summary.pending} pending · ${data.summary.awaiting} awaiting`;
    }
  }

  await load();
  setInterval(load, 12000);
}

document.addEventListener('DOMContentLoaded', initMapMonitor);
