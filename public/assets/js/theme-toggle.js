(function () {
  var STORAGE_KEY = 'color-scheme';
  var meta = document.querySelector('meta[name="color-scheme"]');
  var darkMQ = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function getSystemScheme() {
    return darkMQ && darkMQ.matches ? 'dark' : 'light';
  }

  function getStoredScheme() {
    try {
      var val = localStorage.getItem(STORAGE_KEY);
      return val === 'light' || val === 'dark' ? val : null;
    } catch (e) {
      return null;
    }
  }

  function setStoredScheme(value) {
    try {
      if (value === 'light' || value === 'dark') {
        localStorage.setItem(STORAGE_KEY, value);
      } else {
        localStorage.removeItem(STORAGE_KEY);
      }
    } catch (e) {}
  }

  function applyTheme(stored) {
    var resolved = stored || getSystemScheme();
    if (meta) {
      meta.content = stored || 'light dark';
    }
    document.documentElement.setAttribute('data-bs-theme', resolved);
    syncSettingsControls(stored);
  }

  function syncSettingsControls(stored) {
    var radios = document.querySelectorAll('input[name="appearance_scheme"]');
    var activeVal = stored || 'system';
    radios.forEach(function (radio) {
      radio.checked = radio.value === activeVal;
    });

    var systemHint = document.getElementById('system-scheme-status');
    if (systemHint) {
      systemHint.textContent = 'Currently ' + getSystemScheme();
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    applyTheme(getStoredScheme());

    var toggleBtn = document.querySelector('[data-theme-toggle]');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', function () {
        var currentRendered = getStoredScheme() || getSystemScheme();
        var target = currentRendered === 'dark' ? 'light' : 'dark';
        var nextStored = target === getSystemScheme() ? null : target;
        setStoredScheme(nextStored);
        applyTheme(nextStored);
      });
    }

    document.querySelectorAll('input[name="appearance_scheme"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        var nextStored = this.value === 'light' || this.value === 'dark' ? this.value : null;
        setStoredScheme(nextStored);
        applyTheme(nextStored);
      });
    });
  });

  if (darkMQ) {
    darkMQ.addEventListener('change', function () {
      // Only refresh rendered theme attribute; never erase explicit stored preference.
      applyTheme(getStoredScheme());
    });
  }

  window.addEventListener('storage', function (e) {
    if (e.key === STORAGE_KEY || e.key === null) {
      applyTheme(getStoredScheme());
    }
  });
})();
