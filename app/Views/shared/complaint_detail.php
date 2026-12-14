<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
$stMeta   = $statusMeta[$ticket['status']] ?? ['label' => $ticket['status'], 'badge' => 'secondary'];
$prMeta   = $priorities[$ticket['priority']] ?? ['label' => $ticket['priority'], 'badge' => 'info'];
$isStaff  = $baseRoute !== 'user';
?>
<div style="margin-bottom:1rem; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
    <a href="<?= site_url($baseRoute . '/komplain') ?>" class="btn-crm btn-crm-outline btn-crm-sm">
        <i class="mdi mdi-arrow-left"></i> Kembali ke Daftar Tiket
    </a>
    <div style="display:flex; gap:0.45rem; flex-wrap:wrap;">
        <span class="crm-badge info"><?= esc($channels[$ticket['channel']] ?? $ticket['channel']) ?></span>
        <span class="crm-badge <?= esc($prMeta['badge']) ?>">Prioritas: <?= esc($prMeta['label']) ?></span>
        <span class="crm-badge <?= esc($stMeta['badge']) ?>">Status: <?= esc($stMeta['label']) ?></span>
    </div>
</div>

<div class="split-2" style="align-items:start;">
    <!-- Thread Percakapan Tiket -->
    <section class="crm-card">
        <div class="crm-card-header">
            <div>
                <h2 class="crm-card-title"><?= esc($ticket['ticket_code']) ?> — <?= esc($ticket['subject']) ?></h2>
                <div style="font-size:0.8rem; color:var(--text-muted); margin-top:2px;">
                    Pelanggan: <strong><?= esc($ticket['customer_name'] ?? 'Pelanggan') ?></strong>
                    <?php if (! empty($ticket['invoice_code'])): ?>
                        &bull; Terkait Faktur <strong><?= esc($ticket['invoice_code']) ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Deskripsi Awal -->
        <div style="padding:0.9rem 1rem; border-radius:12px; border:1px solid var(--border-color); background:var(--bg-subtle); margin-bottom:1rem;">
            <div style="display:flex; justify-content:space-between; font-size:0.76rem; color:var(--text-muted); margin-bottom:0.4rem;">
                <span><strong><?= esc($ticket['customer_name'] ?? 'Pelanggan') ?></strong> &bull; Kategori: <?= esc($ticket['category']) ?></span>
                <span><?= esc(indo_date($ticket['created_at'], true)) ?></span>
            </div>
            <div style="font-size:0.88rem; white-space:pre-line;"><?= esc($ticket['description']) ?></div>
            <?php if (! empty($ticket['attachment_path'])): ?>
                <div style="margin-top:0.65rem;">
                    <button type="button"
                            class="photo-reveal btn-crm btn-crm-outline btn-crm-sm"
                            data-full-src="<?= esc(base_url($ticket['attachment_path'])) ?>"
                            data-caption="Lampiran <?= esc($ticket['ticket_code']) ?>">
                        <i class="mdi mdi-image-outline"></i> Lihat Foto Lampiran
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Balasan -->
        <div style="display:grid; gap:0.65rem; margin-bottom:1rem; max-height:380px; overflow-y:auto;">
            <?php if (empty($replies)): ?>
                <div style="font-size:0.82rem; color:var(--text-muted); text-align:center; padding:0.85rem;">Belum ada balasan lanjutan pada tiket ini.</div>
            <?php else: ?>
                <?php foreach ($replies as $r):
                    $fromCustomer = ($r['sender_role'] ?? 'customer') === 'customer';
                ?>
                    <div style="padding:0.8rem 0.95rem; border-radius:10px; border:1px solid var(--border-color); background:<?= $fromCustomer ? 'var(--bg-subtle)' : 'var(--brand-soft)' ?>; font-size:0.84rem;">
                        <div style="display:flex; justify-content:space-between; gap:0.5rem; font-size:0.75rem; color:var(--text-muted); margin-bottom:0.3rem;">
                            <strong><?= esc($r['sender_name'] ?? ucfirst($r['sender_role'])) ?> (<?= esc(strtoupper($r['sender_role'])) ?> • <?= esc(strtoupper($r['channel'])) ?>)</strong>
                            <span><?= esc(indo_date($r['created_at'] ?? null, true)) ?></span>
                        </div>
                        <div style="white-space:pre-line;"><?= esc($r['message']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Form Kirim Balasan -->
        <form action="<?= site_url($baseRoute . '/komplain/balas/' . (int) $ticket['id']) ?>" method="post" class="form-grid" style="padding-top:0.85rem; border-top:1px solid var(--border-color);">
            <?= csrf_field() ?>
            <div>
                <label class="crm-label">Kirim Balasan</label>
                <textarea name="message" rows="3" required placeholder="Tulis tanggapan atau solusi untuk tiket ini..." class="crm-textarea"></textarea>
            </div>
            <?php if ($isStaff): ?>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                    <div>
                        <label class="crm-label">Saluran Balasan</label>
                        <select name="channel" class="crm-select">
                            <?php foreach ($channels as $ck => $cl): ?>
                                <option value="<?= esc($ck) ?>" <?= ($ticket['channel'] ?? 'web') === $ck ? 'selected' : '' ?>><?= esc($cl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="crm-label">Ubah Status Sekaligus</label>
                        <select name="next_status" class="crm-select">
                            <option value="">Otomatis (Diproses)</option>
                            <?php foreach ($statusMeta as $sk => $sm): ?>
                                <option value="<?= esc($sk) ?>"><?= esc($sm['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            <?php endif; ?>
            <div>
                <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-send"></i> Kirim Balasan</button>
            </div>
        </form>
    </section>

    <!-- Panel Informasi / Kontrol Staff -->
    <div style="display:grid; gap:1.15rem;">
        <section class="crm-card">
            <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Ringkasan Tiket &amp; Pelanggan</h2>
            <div style="font-size:0.86rem; display:grid; gap:0.35rem;">
                <div><strong>Pelanggan:</strong> <?= esc($ticket['customer_name'] ?? '-') ?></div>
                <div><strong>Email / HP:</strong> <?= esc($ticket['customer_email'] ?? '-') ?> / <?= esc($ticket['customer_phone'] ?? '-') ?></div>
                <div><strong>Kategori Member:</strong> <?= esc($ticket['customer_category'] ?? 'Baru') ?></div>
                <div><strong>Faktur Terkait:</strong> <?= esc($ticket['invoice_code'] ?: 'Tidak ada') ?></div>
                <div><strong>Penanggung Jawab:</strong> <?= esc($ticket['assigned_name'] ?? 'Belum ditugaskan') ?></div>
                <?php if (! empty($ticket['resolved_at'])): ?>
                    <div><strong>Diselesaikan Pada:</strong> <?= esc(indo_date($ticket['resolved_at'], true)) ?></div>
                <?php endif; ?>
            </div>
            <?php if ($isStaff): ?>
                <div style="margin-top:0.85rem;">
                    <a href="<?= site_url($baseRoute . '/pelanggan/' . (int) $ticket['user_id']) ?>" class="btn-crm btn-crm-outline btn-crm-sm">
                        <i class="mdi mdi-account-box-outline"></i> Buka Profil 360° Pelanggan
                    </a>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($isStaff): ?>
            <section class="crm-card">
                <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Kelola Status &amp; Penugasan</h2>
                <form action="<?= site_url($baseRoute . '/komplain/status/' . (int) $ticket['id']) ?>" method="post" class="form-grid">
                    <?= csrf_field() ?>
                    <div>
                        <label class="crm-label">Status Tiket</label>
                        <select name="status" class="crm-select">
                            <?php foreach ($statusMeta as $sk => $sm): ?>
                                <option value="<?= esc($sk) ?>" <?= ($ticket['status'] ?? '') === $sk ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="crm-label">Prioritas</label>
                        <select name="priority" class="crm-select">
                            <?php foreach ($priorities as $pk => $pm): ?>
                                <option value="<?= esc($pk) ?>" <?= ($ticket['priority'] ?? 'normal') === $pk ? 'selected' : '' ?>><?= esc($pm['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="crm-label">Tugaskan ke Petugas</label>
                        <select name="assigned_to" class="crm-select">
                            <option value="">-- Biarkan / Saat Ini --</option>
                            <?php foreach ($staffList as $stf): ?>
                                <option value="<?= (int) $stf['id'] ?>" <?= (int) ($ticket['assigned_to'] ?? 0) === (int) $stf['id'] ? 'selected' : '' ?>>
                                    <?= esc($stf['name']) ?> (<?= esc(role_label($stf['role'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn-crm btn-crm-primary">Simpan Status Tiket</button>
                    </div>
                </form>
            </section>

            <?php if (! empty($peerTickets)): ?>
                <section class="crm-card">
                    <h2 class="crm-card-title" style="margin-bottom:0.5rem;">Gabungkan Tiket Pelanggan yang Sama</h2>
                    <p style="font-size:0.8rem; color:var(--text-muted); margin:0 0 0.75rem;">
                        Pelanggan ini juga memiliki tiket lain dari saluran berbeda. Anda dapat menggabungkan tiket ini ke salah satu tiket aktif agar seluruh riwayat menyatu.
                    </p>
                    <form action="<?= site_url($baseRoute . '/komplain/gabung/' . (int) $ticket['id']) ?>" method="post" class="form-grid">
                        <?= csrf_field() ?>
                        <div>
                            <select name="target_complaint_id" required class="crm-select">
                                <?php foreach ($peerTickets as $pt): ?>
                                    <option value="<?= (int) $pt['id'] ?>">
                                        <?= esc($pt['ticket_code']) ?> [<?= esc(strtoupper($pt['channel'])) ?>] - <?= esc($pt['subject']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="btn-crm btn-crm-outline btn-crm-sm" onclick="return confirm('Gabungkan isi tiket ini ke tiket tujuan tersebut?');">
                                <i class="mdi mdi-call-merge"></i> Gabungkan Tiket
                            </button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
