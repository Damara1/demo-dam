/**
 * Map monitoring for polling units / results
 */
(function () {
    const mapEl = document.getElementById('map');
    const dataUrl = document.body.dataset.mapUrl;
    if (!mapEl || !dataUrl) return;

    const map = L.map('map').setView([9.0820, 8.6753], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const layer = L.layerGroup().addTo(map);
    const legend = document.getElementById('map-legend-counts');

    function colorFor(status) {
        if (status === 'verified' || status === 'collated') return '#166534';
        if (status === 'submitted') return '#1e40af';
        if (status === 'flagged') return '#991b1b';
        return '#6b7280';
    }

    async function refresh() {
        try {
            const data = await fetchJSON(dataUrl);
            layer.clearLayers();
            const counts = { reported: 0, pending: 0, flagged: 0 };
            (data.units || []).forEach(u => {
                if (u.latitude == null || u.longitude == null) return;
                const hasResult = !!u.result_id;
                if (hasResult) counts.reported++;
                else counts.pending++;
                if (u.status === 'flagged') counts.flagged++;

                const marker = L.circleMarker([u.latitude, u.longitude], {
                    radius: hasResult ? 9 : 7,
                    color: '#fff',
                    weight: 2,
                    fillColor: hasResult ? colorFor(u.status) : '#9ca3af',
                    fillOpacity: 0.9
                });
                marker.bindPopup(`
                    <strong>${u.name}</strong><br>
                    Code: ${u.code}<br>
                    Status: ${u.status || 'Awaiting result'}<br>
                    Votes cast: ${u.total_votes_cast != null ? Number(u.total_votes_cast).toLocaleString() : '—'}
                    ${u.location_verified == 1 ? '<br>Location verified' : ''}
                `);
                layer.addLayer(marker);
            });
            if (legend) {
                legend.innerHTML = `Reported: <strong>${counts.reported}</strong> · Pending: <strong>${counts.pending}</strong> · Flagged: <strong>${counts.flagged}</strong>`;
            }
        } catch (e) {
            console.warn('Map refresh failed', e);
        }
    }

    refresh();
    setInterval(refresh, 10000);
})();
