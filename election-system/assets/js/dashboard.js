/**
 * Real-time admin dashboard polling
 */
(function () {
    const statsUrl = document.body.dataset.statsUrl;
    const feedUrl = document.body.dataset.feedUrl;
    if (!statsUrl) return;

    const els = {
        reported: qs('#stat-reported'),
        accredited: qs('#stat-accredited'),
        cast: qs('#stat-cast'),
        rejected: qs('#stat-rejected'),
        coverage: qs('#stat-coverage'),
        coverageBar: qs('#coverage-bar'),
        liveTime: qs('#live-time'),
        chart: qs('#candidate-chart'),
        feed: qs('#live-feed'),
    };

    function renderStats(data) {
        if (els.reported) els.reported.textContent = formatNum(data.reported_units);
        if (els.accredited) els.accredited.textContent = formatNum(data.total_accredited);
        if (els.cast) els.cast.textContent = formatNum(data.total_votes_cast);
        if (els.rejected) els.rejected.textContent = formatNum(data.total_rejected);
        if (els.coverage) els.coverage.textContent = data.coverage_pct + '%';
        if (els.coverageBar) els.coverageBar.style.width = data.coverage_pct + '%';
        if (els.liveTime) els.liveTime.textContent = new Date().toLocaleTimeString();

        if (els.chart && data.candidates) {
            const max = Math.max(...data.candidates.map(c => c.votes), 1);
            els.chart.innerHTML = data.candidates.map(c => `
                <div class="chart-row">
                    <div><span class="party-dot" style="background:${c.color}"></span>${c.acronym}</div>
                    <div class="chart-track"><div class="chart-fill" style="width:${(c.votes / max) * 100}%;background:${c.color}"></div></div>
                    <strong>${formatNum(c.votes)}</strong>
                </div>
            `).join('');
        }
    }

    function renderFeed(items) {
        if (!els.feed) return;
        if (!items.length) {
            els.feed.innerHTML = '<div class="empty">No submissions yet.</div>';
            return;
        }
        els.feed.innerHTML = items.map(item => `
            <div class="feed-item">
                <strong>${item.polling_unit}</strong>
                <span>${item.agent} · ${formatNum(item.total_votes_cast)} votes cast</span>
                <span class="feed-meta">${item.submitted_at} · ${item.status}${item.location_verified == 1 ? ' · GPS OK' : ''}</span>
            </div>
        `).join('');
    }

    async function refresh() {
        try {
            const [stats, feed] = await Promise.all([
                fetchJSON(statsUrl),
                feedUrl ? fetchJSON(feedUrl) : Promise.resolve([])
            ]);
            renderStats(stats);
            if (Array.isArray(feed)) renderFeed(feed);
            else if (feed.items) renderFeed(feed.items);
        } catch (e) {
            console.warn('Dashboard refresh failed', e);
        }
    }

    refresh();
    setInterval(refresh, 8000);
})();
