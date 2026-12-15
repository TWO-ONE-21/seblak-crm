<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
$newMonth    = $indicators['new_customers_month'] ?? [];
$inactive    = $indicators['inactive_customers'] ?? [];
$bdayToday   = $indicators['birthday_today'] ?? [];
$unpaidCount = (int) ($indicators['unpaid_orders_count'] ?? 0);
$idleDays    = (int) ($indicators['inactive_days'] ?? 30);
?>
<div class="crm-card" style="margin-bottom:1.2rem; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
    <div>
        <span class="crm-badge primary" style="margin-bottom:0.35rem;"><i class="mdi mdi-email-fast-outline"></i> Mesin Otomatisasi &amp; Retensi E-CRM</span>
        <h2 style="margin:0 0 0.25rem; font-size:1.2rem;">Otomatisasi Email, Ucapan Ulang Tahun &amp; Promo Win-Back</h2>
        <p style="margin:0; font-size:0.84rem; color:var(--text-muted);">
            Mengirim ucapan ulang tahun otomatis, notifikasi promo kangen (<code>WINBACK15</code>) untuk pelanggan pasif &ge; <?= $idleDays ?> hari, serta pengingat pembayaran tertunda.
        </p>
    </div>
    <form action="<?= site_url('owner/otomatisasi/jalankan') ?>" method="post" style="margin:0;">
        <?= csrf_field() ?>
        <button type="submit" class="btn-crm btn-crm-primary">
            <i class="mdi mdi-play-circle-outline"></i> Jalankan Otomatisasi Sekarang
        </button>
    </form>
</div>

<div class="kpi-grid" style="margin-bottom:1.2rem;">
    <div class="kpi-card">
        <div class="kpi-icon success"><i class="mdi mdi-cake-variant-outline"></i></div>
        <div>
            <div class="kpi-label">Ulang Tahun Hari Ini</div>
            <div class="kpi-value"><?= count($bdayToday) ?> Member</div>
            <div class="kpi-sub">Otomatis voucher ultah</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon warning"><i class="mdi mdi-account-clock-outline"></i></div>
        <div>
            <div class="kpi-label">Pasif &ge; <?= $idleDays ?> Hari</div>
            <div class="kpi-value"><?= count($inactive) ?> Pelanggan</div>
            <div class="kpi-sub">Kandidat promo WINBACK15</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon info"><i class="mdi mdi-receipt-clock-outline"></i></div>
        <div>
            <div class="kpi-label">Tagihan Belum Lunas</div>
            <div class="kpi-value"><?= $unpaidCount ?> Faktur</div>
            <div class="kpi-sub">Pengingat pembayaran</div>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon info"><i class="mdi mdi-email-check-outline"></i></div>
        <div>
            <div class="kpi-label">Riwayat Kotak Keluar</div>
            <div class="kpi-value"><?= count($emailLogs) ?> Email</div>
            <div class="kpi-sub">Terakhir jalan: <?= ! empty($cfg['last_daily_run']) ? esc(indo_date($cfg['last_daily_run'])) : 'Belum' ?></div>
        </div>
    </div>
</div>

<div class="split-2" style="margin-bottom:1.2rem; align-items:start;">
    <section class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">Pengaturan Otomatisasi &amp; SMTP Email</h2>
            <span class="crm-badge <?= ! empty($cfg['smtp_enabled']) ? 'success' : 'secondary' ?>">
                <?= ! empty($cfg['smtp_enabled']) ? 'SMTP Aktif' : 'Kotak Keluar Lokal' ?>
            </span>
        </div>
        <form action="<?= site_url('owner/otomatisasi/konfigurasi') ?>" method="post" class="form-grid">
            <?= csrf_field() ?>
            <div style="display:flex; gap:1.25rem; flex-wrap:wrap; font-size:0.84rem;">
                <label style="display:inline-flex; align-items:center; gap:0.4rem; cursor:pointer;">
                    <input type="checkbox" name="enabled" value="1" <?= ! empty($cfg['enabled']) ? 'checked' : '' ?>>
                    <strong>Aktifkan Otomatisasi Harian</strong>
                </label>
                <label style="display:inline-flex; align-items:center; gap:0.4rem; cursor:pointer;">
                    <input type="checkbox" name="smtp_enabled" value="1" <?= ! empty($cfg['smtp_enabled']) ? 'checked' : '' ?>>
                    <strong>Kirim Langsung via SMTP</strong>
                </label>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Batas Hari Pasif (Win-Back)</label>
                    <input type="number" min="7" name="inactive_days" value="<?= (int) $idleDays ?>" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Nama Pengirim Email</label>
                    <input type="text" name="from_name" value="<?= esc($cfg['from_name'] ?? 'Seblak Nyemil Nyempil') ?>" class="crm-input">
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">Email Resmi Outlet</label>
                    <input type="email" name="contact_email" value="<?= esc($store['contact_email'] ?? 'halo@seblaknyempil.id') ?>" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Akun Instagram Outlet</label>
                    <input type="text" name="contact_instagram" value="<?= esc($store['contact_instagram'] ?? '@seblak.nyemilnyempil') ?>" class="crm-input">
                </div>
            </div>
            <div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:0.65rem;">
                <div>
                    <label class="crm-label">SMTP Host</label>
                    <input type="text" name="smtp_host" value="<?= esc(! empty($cfg['smtp_host']) ? $cfg['smtp_host'] : 'smtp.gmail.com') ?>" placeholder="smtp.gmail.com" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Port</label>
                    <input type="number" name="smtp_port" value="<?= (int) ($cfg['smtp_port'] ?? 587) ?>" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Enkripsi</label>
                    <select name="smtp_crypto" class="crm-select">
                        <option value="tls" <?= ($cfg['smtp_crypto'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option>
                        <option value="ssl" <?= ($cfg['smtp_crypto'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                    </select>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                <div>
                    <label class="crm-label">SMTP Username / Email</label>
                    <input type="text" name="smtp_user" value="<?= esc($cfg['smtp_user'] ?? '') ?>" placeholder="akun@gmail.com" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">SMTP App Password</label>
                    <input type="password" name="smtp_pass" placeholder="Kosongkan jika tidak mengubah" class="crm-input">
                </div>
            </div>
            <div>
                <label class="crm-label">Email Pengirim (From Email)</label>
                <input type="email" name="from_email" value="<?= esc($cfg['from_email'] ?? '') ?>" placeholder="Kosongkan agar otomatis mengikuti SMTP Username" class="crm-input">
                <small style="display:block; margin-top:0.25rem; font-size:0.76rem; color:var(--text-muted);">
                    Untuk Gmail SMTP, kosongkan atau samakan dengan akun Gmail pada SMTP Username.
                </small>
            </div>
            <div>
                <button type="submit" class="btn-crm btn-crm-primary">Simpan Pengaturan Email</button>
            </div>
        </form>
    </section>

    <div style="display:grid; gap:1.15rem;">
        <section class="crm-card">
            <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Kirim Email Promo / Pengumuman Langsung</h2>
            <form action="<?= site_url('owner/otomatisasi/test-email') ?>" method="post" class="form-grid">
                <?= csrf_field() ?>
                <div>
                    <label class="crm-label">Email Tujuan</label>
                    <input type="email" name="recipient_email" required placeholder="pelanggan@contoh.com" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Subjek Email</label>
                    <input type="text" name="subject" placeholder="Promo Spesial Seblak Nyemil Nyempil" class="crm-input">
                </div>
                <div>
                    <label class="crm-label">Isi Pesan</label>
                    <textarea name="message" rows="2" placeholder="Tulis pesan promo atau informasi untuk pelanggan..." class="crm-textarea"></textarea>
                </div>
                <div>
                    <button type="submit" class="btn-crm btn-crm-success"><i class="mdi mdi-send"></i> Kirim Email</button>
                </div>
            </form>
        </section>

        <section class="crm-card">
            <div class="crm-card-header">
                <h2 class="crm-card-title">Pelanggan Pasif &ge; <?= $idleDays ?> Hari (Siap Reaktivasi)</h2>
                <span class="crm-badge warning"><?= count($inactive) ?> Orang</span>
            </div>
            <?php if (empty($inactive)): ?>
                <p style="font-size:0.84rem; color:var(--text-muted); margin:0;">Seluruh pelanggan masih aktif berbelanja dalam <?= $idleDays ?> hari terakhir.</p>
            <?php else: ?>
                <div style="display:grid; gap:0.55rem; max-height:240px; overflow-y:auto;">
                    <?php foreach ($inactive as $in): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; padding:0.6rem 0.75rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle); font-size:0.82rem;">
                            <div>
                                <strong><?= esc($in['name']) ?></strong>
                                <div style="font-size:0.74rem; color:var(--text-muted);">
                                    <?= $in['recency_days'] !== null ? ((int) $in['recency_days'] . ' hari pasif') : 'Belum pernah order' ?> &bull; <?= esc($in['email']) ?>
                                </div>
                            </div>
                            <form action="<?= site_url('owner/otomatisasi/winback/' . (int) $in['id']) ?>" method="post" style="margin:0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn-crm btn-crm-primary btn-crm-sm">Kirim WINBACK15</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="crm-card">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Riwayat Pengiriman &amp; Kotak Keluar Email</h2>
            <p style="margin:0.2rem 0 0; font-size:0.82rem; color:var(--text-muted);">Catatan email otomatis ulang tahun, promo win-back, pengingat pembayaran, dan notifikasi komplain.</p>
        </div>
        <div class="chip-row">
            <a href="<?= site_url('owner/otomatisasi') ?>" class="chip <?= empty($triggerFilter) ? 'active' : '' ?>">Semua</a>
            <?php foreach (['birthday' => 'Ulang Tahun', 'inactive_30d' => 'Win-Back', 'payment_reminder' => 'Tagihan', 'complaint_alert' => 'Komplain'] as $tk => $tl): ?>
                <a href="<?= site_url('owner/otomatisasi?trigger=' . $tk) ?>" class="chip <?= $triggerFilter === $tk ? 'active' : '' ?>"><?= esc($tl) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Jenis Otomatisasi</th>
                    <th>Penerima</th>
                    <th>Subjek</th>
                    <th>Status</th>
                    <th style="text-align:right;">Pratinjau</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($emailLogs)): ?>
                    <tr><td colspan="6" style="text-align:center; padding:2rem; color:var(--text-muted);">Belum ada riwayat email keluar yang tercatat.</td></tr>
                <?php else: ?>
                    <?php foreach ($emailLogs as $el):
                        $stBadge = $el['status'] === 'sent' ? 'success' : ($el['status'] === 'failed' ? 'danger' : 'info');
                        $stLabel = $el['status'] === 'sent' ? 'Terkirim SMTP' : ($el['status'] === 'failed' ? 'Gagal SMTP' : 'Tercatat Sistem');
                    ?>
                        <tr>
                            <td style="white-space:nowrap; font-size:0.8rem; color:var(--text-muted);"><?= esc(indo_date($el['created_at'] ?? null, true)) ?></td>
                            <td><span class="crm-badge secondary"><?= esc($triggerLabels[$el['trigger_type']] ?? $el['trigger_type']) ?></span></td>
                            <td style="font-size:0.82rem;">
                                <strong><?= esc($el['customer_name'] ?? $el['recipient_email']) ?></strong>
                                <div style="color:var(--text-muted); font-size:0.75rem;"><?= esc($el['recipient_email']) ?></div>
                            </td>
                            <td style="font-size:0.84rem;"><?= esc($el['subject']) ?></td>
                            <td><span class="crm-badge <?= esc($stBadge) ?>"><?= esc($stLabel) ?></span></td>
                            <td style="text-align:right;">
                                <button type="button"
                                        class="btn-crm btn-crm-outline btn-crm-sm"
                                        data-email-preview='<?= esc(json_encode([
                                            'subject'   => $el['subject'],
                                            'recipient' => $el['recipient_email'],
                                            'body_html' => $el['body_html'],
                                        ], JSON_UNESCAPED_UNICODE)) ?>'
                                        onclick="openEmailPreviewDialog(this)">
                                    Lihat Isi
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<dialog id="emailPreviewDialog" class="crm-dialog" closedby="any" style="width:min(640px, calc(100vw - 2rem));">
    <div class="dialog-head">
        <h2 id="ep_subject">Pratinjau Email</h2>
        <button type="button" class="btn-crm btn-crm-outline btn-crm-sm" onclick="closeCrmDialog('emailPreviewDialog')">&times;</button>
    </div>
    <div class="dialog-body">
        <div style="font-size:0.8rem; color:var(--text-muted); margin-bottom:0.75rem;">Kepada: <strong id="ep_recipient"></strong></div>
        <div id="ep_body" style="border:1px solid var(--border-color); border-radius:10px; padding:0.75rem; background:#ffffff; color:#0f172a;"></div>
    </div>
    <div class="dialog-foot">
        <button type="button" class="btn-crm btn-crm-outline" onclick="closeCrmDialog('emailPreviewDialog')">Tutup</button>
    </div>
</dialog>

<script>
function openEmailPreviewDialog(btn) {
    var d = JSON.parse(btn.getAttribute('data-email-preview') || '{}');
    document.getElementById('ep_subject').textContent = d.subject || 'Pratinjau Email';
    document.getElementById('ep_recipient').textContent = d.recipient || '-';
    document.getElementById('ep_body').innerHTML = d.body_html || '';
    openCrmDialog('emailPreviewDialog');
}
</script>
<?= $this->endSection() ?>
