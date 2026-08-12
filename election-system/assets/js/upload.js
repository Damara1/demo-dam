/* Capture GPS for result upload */
function captureGeo() {
  const status = document.getElementById('geo-status');
  const lat = document.getElementById('latitude');
  const lng = document.getElementById('longitude');
  if (!navigator.geolocation) {
    if (status) status.textContent = 'Geolocation not supported by this browser. You can still submit, but location will be unmarked.';
    return;
  }
  if (status) status.textContent = 'Requesting device location…';
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      lat.value = pos.coords.latitude.toFixed(7);
      lng.value = pos.coords.longitude.toFixed(7);
      status.textContent = `Location captured (±${Math.round(pos.coords.accuracy)}m accuracy).`;
      status.className = 'hint';
    },
    (err) => {
      status.textContent = 'Could not get GPS: ' + err.message + '. Allow location access and retry.';
      status.className = 'hint';
    },
    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
  );
}

document.addEventListener('DOMContentLoaded', () => {
  captureGeo();
  const btn = document.getElementById('btn-geo');
  if (btn) btn.addEventListener('click', captureGeo);

  const form = document.getElementById('result-form');
  if (form) {
    form.addEventListener('submit', () => {
      const t = document.getElementById('submitted_client_time');
      if (t) t.value = new Date().toISOString();
    });
  }
});
