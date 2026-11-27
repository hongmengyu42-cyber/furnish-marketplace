/**
 * Interactive showroom location pin board + same-origin browser geolocation helpers.
 */
(function () {
  'use strict';

  var gpsFillBtn = document.getElementById('shop-gps-fill-btn');
  if (gpsFillBtn) {
    gpsFillBtn.addEventListener('click', function () {
      if (!navigator.geolocation) {
        return;
      }
      var originalLabel = gpsFillBtn.textContent;
      gpsFillBtn.disabled = true;
      gpsFillBtn.textContent = 'Locating...';

      navigator.geolocation.getCurrentPosition(
        function (pos) {
          var latInput = document.getElementById('shop-lat');
          var lngInput = document.getElementById('shop-lng');
          if (latInput) {
            latInput.value = pos.coords.latitude.toFixed(6);
          }
          if (lngInput) {
            lngInput.value = pos.coords.longitude.toFixed(6);
          }
          gpsFillBtn.disabled = false;
          gpsFillBtn.textContent = originalLabel;
        },
        function () {
          gpsFillBtn.disabled = false;
          gpsFillBtn.textContent = originalLabel;
        },
        { enableHighAccuracy: false, timeout: 8000 }
      );
    });
  }

  var locateBtn = document.getElementById('locate-nearest-btn');
  var filterForm = document.getElementById('showrooms-filter-form');
  if (locateBtn && filterForm) {
    locateBtn.addEventListener('click', function () {
      if (!navigator.geolocation) {
        return;
      }
      var originalText = locateBtn.textContent;
      locateBtn.disabled = true;
      locateBtn.textContent = 'Locating...';

      navigator.geolocation.getCurrentPosition(
        function (pos) {
          var latInput = document.getElementById('filter-lat');
          var lngInput = document.getElementById('filter-lng');
          if (latInput) {
            latInput.value = pos.coords.latitude.toFixed(6);
          }
          if (lngInput) {
            lngInput.value = pos.coords.longitude.toFixed(6);
          }
          filterForm.submit();
        },
        function () {
          locateBtn.disabled = false;
          locateBtn.textContent = originalText;
        },
        { enableHighAccuracy: false, timeout: 8000 }
      );
    });
  }

  var canvas = document.getElementById('showrooms-map-canvas');
  var pinsHost = document.getElementById('showrooms-map-pins');
  var spotlight = document.getElementById('showrooms-spotlight');
  if (!canvas || !pinsHost || !spotlight) {
    return;
  }

  var shops = [];
  try {
    shops = JSON.parse(canvas.getAttribute('data-shops') || '[]');
  } catch (e) {
    shops = [];
  }

  if (!Array.isArray(shops) || !shops.length) {
    pinsHost.innerHTML = '<div class="showrooms-map-empty text-muted small">No coordinate pins configured for this view.</div>';
    return;
  }

  var minLat = Math.min.apply(null, shops.map(function (s) { return s.lat; }));
  var maxLat = Math.max.apply(null, shops.map(function (s) { return s.lat; }));
  var minLng = Math.min.apply(null, shops.map(function (s) { return s.lng; }));
  var maxLng = Math.max.apply(null, shops.map(function (s) { return s.lng; }));

  var latSpan = Math.max(maxLat - minLat, 0.25);
  var lngSpan = Math.max(maxLng - minLng, 0.25);

  var pinMap = {};

  function selectShop(shop, shouldScrollCard) {
    Object.keys(pinMap).forEach(function (id) {
      pinMap[id].classList.toggle('is-active', String(id) === String(shop.id));
    });

    document.querySelectorAll('.showroom-card').forEach(function (card) {
      var match = card.getAttribute('data-shop-id') === String(shop.id);
      card.classList.toggle('is-highlighted', match);
      if (match && shouldScrollCard) {
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    });

    spotlight.innerHTML = '';

    var title = document.createElement('div');
    title.className = 'fw-semibold mb-1';
    title.textContent = shop.name + ' (' + shop.city + ')';

    var addr = document.createElement('div');
    addr.className = 'small text-muted mb-2';
    addr.textContent = shop.address;

    var meta = document.createElement('div');
    meta.className = 'd-flex flex-wrap gap-2 mb-3';

    var pickupBadge = document.createElement('span');
    pickupBadge.className = 'badge ' + (shop.pickup ? 'bg-success' : 'bg-secondary');
    pickupBadge.textContent = shop.pickup ? 'Pickup Ready' : 'Delivery Only';
    meta.appendChild(pickupBadge);

    if (shop.distance_km !== null && shop.distance_km !== undefined) {
      var distBadge = document.createElement('span');
      distBadge.className = 'badge admin-badge-warn';
      distBadge.textContent = shop.distance_km + ' km away';
      meta.appendChild(distBadge);
    }

    var actions = document.createElement('div');
    actions.className = 'd-flex flex-wrap gap-2';

    var browseLink = document.createElement('a');
    browseLink.href = shop.url;
    browseLink.className = 'btn btn-primary btn-sm rounded-2';
    browseLink.textContent = 'View Shop';

    var dirLink = document.createElement('a');
    dirLink.href = shop.directions_url;
    dirLink.target = '_blank';
    dirLink.rel = 'noopener noreferrer';
    dirLink.className = 'btn btn-outline-secondary btn-sm rounded-2';
    dirLink.textContent = 'Directions';

    actions.appendChild(browseLink);
    actions.appendChild(dirLink);

    spotlight.appendChild(title);
    spotlight.appendChild(addr);
    spotlight.appendChild(meta);
    spotlight.appendChild(actions);
  }

  shops.forEach(function (shop) {
    var xPct = shops.length === 1
      ? 50
      : 16 + ((shop.lng - minLng) / lngSpan) * 68;
    var yPct = shops.length === 1
      ? 50
      : 82 - ((shop.lat - minLat) / latSpan) * 64;

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'showroom-pin';
    btn.style.left = xPct.toFixed(2) + '%';
    btn.style.top = yPct.toFixed(2) + '%';
    btn.setAttribute('aria-label', shop.name + ' in ' + shop.city);
    btn.innerHTML = '<span class="showroom-pin-dot" aria-hidden="true"></span><span class="showroom-pin-label"></span>';
    btn.querySelector('.showroom-pin-label').textContent = shop.city;

    btn.addEventListener('click', function () {
      selectShop(shop, true);
    });

    pinMap[shop.id] = btn;
    pinsHost.appendChild(btn);
  });

  document.querySelectorAll('.js-focus-pin').forEach(function (trigger) {
    trigger.addEventListener('click', function () {
      var id = trigger.getAttribute('data-shop-id');
      var target = shops.find(function (s) { return String(s.id) === String(id); });
      if (target) {
        selectShop(target, false);
      }
    });
  });

  selectShop(shops[0], false);
})();
