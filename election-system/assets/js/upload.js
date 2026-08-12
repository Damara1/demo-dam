/**
 * Result upload: geolocation + live totals check
 */
(function () {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const locStatus = document.getElementById('location-status');
    const form = document.getElementById('result-form');
    if (!form) return;

    function setLoc(msg, cls) {
        if (!locStatus) return;
        locStatus.textContent = msg;
        locStatus.className = 'location-box ' + (cls || '');
    }

    function captureLocation() {
        if (!navigator.geolocation) {
            setLoc('Geolocation is not supported by this browser. You can still submit; admin may flag for review.', 'bad');
            return;
        }
        setLoc('Capturing your GPS location…', '');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                latInput.value = pos.coords.latitude.toFixed(7);
                lngInput.value = pos.coords.longitude.toFixed(7);
                setLoc(`Location captured: ${latInput.value}, ${lngInput.value} (±${Math.round(pos.coords.accuracy)}m). Will be verified against polling unit coordinates.`, 'ok');
            },
            () => setLoc('Unable to get GPS. Enable location services and try again, or submit for admin review.', 'bad'),
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    }

    const btn = document.getElementById('btn-capture-location');
    if (btn) btn.addEventListener('click', captureLocation);
    captureLocation();

    // Live sum of candidate votes
    const totalCast = document.getElementById('total_votes_cast');
    const rejected = document.getElementById('rejected_votes');
    const accredited = document.getElementById('accredited_voters');
    const checkEl = document.getElementById('votes-check');

    function recalc() {
        const votes = qsa('.cand-votes').reduce((s, el) => s + (parseInt(el.value, 10) || 0), 0);
        const rej = parseInt(rejected?.value || 0, 10);
        const cast = parseInt(totalCast?.value || 0, 10);
        const acc = parseInt(accredited?.value || 0, 10);
        if (!checkEl) return;
        const okSum = votes + rej === cast;
        const okAcc = cast <= acc;
        checkEl.innerHTML = `
            Candidate votes sum: <strong>${votes}</strong> + rejected <strong>${rej}</strong> = <strong>${votes + rej}</strong>
            (entered cast: ${cast}) ${okSum ? '✓' : '✗ mismatch'}
            · Cast ≤ Accredited: ${okAcc ? '✓' : '✗'}
        `;
        checkEl.className = 'hint ' + (okSum && okAcc ? 'ok' : '');
    }

    qsa('.cand-votes, #total_votes_cast, #rejected_votes, #accredited_voters').forEach(el => {
        el.addEventListener('input', recalc);
    });
    recalc();
})();
