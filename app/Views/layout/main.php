<?php
$isLoggedIn = (bool) session('is_logged_in');
$role       = $isLoggedIn ? (string) (session('user_role') ?? 'customer') : 'customer';
if (! function_exists('asset_url')) {
    helper('crm');
}
?>
<!DOCTYPE html>
<html lang="id" data-role="<?= esc($role) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script>
        try {
            var s = localStorage.getItem('color-scheme');
            if (s === 'light' || s === 'dark') {
                document.querySelector('meta[name="color-scheme"]').content = s;
                document.documentElement.dataset.theme = s;
            }
        } catch (e) {}
    </script>
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <meta name="csrf-header" content="<?= esc(csrf_header()) ?>">
    <title><?= esc($title ?? 'Seblak Nyemil Nyempil CRM') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/mdi/css/materialdesignicons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/crm-theme.css') ?>">
</head>
<body>
    <div class="crm-shell">
        <?= $this->include('layout/sidebar') ?>
        <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

        <div class="crm-main">
            <?= $this->include('layout/navbar') ?>

            <main class="crm-content">
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="crm-alert success" role="status">
                        <i class="mdi mdi-check-circle-outline" aria-hidden="true"></i>
                        <span><?= esc(session()->getFlashdata('success')) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="crm-alert error" role="alert">
                        <i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i>
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('info')): ?>
                    <div class="crm-alert info" role="status">
                        <i class="mdi mdi-information-outline" aria-hidden="true"></i>
                        <span><?= esc(session()->getFlashdata('info')) ?></span>
                    </div>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>
            </main>

            <?= $this->include('layout/footer') ?>
        </div>
    </div>

    <dialog id="imageLightbox" class="crm-lightbox" closedby="any" aria-labelledby="lightboxCaption">
        <div class="lightbox-head">
            <h2 id="lightboxCaption">Pratinjau Foto</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" style="color:#f8fafc; border-color:rgba(255,255,255,0.25);" onclick="closeCrmDialog('imageLightbox')">Tutup</button>
        </div>
        <div class="lightbox-body">
            <img id="lightboxImg" src="" alt="">
        </div>
    </dialog>

    <script src="<?= base_url('assets/vendor/chart.umd.js') ?>"></script>
    <script src="<?= asset_url('assets/js/crm-theme.js') ?>"></script>
    <?php
    $chatRole = session()->get('is_logged_in') ? (string) session()->get('user_role') : 'guest';
    if (in_array($chatRole, ['guest', 'customer'], true)):
    ?>
        <style>
            .crm-chat-fab { position: fixed; right: 1.25rem; bottom: 1.25rem; z-index: 60; display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.7rem 1.05rem; border-radius: 999px; background: var(--brand); color: #fff; border: none; font-weight: 700; font-size: 0.85rem; cursor: pointer; box-shadow: 0 10px 26px rgba(0,0,0,0.28); }
            .crm-chat-fab:hover { background: var(--brand-hover); }
            .crm-chat-drawer { position: fixed; right: 1.25rem; bottom: 4.75rem; z-index: 65; width: min(360px, calc(100vw - 2rem)); max-height: 460px; display: none; flex-direction: column; background: var(--bg-surface); color: var(--text-main); border: 1px solid var(--border-color); border-radius: 16px; overflow: hidden; box-shadow: 0 22px 50px rgba(0,0,0,0.34); }
            .crm-chat-drawer.is-open { display: flex; }
            .crm-chat-head { padding: 0.8rem 1rem; background: var(--brand); color: #fff; display: flex; justify-content: space-between; align-items: center; }
            .crm-chat-msgs { flex: 1; padding: 0.85rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.55rem; background: var(--bg-subtle); min-height: 220px; max-height: 280px; }
            .crm-chat-bubble { max-width: 85%; padding: 0.55rem 0.78rem; border-radius: 12px; font-size: 0.82rem; line-height: 1.4; }
            .crm-chat-bubble.in { align-self: flex-end; background: var(--brand); color: #fff; border-bottom-right-radius: 3px; }
            .crm-chat-bubble.out { align-self: flex-start; background: var(--bg-surface); border: 1px solid var(--border-color); color: var(--text-main); border-bottom-left-radius: 3px; }
            .crm-chat-foot { padding: 0.7rem; border-top: 1px solid var(--border-color); background: var(--bg-surface); display: flex; flex-direction: column; gap: 0.45rem; }
        </style>
        <button type="button" id="crm-chat-fab" class="crm-chat-fab" aria-label="Buka Live Chat CS">
            <i class="mdi mdi-chat-processing-outline"></i> Live Chat CS
        </button>
        <div id="crm-chat-drawer" class="crm-chat-drawer" role="dialog" aria-label="Live Chat Seblak Nyemil Nyempil">
            <div class="crm-chat-head">
                <div>
                    <strong style="font-size:0.9rem; display:block;">Live Chat CS Seblak</strong>
                    <small style="opacity:0.9; font-size:0.74rem;">Terhubung ke Inbox Tim CS</small>
                </div>
                <button type="button" id="crm-chat-close" style="background:transparent; border:none; color:#fff; font-size:1.3rem; cursor:pointer;">&times;</button>
            </div>
            <div id="crm-chat-msgs" class="crm-chat-msgs">
                <div style="text-align:center; font-size:0.78rem; color:var(--text-muted); padding:1rem 0;">Halo! Ada yang bisa kami bantu seputar menu atau pesanan seblak Anda?</div>
            </div>
            <form id="crm-chat-form" class="crm-chat-foot">
                <?php if (! session()->get('is_logged_in')): ?>
                    <input type="text" id="crm-chat-name" placeholder="Nama Anda (opsional)" class="crm-input" style="padding:0.4rem 0.65rem; font-size:0.78rem;">
                <?php endif; ?>
                <div style="display:flex; gap:0.4rem;">
                    <input type="text" id="crm-chat-input" required placeholder="Tulis pesan..." class="crm-input" style="flex:1; padding:0.45rem 0.65rem; font-size:0.82rem;">
                    <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm"><i class="mdi mdi-send"></i></button>
                </div>
            </form>
        </div>
        <script>
        (function () {
            var fab = document.getElementById('crm-chat-fab');
            var drawer = document.getElementById('crm-chat-drawer');
            var closeBtn = document.getElementById('crm-chat-close');
            var msgsEl = document.getElementById('crm-chat-msgs');
            var form = document.getElementById('crm-chat-form');
            var inp = document.getElementById('crm-chat-input');
            var nameInp = document.getElementById('crm-chat-name');
            var pollTimer = null;

            function escHtml(s) {
                return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
            }
            function syncToken(h) {
                if (!h) return;
                var m = document.querySelector('meta[name="csrf-token"]');
                if (m) m.setAttribute('content', h);
                document.querySelectorAll('input[name="csrf_test_name"]').forEach(function (i) { i.value = h; });
            }
            function loadMessages() {
                fetch('<?= site_url('live-chat/poll') ?>', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (!d || !d.ok) return;
                        syncToken(d.csrf_hash);
                        if (!d.messages || d.messages.length === 0) return;
                        msgsEl.innerHTML = d.messages.map(function (m) {
                            var cls = m.direction === 'inbound' ? 'in' : 'out';
                            return '<div class="crm-chat-bubble ' + cls + '">' +
                                '<div style="font-size:0.68rem; opacity:0.8; margin-bottom:2px;">' + escHtml(m.sender) + '</div>' +
                                '<div>' + escHtml(m.message) + '</div>' +
                            '</div>';
                        }).join('');
                        msgsEl.scrollTop = msgsEl.scrollHeight;
                    }).catch(function () {});
            }
            function openDrawer() {
                drawer.classList.add('is-open');
                loadMessages();
                if (!pollTimer) pollTimer = setInterval(loadMessages, 6000);
            }
            window.openCrmLiveChat = openDrawer;
            if (fab) fab.addEventListener('click', function () {
                if (drawer.classList.contains('is-open')) {
                    drawer.classList.remove('is-open');
                } else {
                    openDrawer();
                }
            });
            if (closeBtn) closeBtn.addEventListener('click', function () {
                drawer.classList.remove('is-open');
            });
            if (form) form.addEventListener('submit', function (e) {
                e.preventDefault();
                var text = (inp.value || '').trim();
                if (!text) return;
                var m = document.querySelector('meta[name="csrf-token"]');
                var fd = new FormData();
                fd.append('message', text);
                if (nameInp && nameInp.value.trim()) fd.append('sender_name', nameInp.value.trim());
                if (m) fd.append('csrf_test_name', m.getAttribute('content') || '');
                inp.value = '';
                fetch('<?= site_url('live-chat/kirim') ?>', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                }).then(function (r) { return r.json(); }).then(function (d) {
                    if (d && d.csrf_hash) syncToken(d.csrf_hash);
                    loadMessages();
                }).catch(function () {});
            });
        })();
        </script>
    <?php endif; ?>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
