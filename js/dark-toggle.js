(function () {
  'use strict';

  var STORAGE_KEY = 'ajnanda-theme';
  var root = document.documentElement;
  var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function storedTheme() {
    try {
      var value = window.localStorage.getItem(STORAGE_KEY);
      return value === 'dark' || value === 'light' ? value : null;
    } catch (e) {
      return null;
    }
  }

  function syncButtons() {
    var isDark = root.getAttribute('data-theme') === 'dark';
    document.querySelectorAll('.ajn-dark-toggle').forEach(function (button) {
      button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    });
  }

  function applyTheme(theme) {
    root.setAttribute('data-theme', theme);
    syncButtons();
  }

  function onToggleClick() {
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    try {
      window.localStorage.setItem(STORAGE_KEY, next);
    } catch (e) {}
  }

  function onSystemChange(event) {
    if (storedTheme()) {
      return; // A saved preference wins over system changes.
    }
    if (document.body && document.body.classList.contains('site-dark')) {
      return; // Unset + site-dark stays dark; only an explicit toggle/store changes it.
    }
    applyTheme(event.matches ? 'dark' : 'light');
  }

  function init() {
    document.querySelectorAll('.ajn-dark-toggle').forEach(function (button) {
      button.addEventListener('click', onToggleClick);
    });
    syncButtons();
    if (media) {
      if (typeof media.addEventListener === 'function') {
        media.addEventListener('change', onSystemChange);
      } else if (typeof media.addListener === 'function') {
        media.addListener(onSystemChange);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
