(function () {
  var meta = document.querySelector('meta[name="color-scheme"]');
  var root = document.documentElement;
  var mq = window.matchMedia('(prefers-color-scheme: dark)');

  function getSystemScheme() {
    return mq.matches ? 'dark' : 'light';
  }

  function getStoredScheme() {
    try {
      var val = localStorage.getItem('color-scheme');
      return val === 'light' || val === 'dark' ? val : null;
    } catch (e) {
      return null;
    }
  }

  function applyScheme(stored) {
    if (meta) {
      meta.content = stored ?? 'light dark';
    }
    if (stored) {
      root.dataset.theme = stored;
    } else {
      delete root.dataset.theme;
    }
    updateToggleLabel();
    window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: stored ?? getSystemScheme() } }));
  }

  function getRenderedScheme() {
    return getStoredScheme() ?? getSystemScheme();
  }

  function updateToggleLabel() {
    var btn = document.getElementById('theme-toggle-btn');
    if (!btn) return;
    var rendered = getRenderedScheme();
    var icon = btn.querySelector('i');
    var label = btn.querySelector('.theme-label');
    if (rendered === 'dark') {
      if (icon) icon.className = 'mdi mdi-weather-sunny';
      if (label) label.textContent = 'Light';
      btn.setAttribute('aria-label', 'Switch to Light mode');
    } else {
      if (icon) icon.className = 'mdi mdi-weather-night';
      if (label) label.textContent = 'Dark';
      btn.setAttribute('aria-label', 'Switch to Dark mode');
    }
  }

  var toggleBtn = document.getElementById('theme-toggle-btn');
  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      var target = getRenderedScheme() === 'dark' ? 'light' : 'dark';
      var sys = getSystemScheme();
      try {
        if (target === sys) {
          localStorage.removeItem('color-scheme');
          applyScheme(null);
        } else {
          localStorage.setItem('color-scheme', target);
          applyScheme(target);
        }
      } catch (e) {
        applyScheme(target);
      }
    });
  }

  mq.addEventListener('change', function () {
    if (!getStoredScheme()) {
      updateToggleLabel();
      window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: getSystemScheme() } }));
    }
  });

  window.addEventListener('storage', function (e) {
    if (e.key === 'color-scheme') {
      var val = e.newValue === 'light' || e.newValue === 'dark' ? e.newValue : null;
      applyScheme(val);
    }
  });

  updateToggleLabel();

  var menuBtn = document.getElementById('mobile-menu-btn');
  var backdrop = document.getElementById('sidebar-backdrop');
  if (menuBtn) {
    menuBtn.addEventListener('click', function () {
      document.body.classList.toggle('sidebar-open');
    });
  }
  if (backdrop) {
    backdrop.addEventListener('click', function () {
      document.body.classList.remove('sidebar-open');
    });
  }

  if (!('closedBy' in HTMLDialogElement.prototype)) {
    var outside = function (e, dialog) {
      var r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    document.querySelectorAll('dialog[closedby="any"]').forEach(function (dialog) {
      var pressedOutside = false;
      dialog.addEventListener('pointerdown', function (e) {
        pressedOutside = outside(e, dialog);
      });
      dialog.addEventListener('pointerup', function (e) {
        if (pressedOutside && outside(e, dialog)) {
          dialog.close();
        }
      });
    });
  }

  document.querySelectorAll('dialog').forEach(function (dialog) {
    dialog.addEventListener('close', function () {
      dialog.returnValue = '';
    });
  });

  window.openCrmDialog = function (id) {
    var el = document.getElementById(id);
    if (el && typeof el.showModal === 'function') {
      el.showModal();
    }
  };
  window.closeCrmDialog = function (id) {
    var el = document.getElementById(id);
    if (el && el.open) {
      el.close();
    }
  };

  document.querySelectorAll('.photo-reveal[data-full-src]').forEach(function (box) {
    function openBox() {
      var src = box.getAttribute('data-full-src') || '';
      var caption = box.getAttribute('data-caption') || 'Pratinjau Foto';
      var img = document.getElementById('lightboxImg');
      var cap = document.getElementById('lightboxCaption');
      if (img && src) {
        img.src = src;
        img.alt = caption;
        if (cap) cap.textContent = caption;
        window.openCrmDialog('imageLightbox');
      }
    }
    box.addEventListener('click', openBox);
    box.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openBox();
      }
    });
  });

  document.querySelectorAll('[data-copy-code]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var code = btn.getAttribute('data-copy-code') || '';
      if (navigator.clipboard && code) {
        navigator.clipboard.writeText(code).then(function () {
          var prev = btn.innerHTML;
          btn.innerHTML = '<i class="mdi mdi-check"></i> Disalin!';
          setTimeout(function () { btn.innerHTML = prev; }, 1600);
        });
      }
    });
  });
})();
