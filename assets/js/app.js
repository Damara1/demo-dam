document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-nav]');
  if (toggle && nav) {
    toggle.addEventListener('click', () => nav.classList.toggle('open'));
  }

  document.querySelectorAll('.bar-fill[data-width]').forEach((el) => {
    requestAnimationFrame(() => {
      el.style.width = el.getAttribute('data-width') + '%';
    });
  });
});

function setLocationFields(lat, lng, accuracy) {
  const latEl = document.getElementById('latitude');
  const lngEl = document.getElementById('longitude');
  const accEl = document.getElementById('accuracy_m');
  if (latEl) latEl.value = lat.toFixed(7);
  if (lngEl) lngEl.value = lng.toFixed(7);
  if (accEl) accEl.value = accuracy != null ? Number(accuracy).toFixed(1) : '';
}

function updateLocationStatus(message, level) {
  const el = document.getElementById('locationStatus');
  if (!el) return;
  el.textContent = message;
  el.className = 'location-status ' + (level || '');
}

async function captureLocation(expectedLat, expectedLng, radiusMeters) {
  const status = document.getElementById('locationStatus');
  if (!navigator.geolocation) {
    updateLocationStatus('Geolocation is not supported by this browser.', 'err');
    return;
  }

  updateLocationStatus('Capturing your GPS location…', '');

  navigator.geolocation.getCurrentPosition(
    (pos) => {
      const { latitude, longitude, accuracy } = pos.coords;
      setLocationFields(latitude, longitude, accuracy);

      if (expectedLat != null && expectedLng != null) {
        const dist = haversineMeters(expectedLat, expectedLng, latitude, longitude);
        const limit = Number(radiusMeters || 250);
        const distEl = document.getElementById('location_distance_m');
        if (distEl) distEl.value = dist.toFixed(1);

        if (dist <= limit) {
          updateLocationStatus(
            `Location verified · ${Math.round(dist)}m from polling unit (within ${limit}m).`,
            'ok'
          );
        } else {
          updateLocationStatus(
            `Outside expected radius · ${Math.round(dist)}m away (limit ${limit}m). Submission allowed with warning.`,
            'warn'
          );
        }
      } else {
        updateLocationStatus(
          `Location captured · accuracy ±${Math.round(accuracy || 0)}m.`,
          'ok'
        );
      }
    },
    (err) => {
      updateLocationStatus('Unable to get location: ' + err.message, 'err');
    },
    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
  );
}

function haversineMeters(lat1, lon1, lat2, lon2) {
  const R = 6371000;
  const toRad = (d) => (d * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLon = toRad(lon2 - lon1);
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
  return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

window.captureLocation = captureLocation;
window.haversineMeters = haversineMeters;
