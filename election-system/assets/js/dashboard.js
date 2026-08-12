/* Real-time admin dashboard polling */
async function refreshDashboard() {
  try {
    const res = await fetch('../api/dashboard.php', { credentials: 'same-origin' });
    if (!res.ok) return;
    const data = await res.json();

    const set = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = val;
    };
    set('stat-reported', data.reported);
    set('stat-verified', data.verified);
    set('stat-location', data.location_ok);

    const bar = document.querySelector('.stat-card .progress-bar > span');
    if (bar) bar.style.width = `${data.percent}%`;

    const max = Math.max(1, ...(data.candidates || []).map((c) => Number(c.votes)));
    const chart = document.getElementById('candidate-bars');
    if (chart && data.candidates) {
      chart.innerHTML = data.candidates
        .map((c) => {
          const w = Math.round((Number(c.votes) / max) * 1000) / 10;
          return `<div class="bar-item">
            <label>
              <span><span class="party-dot" style="background:${escapeHtml(c.color)}"></span>${escapeHtml(c.full_name)} (${escapeHtml(c.acronym)})</span>
              <span>${Number(c.votes).toLocaleString()}</span>
            </label>
            <div class="bar-track"><div class="bar-fill" style="width:${w}%;background:${escapeHtml(c.color)}"></div></div>
          </div>`;
        })
        .join('');
    }

    const body = document.getElementById('recent-body');
    if (body && data.recent) {
      if (!data.recent.length) {
        body.innerHTML = '<tr><td colspan="4" class="muted">No results yet.</td></tr>';
      } else {
        body.innerHTML = data.recent
          .map(
            (r) => `<tr>
            <td class="mono">${escapeHtml(r.submitted_at_fmt)}</td>
            <td>${escapeHtml(r.code)}<br><small class="muted">${escapeHtml(r.pu_name)}</small></td>
            <td>${escapeHtml(r.agent_name)}</td>
            <td><span class="badge badge-info">${escapeHtml(r.status)}</span>
              ${Number(r.location_verified) ? '<span class="badge badge-ok">Verified</span>' : '<span class="badge badge-warn">GPS?</span>'}
            </td>
          </tr>`
          )
          .join('');
      }
    }
  } catch (e) {
    console.warn('Dashboard refresh failed', e);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  setInterval(refreshDashboard, 20000);
});
