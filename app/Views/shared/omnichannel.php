<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.2rem;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1rem;">
        <div>
            <h2 class="crm-card-title">Omnichannel Inbox (Form Kontak, Live Chat, WA, Instagram &amp; Email)</h2>
            <p style="margin:0.2rem 0 0; font-size:0.84rem; color:var(--text-muted);">
                Kelola seluruh pesan masuk pelanggan dari semua saluran digital dalam satu kotak masuk dan ubah menjadi tiket komplain jika perlu penanganan lanjut.
            </p>
        </div>
        <button type="button" onclick="openCrmDialog('addInboundDialog')" class="btn-crm btn-crm-primary btn-crm-sm">
            <i class="mdi mdi-plus-circle-outline"></i> Catat Pesan WA / IG / Email
        </button>
    </div>

    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
        <div class="chip-row">
            <a href="<?= site_url($baseRoute . '/inbox') ?>" class="chip <?= empty($filters['channel']) ? 'active' : '' ?>">
                Semua (<?= (int) ($counts['all'] ?? 0) ?>)
            </a>
            <?php foreach ($channels as $ck => $cm):
                $act = ($filters['channel'] ?? '') === $ck;
            ?>
                <a href="<?= site_url($baseRoute . '/inbox?channel=' . $ck) ?>" class="chip <?= $act ? 'active' : '' ?>">
                    <?= esc($cm['label']) ?> (<?= (int) ($counts[$ck] ?? 0) ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= site_url($baseRoute . '/inbox') ?>" style="display:flex; gap:0.5rem; align-items:center;">
            <?php if (! empty($filters['channel'])): ?>
                <input type="hidden" name="channel" value="<?= esc($filters['channel']) ?>">
            <?php endif; ?>
            <select name="status" class="crm-select" style="width:auto; padding:0.45rem 0.65rem;">
                <option value="">Semua Status</option>
                <?php foreach ($statusMeta as $sk => $sm): ?>
                    <option value="<?= esc($sk) ?>" <?= ($filters['status'] ?? '') === $sk ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Cari pengirim / pesan..." class="crm-input" style="width:200px; padding:0.45rem 0.7rem;">
            <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">Filter</button>
        </form>
    </div>
</div>

<div class="crm-card">
    <div class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Waktu &amp; Saluran</th>
                    <th>Pengirim &amp; Pelanggan</th>
                    <th>Topik &amp; Pesan</th>
                    <th>Status</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($messages)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:2rem; color:var(--text-muted);">Belum ada pesan omnichannel yang sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($messages as $m):
                        $chMeta = $channels[$m['channel']] ?? ['label' => $m['channel'], 'badge' => 'secondary', 'icon' => 'mdi-message'];
                        $stMeta = $statusMeta[$m['status']] ?? ['label' => $m['status'], 'badge' => 'secondary'];
                        $isInbound = ($m['direction'] ?? 'inbound') === 'inbound';
                    ?>
                        <tr>
                            <td style="white-space:nowrap;">
                                <span class="crm-badge <?= esc($chMeta['badge']) ?>"><i class="mdi <?= esc($chMeta['icon']) ?>"></i> <?= esc($chMeta['label']) ?></span>
                                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:3px;">
                                    <?= $isInbound ? 'Masuk' : 'Balasan CS' ?> &bull; <?= esc(indo_date($m['created_at'] ?? null, true)) ?>
                                </div>
                            </td>
                            <td>
                                <strong><?= esc($m['sender_name']) ?></strong>
                                <div style="font-size:0.76rem; color:var(--text-muted);"><?= esc($m['sender_contact'] ?: '-') ?></div>
                                <?php if (! empty($m['user_id'])): ?>
                                    <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $m['user_id']) ?>" class="crm-badge primary" style="font-size:0.68rem; margin-top:2px;">
                                        Member: <?= esc($m['customer_name'] ?? 'Terhubung') ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:0.84rem; max-width:340px;">
                                <strong><?= esc($m['subject'] ?: '-') ?></strong>
                                <div style="color:var(--text-muted); margin-top:2px;"><?= esc($m['message']) ?></div>
                                <?php if (! empty($m['complaint_id'])): ?>
                                    <div style="margin-top:4px;">
                                        <a href="<?= site_url($baseRoute . '/komplain/' . (int) $m['complaint_id']) ?>" class="crm-badge success" style="font-size:0.7rem;">
                                            Tiket: <?= esc($m['ticket_code'] ?? '#' . $m['complaint_id']) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="crm-badge <?= esc($stMeta['badge']) ?>"><?= esc($stMeta['label']) ?></span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; gap:0.35rem;">
                                    <?php if ($isInbound): ?>
                                        <button type="button"
                                                class="btn-crm btn-crm-primary btn-crm-sm"
                                                data-reply='<?= esc(json_encode([
                                                    'id'     => (int) $m['id'],
                                                    'sender' => $m['sender_name'],
                                                    'subject'=> $m['subject'] ?: '',
                                                    'msg'    => $m['message'],
                                                ], JSON_UNESCAPED_UNICODE)) ?>'
                                                onclick="openInboxReplyDialog(this)">
                                            Balas
                                        </button>
                                        <?php if (empty($m['complaint_id']) && ! empty($m['user_id'])): ?>
                                            <form action="<?= site_url($baseRoute . '/inbox/tiket/' . (int) $m['id']) ?>" method="post" style="margin:0;">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn-crm btn-crm-outline btn-crm-sm">Jadikan Tiket</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="font-size:0.76rem; color:var(--text-muted);">Oleh <?= esc($m['staff_name'] ?? 'CS') ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Dialog Catat Pesan Masuk Eksternal -->
<dialog id="addInboundDialog" class="crm-dialog" closedby="any">
    <form action="<?= site_url($baseRoute . '/inbox/simpan') ?>" method="post">
        <?= csrf_field() ?>
        <div class="dialog-head">
            <h2>Catat Pesan Masuk (WA / Instagram / Email)</h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('addInboundDialog')">&times;</button>
        </div>
        <div class="dialog-body form-grid">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Saluran Masuk</label>
                    <select name="channel" class="crm-select">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="instagram">Instagram</option>
                        <option value="email">Email</option>
                        <option value="contact_form">Form Kontak Web</option>
                    </select>
                </div>
                <div>
                    <label class="crm-label">Pilih Member (Opsional)</label>
                    <select name="user_id" class="crm-select">
                        <option value="0">-- Cocokkan via Kontak --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['phone'] ?: $c['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Nama Pengirim</label>
                    <input type="text" name="sender_name" placeholder="Nama pengirim (otomatis jika pilih member)" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Kontak Pengirim (WA/IG/Email)</label>
                    <input type="text" name="sender_contact" placeholder="08xxx / @akun / email" class="crm-input">
                </div>
            </div>
            <div>
                <label class="crm-label">Topik</label>
                <input type="text" name="subject" placeholder="Topik pesan pelanggan" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Isi Pesan</label>
                <textarea name="message" rows="3" required placeholder="Salin pesan pelanggan ke sini..." class="crm-textarea"></textarea>
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('addInboundDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Simpan ke Inbox</button>
        </div>
    </form>
</dialog>

<!-- Dialog Balas Pesan Omnichannel -->
<dialog id="replyInboxDialog" class="crm-dialog" closedby="any">
    <form action="<?= site_url($baseRoute . '/inbox/simpan') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="reply_to_id" id="ri_id" value="">
        <div class="dialog-head">
            <h2>Balas Pesan <span id="ri_sender"></span></h2>
            <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('replyInboxDialog')">&times;</button>
        </div>
        <div class="dialog-body form-grid">
            <div style="padding:0.75rem; border-radius:8px; background:var(--bg-subtle); font-size:0.82rem;" id="ri_orig_msg"></div>
            <div>
                <label class="crm-label">Isi Balasan CS</label>
                <textarea name="message" rows="4" required placeholder="Tulis balasan untuk pelanggan..." class="crm-textarea"></textarea>
            </div>
        </div>
        <div class="dialog-foot">
            <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('replyInboxDialog')">Batal</button>
            <button type="submit" class="btn-crm btn-crm-primary">Kirim Balasan</button>
        </div>
    </form>
</dialog>

<script>
function openInboxReplyDialog(btn) {
    var d = JSON.parse(btn.getAttribute('data-reply') || '{}');
    document.getElementById('ri_id').value = d.id || '';
    document.getElementById('ri_sender').textContent = d.sender || '';
    document.getElementById('ri_orig_msg').textContent = (d.subject ? d.subject + ': ' : '') + (d.msg || '');
    openCrmDialog('replyInboxDialog');
}
</script>
<?= $this->endSection() ?>
