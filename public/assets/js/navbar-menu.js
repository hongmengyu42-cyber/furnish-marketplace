/**
 * Navbar Account Popover Menu
 * Progressive enhancement over HTML Popover API, Invokers, focusgroup, and Anchor Positioning.
 */
(function () {
  'use strict';

  var trigger = document.getElementById('account-menu-trigger');
  var menu = document.getElementById('account-menu');
  if (!trigger || !menu) {
    return;
  }

  var focusGroupEl = menu.querySelector('[focusgroup~="menu"]');
  var supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');
  var supportsInvokers = 'command' in HTMLButtonElement.prototype && 'commandForElement' in HTMLButtonElement.prototype;
  var supportsFocusGroup = 'focusGroup' in HTMLElement.prototype;
  var supportsPositionArea = window.CSS && typeof CSS.supports === 'function' && CSS.supports('position-area: block-end');
  var supportsToggleSource = window.ToggleEvent && ('source' in ToggleEvent.prototype);
  var enterOnOpen = false;
  var wasOpenOnPointerDown = false;

  if (!supportsPopover) {
    return;
  }

  // Older Chromium supporting position-area without ToggleEvent.source needs explicit anchor binding.
  if (supportsPositionArea && !supportsToggleSource) {
    trigger.style.anchorName = '--furnish-account-trigger';
    menu.style.positionAnchor = '--furnish-account-trigger';
  }

  function getMenuItems() {
    if (!focusGroupEl) {
      return [];
    }
    return Array.prototype.slice.call(focusGroupEl.querySelectorAll('a[href], button:not([disabled])'))
      .filter(function (el) {
        return el.getAttribute('aria-disabled') !== 'true';
      });
  }

  function isOpen() {
    return menu.matches(':popover-open');
  }

  function positionFallback() {
    if (supportsPositionArea) {
      return;
    }

    var triggerRect = trigger.getBoundingClientRect();
    var menuRect = menu.getBoundingClientRect();
    var gap = 7;
    var margin = 12;

    var top = triggerRect.bottom + gap;
    if (top + menuRect.height > window.innerHeight - margin && triggerRect.top - gap - menuRect.height >= margin) {
      top = triggerRect.top - gap - menuRect.height;
    }
    top = Math.max(margin, Math.min(top, window.innerHeight - menuRect.height - margin));

    var left = triggerRect.right - menuRect.width;
    left = Math.max(margin, Math.min(left, window.innerWidth - menuRect.width - margin));

    menu.style.top = Math.round(top) + 'px';
    menu.style.left = Math.round(left) + 'px';
  }

  function closeMenu(restoreFocus) {
    if (isOpen()) {
      menu.hidePopover();
    }
    if (restoreFocus) {
      trigger.focus({ preventScroll: true });
    }
  }

  trigger.addEventListener('pointerdown', function () {
    enterOnOpen = false;
    wasOpenOnPointerDown = isOpen();
  });

  if (!supportsInvokers) {
    trigger.addEventListener('click', function (event) {
      if (wasOpenOnPointerDown) {
        wasOpenOnPointerDown = false;
        return;
      }
      if (event.detail === 0) {
        enterOnOpen = true;
      }
      if (isOpen()) {
        menu.hidePopover();
      } else {
        menu.showPopover({ source: trigger });
      }
    });
  }

  trigger.addEventListener('keydown', function (event) {
    if (event.key === 'ArrowDown') {
      event.preventDefault();
      enterOnOpen = true;
      if (!isOpen()) {
        trigger.click();
      } else {
        var first = getMenuItems()[0];
        if (first) {
          first.focus({ preventScroll: true });
        }
      }
    } else if ((event.key === 'Enter' || event.key === ' ') && !isOpen()) {
      enterOnOpen = true;
    }
  });

  menu.addEventListener('toggle', function (event) {
    var open = event.newState === 'open';
    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');

    if (open) {
      positionFallback();
      if (enterOnOpen) {
        enterOnOpen = false;
        var first = getMenuItems()[0];
        if (first) {
          first.focus({ preventScroll: true });
        }
      }
    } else {
      enterOnOpen = false;
    }
  });

  if (focusGroupEl) {
    if (!supportsFocusGroup) {
      focusGroupEl.setAttribute('role', 'menu');
      getMenuItems().forEach(function (item) {
        if (!item.hasAttribute('role')) {
          item.setAttribute('role', 'menuitem');
        }
      });
    }

    focusGroupEl.addEventListener('pointermove', function (event) {
      var item = event.target.closest('a[href], button:not([disabled])');
      if (item && focusGroupEl.contains(item) && document.activeElement !== item) {
        item.focus({ preventScroll: true });
      }
    });

    focusGroupEl.addEventListener('keydown', function (event) {
      var key = event.key;

      if (key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        closeMenu(true);
        return;
      }

      if (key === 'Tab') {
        closeMenu(false);
        return;
      }

      var isArrow = key === 'ArrowDown' || key === 'ArrowUp';
      var isEdge = key === 'Home' || key === 'End';
      if (!isEdge && (!isArrow || supportsFocusGroup)) {
        return;
      }

      var items = getMenuItems();
      if (!items.length) {
        return;
      }

      var current = items.indexOf(document.activeElement);
      var nextIndex = 0;

      if (key === 'Home') {
        nextIndex = 0;
      } else if (key === 'End') {
        nextIndex = items.length - 1;
      } else if (current < 0) {
        nextIndex = key === 'ArrowUp' ? items.length - 1 : 0;
      } else {
        nextIndex = (current + (key === 'ArrowUp' ? -1 : 1) + items.length) % items.length;
      }

      event.preventDefault();
      event.stopPropagation();
      items[nextIndex].focus({ preventScroll: true });
    }, true);
  }

  document.addEventListener('focusin', function (event) {
    if (!isOpen()) {
      return;
    }
    if (!trigger.contains(event.target) && !menu.contains(event.target)) {
      closeMenu(false);
    }
  });

  if (!supportsPositionArea) {
    window.addEventListener('resize', function () {
      if (isOpen()) {
        positionFallback();
      }
    });
  }
})();
