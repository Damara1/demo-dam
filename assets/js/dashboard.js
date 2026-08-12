async function refreshDashboard() {
  try {
    const res = await fetch((window.APP_BASE || '') + '/api/stats.php', { credentials: 'same-origin' });
    if (!res.ok) return;
    const data = await res.json();

    const map = {
      total_units: data.total_units,
      submitted_units: data.submitted_units,
      verified_results: data.verified_results,
      pending_results: data.pending_results,
      total_votes: data.total_votes,
      accredited_voters: data.accredited_voters,
      coverage_pct: data.coverage_pct,
    };

    Object.entries(map).forEach(([key, value]) => {
      const el = document.querySelector(`[data-stat="${key}"]`);
      if (el) el.textContent = value;
    });

    const feed = document.getElementById('liveFeed');
    if (feed && Array.isArray(data.recent)) {
      feed.innerHTML = data.recent.length
        ? data.recent
            .map(
              (item) => `
          <div class="feed-item">
            <strong>${escapeHtml(item.polling_unit)}</strong>
            <span class="muted">${escapeHtml(item.agent)} · ${escapeHtml(item.submitted_at)}</span>
            <span>${escapeHtml(String(item.total_votes_cast))} votes · ${escapeHtml(item.status)}</span>
          </div>`
            )
            .join('')
        : '<div class="empty">No submissions yet.</div>';
    }

    const bars = document.getElementById('candidateBars');
    if (bars && Array.isArray(data.candidates)) {
      const max = Math.max(...data.candidates.map((c) => Number(c.votes) || 0), 1);
      bars.innerHTML = data.candidates
        .map((c) => {
          const pct = Math.round((Number(c.votes) / max) * 100);
          return `
            <div class="bar-row">
              <div class="bar-meta">
                <span class="party-chip"><span class="party-dot" style="background:${escapeHtml(c.color_hex)}"></span>${escapeHtml(c.party_abbrev)} — ${escapeHtml(c.full_name)}</span>
                <strong>${Number(c.votes).toLocaleString()}</strong>
              </div>
              <div class="bar-track"><div class="bar-fill" style="background:${escapeHtml(c.color_hex)};width:${pct}%"></div></div>
            </div>`;
        })
        .join('');
    }
  } catch (e) {
    console.warn('Dashboard refresh failed', e);
  }
}

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.body.dataset.liveDashboard === '1') {
    refreshDashboard();
    setInterval(refreshDashboard, 8000);
  }
});
