/* Admin map monitoring */
const STATUS_COLORS = {
  none: '#94a3b8',
  submitted: '#175cd3',
  verified: '#027a48',
  flagged: '#b54708',
  rejected: '#b42318',
};

document.addEventListener('DOMContentLoaded', async () => {
  const el = document.getElementById('map');
  if (!el || typeof L === 'undefined') return;

  const endpoint = el.dataset.endpoint || '../api/map_data.php';
  const map = L.map(el).setView([9.082, 8.6753], 6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  const layer = L.layerGroup().addTo(map);

  async function load() {
    const res = await fetch(endpoint, { credentials: 'same-origin' });
    const data = await res.json();
    layer.clearLayers();

    (data.units || []).forEach((u) => {
      const color = STATUS_COLORS[u.map_status] || STATUS_COLORS.none;
      const marker = L.circleMarker([Number(u.latitude), Number(u.longitude)], {
        radius: 8,
        color: '#fff',
        weight: 2,
        fillColor: color,
        fillOpacity: 0.9,
      });
      const html = `<strong>${escapeHtml(u.code)}</strong><br>${escapeHtml(u.name)}<br>
        ${escapeHtml(u.state_name)} / ${escapeHtml(u.lga_name)}<br>
        Status: <em>${escapeHtml(u.map_status)}</em>
        ${u.submitted_at_fmt ? `<br>Submitted: ${escapeHtml(u.submitted_at_fmt)}` : ''}`;
      marker.bindPopup(html);
      marker.addTo(layer);
    });

    const stats = document.getElementById('map-legend-stats');
    if (stats && data.counts) {
      stats.innerHTML = `<div class="grid grid-4">
        <div><strong>${data.counts.none || 0}</strong><br><span class="muted">Awaiting</span></div>
        <div><strong>${data.counts.submitted || 0}</strong><br><span class="muted">Submitted</span></div>
        <div><strong>${data.counts.verified || 0}</strong><br><span class="muted">Verified</span></div>
        <div><strong>${(data.counts.flagged || 0) + (data.counts.rejected || 0)}</strong><br><span class="muted">Flagged/Rejected</span></div>
      </div>`;
    }
  }

  await load();
  setInterval(load, 30000);
});
