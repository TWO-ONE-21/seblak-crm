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
      if (document.body.classList.contains('sidebar-open')) {
        var pop = document.getElementById('nav-cart-popover');
        var cBtn = document.getElementById('nav-cart-btn');
        if (pop) pop.hidden = true;
        if (cBtn) cBtn.setAttribute('aria-expanded', 'false');
      }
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
      if (!code) return;
      var finishCopy = function () {
        var prev = btn.innerHTML;
        btn.innerHTML = '<i class="mdi mdi-check"></i> Disalin!';
        setTimeout(function () { btn.innerHTML = prev; }, 1600);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(code).then(finishCopy).catch(function () {});
      } else {
        var ta = document.createElement('textarea');
        ta.value = code;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
          document.execCommand('copy');
          finishCopy();
        } catch (e) {}
        ta.remove();
      }
    });
  });

  function escapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatRupiah(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
  }

  function buildCartListHtml(items, itemClass) {
    var rowCls = itemClass || 'nav-cart-item';
    return items.map(function (item) {
      var key = escapeHtml(item.key);
      var name = escapeHtml(item.name);
      var notesHtml = item.notes ? '<div class="nav-cart-item-notes">' + escapeHtml(item.notes) + '</div>' : '';
      return (
        '<div class="' + rowCls + '" data-cart-key="' + key + '">' +
          '<img src="' + escapeHtml(item.image_url) + '" alt="' + name + '" class="nav-cart-thumb">' +
          '<div class="nav-cart-item-info">' +
            '<div class="nav-cart-item-name">' + name + '</div>' +
            notesHtml +
            '<div class="nav-cart-item-meta">' +
              '<span class="nav-cart-item-price">' + formatRupiah(item.line_subtotal) + '</span>' +
              '<div class="nav-cart-stepper">' +
                '<button type="button" class="nav-cart-step-btn" data-cart-action="dec" data-key="' + key + '" data-qty="' + Number(item.qty) + '" aria-label="Kurangi jumlah ' + name + '">&minus;</button>' +
                '<span class="nav-cart-step-qty">' + Number(item.qty) + '</span>' +
                '<button type="button" class="nav-cart-step-btn" data-cart-action="inc" data-key="' + key + '" data-qty="' + Number(item.qty) + '" aria-label="Tambah jumlah ' + name + '">+</button>' +
              '</div>' +
            '</div>' +
          '</div>' +
          '<button type="button" class="nav-cart-remove-btn" data-cart-action="remove" data-key="' + key + '" aria-label="Hapus ' + name + '" title="Hapus item">' +
            '<i class="mdi mdi-trash-can-outline" aria-hidden="true"></i>' +
          '</button>' +
        '</div>'
      );
    }).join('');
  }

  window.crmFormatRupiah = formatRupiah;
  window.crmBuildCartListHtml = buildCartListHtml;

  function syncQtyStepper(stepper) {
    if (!stepper) return;
    var input = stepper.querySelector('.qty-step-input');
    if (!input) return;
    var min = input.min !== '' ? parseInt(input.min, 10) : 0;
    var max = input.max !== '' ? parseInt(input.max, 10) : Infinity;
    var val = parseInt(input.value, 10);
    if (isNaN(val)) val = min;
    var decBtn = stepper.querySelector('.qty-step-btn[data-step="-1"]');
    var incBtn = stepper.querySelector('.qty-step-btn[data-step="1"]');
    if (decBtn) decBtn.disabled = val <= min;
    if (incBtn) incBtn.disabled = val >= max;
  }

  window.syncCrmQtyStepper = syncQtyStepper;
  document.querySelectorAll('[data-qty-stepper]').forEach(syncQtyStepper);

  document.addEventListener('click', function (e) {
    var stepBtn = e.target.closest('[data-qty-stepper] .qty-step-btn[data-step]');
    if (!stepBtn) return;
    var stepper = stepBtn.closest('[data-qty-stepper]');
    var input = stepper ? stepper.querySelector('.qty-step-input') : null;
    if (!input || input.disabled) return;

    var delta = parseInt(stepBtn.getAttribute('data-step') || '0', 10);
    var min = input.min !== '' ? parseInt(input.min, 10) : 0;
    var max = input.max !== '' ? parseInt(input.max, 10) : Infinity;
    var current = parseInt(input.value, 10);
    if (isNaN(current)) current = min;

    var next = Math.min(max, Math.max(min, current + delta));
    input.value = String(next);
    syncQtyStepper(stepper);
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  document.addEventListener('change', function (e) {
    var input = e.target.closest('[data-qty-stepper] .qty-step-input');
    if (!input) return;
    var stepper = input.closest('[data-qty-stepper]');
    var min = input.min !== '' ? parseInt(input.min, 10) : 0;
    var max = input.max !== '' ? parseInt(input.max, 10) : Infinity;
    var val = parseInt(input.value, 10);
    if (isNaN(val)) val = min;
    input.value = String(Math.min(max, Math.max(min, val)));
    syncQtyStepper(stepper);
  });

  function syncCsrf(newHash) {
    if (!newHash) return;
    var metaCsrf = document.querySelector('meta[name="csrf-token"]');
    if (metaCsrf) metaCsrf.setAttribute('content', newHash);
    document.querySelectorAll('input[name="csrf_test_name"]').forEach(function (inp) {
      inp.value = newHash;
    });
  }

  var cartWrap = document.getElementById('nav-cart-wrap');
  var cartBtn = document.getElementById('nav-cart-btn');
  var cartPopover = document.getElementById('nav-cart-popover');
  var cartBadge = document.getElementById('nav-cart-badge');
  var sidebarBadge = document.getElementById('sidebar-cart-badge');
  var cartHeadCount = document.getElementById('nav-cart-head-count');
  var cartClearBtn = document.getElementById('nav-cart-clear-btn');
  var cartBody = document.getElementById('nav-cart-body');
  var cartFoot = document.getElementById('nav-cart-foot');
  var cartSubtotal = document.getElementById('nav-cart-subtotal');
  var cartCtaCount = document.getElementById('nav-cart-cta-count');
  var cartToast = document.getElementById('crm-cart-toast');
  var toastTimer = null;

  function setCartPopoverOpen(open) {
    if (!cartPopover || !cartBtn) return;
    cartPopover.hidden = !open;
    cartBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      document.body.classList.remove('sidebar-open');
      if (cartToast) {
        clearTimeout(toastTimer);
        cartToast.hidden = true;
      }
      var nPop = document.getElementById('nav-notif-popover');
      var nBtn = document.getElementById('nav-notif-btn');
      if (nPop) nPop.hidden = true;
      if (nBtn) nBtn.setAttribute('aria-expanded', 'false');
    }
  }

  if (cartWrap) {
  function showCartToast(message, isError) {
    if (!cartToast) return;
    clearTimeout(toastTimer);
    cartToast.className = 'cart-toast' + (isError ? ' is-error' : '');
    var icon = isError ? 'mdi-alert-circle-outline' : 'mdi-check-circle-outline';
    var iconColor = isError ? 'var(--danger)' : 'var(--success)';
    var actionHtml = isError ? '' : '<button type="button" class="cart-toast-action" id="cart-toast-open-btn">Lihat Keranjang</button>';
    cartToast.innerHTML =
      '<i class="mdi ' + icon + '" style="font-size:1.15rem; color:' + iconColor + '; flex-shrink:0;" aria-hidden="true"></i>' +
      '<span style="flex:1;">' + escapeHtml(message) + '</span>' +
      actionHtml;
    cartToast.hidden = false;

    var openBtn = document.getElementById('cart-toast-open-btn');
    if (openBtn) {
      openBtn.addEventListener('click', function () {
        setCartPopoverOpen(true);
        cartToast.hidden = true;
      });
    }
    toastTimer = setTimeout(function () {
      cartToast.hidden = true;
    }, 3200);
  }

  function bumpNavCart() {
    if (!cartBtn) return;
    cartBtn.classList.remove('is-bumping');
    void cartBtn.offsetWidth;
    cartBtn.classList.add('is-bumping');
  }

  function animateFlyToCart(sourceEl) {
    var targetIcon = cartBtn ? cartBtn.querySelector('.nav-cart-icon-box') : null;
    if (!targetIcon) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !sourceEl) {
      bumpNavCart();
      return;
    }

    var startRect = sourceEl.getBoundingClientRect();
    var endRect = targetIcon.getBoundingClientRect();
    if (!startRect.width || !endRect.width) {
      bumpNavCart();
      return;
    }

    var dot = document.createElement('div');
    dot.className = 'cart-fly-dot';
    dot.innerHTML = '<i class="mdi mdi-cart" aria-hidden="true"></i>';
    var startX = startRect.left + startRect.width / 2 - 11;
    var startY = startRect.top + startRect.height / 2 - 11;
    var endX = endRect.left + endRect.width / 2 - 11;
    var endY = endRect.top + endRect.height / 2 - 11;
    dot.style.left = startX + 'px';
    dot.style.top = startY + 'px';
    document.body.appendChild(dot);

    requestAnimationFrame(function () {
      dot.style.transform = 'translate(' + (endX - startX) + 'px, ' + (endY - startY) + 'px) scale(0.65)';
      dot.style.opacity = '0.25';
    });

    setTimeout(function () {
      dot.remove();
      bumpNavCart();
    }, 440);
  }

  function renderNavCart(data) {
    var count = Number(data.count || 0);
    var items = Array.isArray(data.cart) ? data.cart : [];
    var badgeText = count > 99 ? '99+' : String(count);

    [cartBadge, sidebarBadge].forEach(function (badge) {
      if (!badge) return;
      badge.textContent = badgeText;
      badge.classList.toggle('is-hidden', count <= 0);
    });

    if (cartHeadCount) cartHeadCount.textContent = String(count);
    if (cartCtaCount) cartCtaCount.textContent = String(count);
    if (cartSubtotal) cartSubtotal.textContent = formatRupiah(data.subtotal || 0);
    if (cartClearBtn) cartClearBtn.classList.toggle('is-hidden', items.length === 0);
    if (cartFoot) cartFoot.classList.toggle('is-hidden', items.length === 0);

    if (cartBody) {
      if (items.length === 0) {
        var catalogUrl = escapeHtml(cartWrap.getAttribute('data-catalog-url') || '/user/katalog');
        cartBody.innerHTML =
          '<div class="nav-cart-empty">' +
            '<i class="mdi mdi-cart-off" aria-hidden="true"></i>' +
            '<p>Keranjang belanjamu masih kosong.</p>' +
            '<a href="' + catalogUrl + '" class="btn-crm btn-crm-primary btn-crm-sm">Belanja Sekarang</a>' +
          '</div>';
      } else {
        cartBody.innerHTML = '<div class="nav-cart-list">' + buildCartListHtml(items, 'nav-cart-item') + '</div>';
        if (data.added_key) {
          var addedRow = cartBody.querySelector('[data-cart-key="' + CSS.escape(data.added_key) + '"]');
          if (addedRow) addedRow.classList.add('is-just-added');
        }
      }
    }

    window.dispatchEvent(new CustomEvent('cart:updated', { detail: data }));
  }

  function postCartRequest(url, bodyParams) {
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfHeaderMeta = document.querySelector('meta[name="csrf-header"]');
    var csrfToken = csrfMeta ? (csrfMeta.getAttribute('content') || '') : '';
    var csrfHeader = csrfHeaderMeta ? (csrfHeaderMeta.getAttribute('content') || 'X-CSRF-TOKEN') : 'X-CSRF-TOKEN';
    var headers = {
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest'
    };
    if (csrfToken) headers[csrfHeader] = csrfToken;

    return fetch(url, {
      method: 'POST',
      headers: headers,
      body: bodyParams
    }).then(function (r) {
      return r.json().then(function (json) {
        if (json && json.csrf_hash) syncCsrf(json.csrf_hash);
        if (!r.ok || !json.ok) {
          var err = new Error((json && json.message) || 'Gagal memperbarui keranjang.');
          err.payload = json;
          throw err;
        }
        return json;
      });
    });
  }

  if (cartBtn) {
    cartBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      setCartPopoverOpen(cartPopover.hidden);
    });
  }

  document.addEventListener('click', function (e) {
    if (cartPopover && !cartPopover.hidden && !cartWrap.contains(e.target)) {
      setCartPopoverOpen(false);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && cartPopover && !cartPopover.hidden) {
      setCartPopoverOpen(false);
      if (cartBtn) cartBtn.focus();
    }
  });

  if (cartClearBtn) {
    cartClearBtn.addEventListener('click', function () {
      var clearUrl = cartWrap.getAttribute('data-cart-clear-url');
      if (!clearUrl) return;
      cartClearBtn.disabled = true;
      postCartRequest(clearUrl, new URLSearchParams())
        .then(function (data) {
          renderNavCart(data);
          showCartToast(data.message || 'Keranjang dikosongkan.', false);
        })
        .catch(function (err) {
          showCartToast(err.message, true);
        })
        .finally(function () {
          cartClearBtn.disabled = false;
        });
    });
  }

  document.addEventListener('click', function (e) {
    var actionBtn = e.target.closest('[data-cart-action]');
    if (!actionBtn) return;

    var action = actionBtn.getAttribute('data-cart-action');
    var key = actionBtn.getAttribute('data-key') || '';
    var currentQty = parseInt(actionBtn.getAttribute('data-qty') || '1', 10);
    var updateUrl = cartWrap.getAttribute('data-cart-update-url');
    var removeUrl = cartWrap.getAttribute('data-cart-remove-url');
    if (!key || !updateUrl || !removeUrl) return;

    var url = action === 'remove' ? removeUrl : updateUrl;
    var params = new URLSearchParams({ key: key });
    if (action !== 'remove') {
      params.set('qty', String(action === 'inc' ? currentQty + 1 : currentQty - 1));
    }

    actionBtn.disabled = true;
    postCartRequest(url, params)
      .then(function (data) {
        renderNavCart(data);
      })
      .catch(function (err) {
        showCartToast(err.message, true);
      })
      .finally(function () {
        actionBtn.disabled = false;
      });
  });

  document.addEventListener('submit', function (e) {
    var form = e.target.closest('form.js-cart-add-form');
    if (!form) return;
    e.preventDefault();

    var submitBtn = form.querySelector('[type="submit"]');
    var dialogId = form.getAttribute('data-close-dialog');
    var prevHtml = submitBtn ? submitBtn.innerHTML : '';
    var flySource = dialogId ? (window._lastRacikTriggerBtn || submitBtn) : submitBtn;

    var errBox = dialogId ? document.getElementById('sb-error-box') : null;
    if (errBox) {
      errBox.style.display = 'none';
      errBox.textContent = '';
    }
    if (submitBtn) submitBtn.disabled = true;

    postCartRequest(form.action, new FormData(form))
      .then(function (data) {
        if (dialogId) window.closeCrmDialog(dialogId);
        renderNavCart(data);
        animateFlyToCart(flySource);
        showCartToast(data.message || 'Ditambahkan ke keranjang.', false);
        if (!dialogId) {
          var stepper = form.querySelector('[data-qty-stepper]');
          var qtyInp = stepper ? stepper.querySelector('.qty-step-input') : null;
          if (qtyInp) {
            qtyInp.value = qtyInp.min !== '' ? qtyInp.min : '1';
            syncQtyStepper(stepper);
          }
        }
        if (submitBtn && !dialogId) {
          submitBtn.innerHTML = '<i class="mdi mdi-check"></i> Masuk';
          setTimeout(function () { submitBtn.innerHTML = prevHtml; }, 900);
        }
      })
      .catch(function (err) {
        if (errBox) {
          errBox.textContent = err.message;
          errBox.style.display = 'flex';
        } else {
          showCartToast(err.message, true);
        }
      })
      .finally(function () {
        if (submitBtn) submitBtn.disabled = false;
      });
  });
  }

  // Live notification bell & auto-dismissing top-right clickable toast
  var notifWrap = document.getElementById('nav-notif-wrap');
  if (notifWrap) {
    var notifBtn = document.getElementById('nav-notif-btn');
    var notifBadge = document.getElementById('nav-notif-badge');
    var notifPopover = document.getElementById('nav-notif-popover');
    var notifBody = document.getElementById('nav-notif-body');
    var notifReadAllBtn = document.getElementById('nav-notif-read-all');
    var notifToast = document.getElementById('crm-notif-toast');
    var pollUrl = notifWrap.getAttribute('data-poll-url') || '';
    var readBase = notifWrap.getAttribute('data-read-base') || '';
    var readAllUrl = notifWrap.getAttribute('data-read-all-url') || '';
    var userKey = notifWrap.getAttribute('data-user-key') || 'user';
    var seenStorageKey = 'crm_seen_notif_ids_' + userKey;
    var memorySeenIds = [];
    var notifToastTimer = null;

    function getSeenNotifIds() {
      var list = memorySeenIds.slice();
      try {
        var raw = localStorage.getItem(seenStorageKey);
        var arr = raw ? JSON.parse(raw) : [];
        if (Array.isArray(arr)) {
          arr.forEach(function (id) {
            if (list.indexOf(id) === -1) list.push(id);
          });
        }
      } catch (e) {}
      return list;
    }

    function markSeenToastId(id) {
      if (memorySeenIds.indexOf(id) === -1) memorySeenIds.push(id);
      try {
        var ids = getSeenNotifIds();
        if (ids.indexOf(id) === -1) ids.push(id);
        if (ids.length > 60) ids = ids.slice(-60);
        localStorage.setItem(seenStorageKey, JSON.stringify(ids));
      } catch (e) {}
    }

    function sendNotifPost(url) {
      var csrfMeta = document.querySelector('meta[name="csrf-token"]');
      var csrfHeaderMeta = document.querySelector('meta[name="csrf-header"]');
      var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (csrfMeta && csrfMeta.content) {
        headers[csrfHeaderMeta ? csrfHeaderMeta.content : 'X-CSRF-TOKEN'] = csrfMeta.content;
      }
      return fetch(url, { method: 'POST', headers: headers })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (json && json.csrf_hash) syncCsrf(json.csrf_hash);
          return json;
        });
    }

    function openNotifTarget(item) {
      var targetUrl = item.full_url || '';
      var finish = function () {
        if (targetUrl) window.location.href = targetUrl;
      };
      if (readBase && Number(item.is_read) === 0) {
        sendNotifPost(readBase + '/' + item.id).then(finish).catch(finish);
      } else {
        finish();
      }
    }

    function showNotifToast(item) {
      if (!notifToast || !item) return;
      clearTimeout(notifToastTimer);
      var icon = item.type === 'success'
        ? 'mdi-check-circle-outline'
        : (item.type === 'warning' ? 'mdi-bell-alert-outline' : 'mdi-bell-ring-outline');
      notifToast.className = 'crm-notif-toast type-' + escapeHtml(item.type || 'info');
      notifToast.innerHTML =
        '<i class="mdi ' + icon + '" style="font-size:1.2rem; color:var(--brand); margin-top:0.1rem;" aria-hidden="true"></i>' +
        '<div class="crm-notif-toast-body">' +
          '<div class="crm-notif-toast-title">' + escapeHtml(item.title || 'Notifikasi Baru') + '</div>' +
          '<div class="crm-notif-toast-msg">' + escapeHtml(item.message || '') + '</div>' +
        '</div>' +
        '<button type="button" class="crm-notif-toast-close" aria-label="Tutup notifikasi">&times;</button>';
      notifToast.hidden = false;

      notifToast.onclick = function (e) {
        if (e.target.closest('.crm-notif-toast-close')) {
          notifToast.hidden = true;
          clearTimeout(notifToastTimer);
          return;
        }
        notifToast.hidden = true;
        openNotifTarget(item);
      };

      notifToastTimer = setTimeout(function () {
        notifToast.hidden = true;
      }, 6500);
    }

    function renderNotifs(data) {
      var unread = Number(data.unread_count || 0);
      var items = Array.isArray(data.items) ? data.items : [];
      if (notifBadge) {
        notifBadge.textContent = unread > 99 ? '99+' : String(unread);
        notifBadge.classList.toggle('is-hidden', unread <= 0);
      }
      if (notifReadAllBtn) {
        notifReadAllBtn.classList.toggle('is-hidden', unread <= 0);
      }
      if (notifBody) {
        if (items.length === 0) {
          notifBody.innerHTML = '<div class="nav-notif-empty">Belum ada notifikasi baru.</div>';
        } else {
          notifBody.innerHTML = items.map(function (it) {
            return '<button type="button" class="nav-notif-item' + (Number(it.is_read) === 0 ? ' is-unread' : '') + '" data-notif-id="' + Number(it.id) + '">' +
              '<div class="nav-notif-item-head">' +
                '<span>' + escapeHtml(it.title) + '</span>' +
                (Number(it.is_read) === 0 ? '<span class="crm-badge primary" style="font-size:0.65rem; padding:0.1rem 0.35rem;">Baru</span>' : '') +
              '</div>' +
              '<div class="nav-notif-item-msg">' + escapeHtml(it.message) + '</div>' +
              '<div class="nav-notif-item-time">' + escapeHtml(it.time_fmt || '') + '</div>' +
            '</button>';
          }).join('');
          notifBody.querySelectorAll('.nav-notif-item').forEach(function (btn, idx) {
            btn.addEventListener('click', function () {
              if (items[idx]) openNotifTarget(items[idx]);
            });
          });
        }
      }

      var seenIds = getSeenNotifIds();
      var freshUnread = items.filter(function (it) {
        return Number(it.is_read) === 0 && seenIds.indexOf(Number(it.id)) === -1;
      });
      if (freshUnread.length > 0) {
        freshUnread.forEach(function (it) { markSeenToastId(Number(it.id)); });
        showNotifToast(freshUnread[0]);
      }
    }

    function pollNotifications() {
      if (!pollUrl) return;
      fetch(pollUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (json) {
          if (!json || !json.ok) return;
          if (json.csrf_hash) syncCsrf(json.csrf_hash);
          renderNotifs(json);
        })
        .catch(function () {});
    }

    if (notifBtn && notifPopover) {
      notifBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        var nextOpen = notifPopover.hidden;
        notifPopover.hidden = !nextOpen;
        notifBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
        if (cartPopover && !cartPopover.hidden) setCartPopoverOpen(false);
      });
      document.addEventListener('click', function (e) {
        if (!notifPopover.hidden && !notifWrap.contains(e.target)) {
          notifPopover.hidden = true;
          notifBtn.setAttribute('aria-expanded', 'false');
        }
      });
    }

    if (notifReadAllBtn && readAllUrl) {
      notifReadAllBtn.addEventListener('click', function () {
        sendNotifPost(readAllUrl).then(function () {
          pollNotifications();
        }).catch(function () {});
      });
    }

    pollNotifications();
    setInterval(pollNotifications, 5000);
  }

  window.crmStartPolling = function (url, onData, intervalMs) {
    if (!url || typeof onData !== 'function') return;
    setInterval(function () {
      fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (json) {
          if (json && json.ok) onData(json);
        })
        .catch(function () {});
    }, intervalMs || 5000);
  };
})();
