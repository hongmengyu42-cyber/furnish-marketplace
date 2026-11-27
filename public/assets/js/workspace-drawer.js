/**
 * Responsive mobile navigation drawer (<dialog>) for Shop Studio & Admin Console workspaces.
 */
(function () {
  'use strict';

  var drawer = document.getElementById('workspace-drawer');
  var openBtn = document.getElementById('workspace-drawer-open');
  var closeBtn = document.getElementById('workspace-drawer-close');
  var sheet = drawer ? drawer.querySelector('.workspace-drawer-sheet') : null;

  if (!drawer || !openBtn || !sheet) {
    return;
  }

  function setExpanded(open) {
    openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  openBtn.addEventListener('click', function () {
    if (!drawer.open) {
      drawer.showModal();
      setExpanded(true);
    }
  });

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      drawer.close();
    });
  }

  drawer.addEventListener('click', function (event) {
    if (!sheet.contains(event.target)) {
      drawer.close();
    }
  });

  drawer.addEventListener('close', function () {
    setExpanded(false);
    if (window.innerWidth < 992) {
      openBtn.focus({ preventScroll: true });
    }
  });

  window.addEventListener('resize', function () {
    if (drawer.open && window.innerWidth >= 992) {
      drawer.close();
    }
  });
})();
