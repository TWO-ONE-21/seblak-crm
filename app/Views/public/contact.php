<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="crm-card" style="margin-bottom:1.25rem; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
    <div>
        <span class="crm-badge info" style="margin-bottom:0.4rem;"><i class="mdi mdi-forum-outline"></i> Pusat Layanan Pelanggan Terpadu</span>
        <h2 style="margin:0 0 0.25rem; font-size:1.25rem;">Hubungi <?= esc($store['store_name']) ?></h2>
        <p style="margin:0; font-size:0.85rem; color:var(--text-muted);">
            Pesan dari formulir website, Live Chat, WhatsApp, Instagram, maupun Email akan langsung diterima dalam satu sistem layanan CS kami.
        </p>
    </div>
    <button type="button" onclick="if(window.openCrmLiveChat){window.openCrmLiveChat();}" class="btn-crm btn-crm-primary">
        <i class="mdi mdi-chat-processing-outline"></i> Mulai Live Chat
    </button>
</div>

<div class="split-2" style="align-items:start;">
    <!-- Form Kontak Website -->
    <section class="crm-card">
        <h2 class="crm-card-title" style="margin-bottom:0.85rem;">Kirim Pesan via Form Kontak Web</h2>
        <form action="<?= site_url('kontak/kirim') ?>" method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="channel" value="contact_form">
            <div>
                <label class="crm-label">Nama Lengkap</label>
                <input type="text" name="sender_name" value="<?= esc(old('sender_name', session('user_name') ?? '')) ?>" required placeholder="Nama Anda" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Email atau No. WhatsApp</label>
                <input type="text" name="sender_contact" value="<?= esc(old('sender_contact', session('user_email') ?? '')) ?>" required placeholder="email@contoh.com atau 08xxxxxxxxxx" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Topik Pesan</label>
                <input type="text" name="subject" value="<?= esc(old('subject')) ?>" placeholder="Misal: Pesan catering seblak / Pertanyaan menu / Masukan" class="crm-input">
            </div>
            <div>
                <label class="crm-label">Isi Pesan</label>
                <textarea name="message" rows="4" required placeholder="Tulis pertanyaan atau keperluan Anda di sini..." class="crm-textarea"><?= esc(old('message')) ?></textarea>
            </div>
            <div>
                <button type="submit" class="btn-crm btn-crm-primary"><i class="mdi mdi-send"></i> Kirim Pesan ke Tim CS</button>
            </div>
        </form>
    </section>

    <!-- Saluran Resmi -->
    <div style="display:grid; gap:1rem;">
        <section class="crm-card">
            <h2 class="crm-card-title" style="margin-bottom:0.75rem;">Saluran Digital Resmi Outlet</h2>
            <div style="display:grid; gap:0.75rem; font-size:0.86rem;">
                <a href="<?= esc(wa_link($store['contact_whatsapp'] ?? '', 'Halo Seblak Nyemil Nyempil, saya ingin bertanya seputar menu/pesanan.')) ?>"
                   target="_blank" rel="noopener noreferrer"
                   style="display:flex; align-items:center; justify-content:space-between; padding:0.75rem 0.9rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle); color:var(--text-main); text-decoration:none;">
                    <div>
                        <strong><i class="mdi mdi-whatsapp" style="color:var(--success);"></i> WhatsApp Resmi</strong>
                        <div style="color:var(--text-muted); font-size:0.8rem;"><?= esc($store['contact_whatsapp'] ?? '-') ?></div>
                    </div>
                    <span class="crm-badge success">Chat WA</span>
                </a>

                <div style="display:flex; align-items:center; justify-content:space-between; padding:0.75rem 0.9rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle);">
                    <div>
                        <strong><i class="mdi mdi-instagram" style="color:var(--warning);"></i> Instagram</strong>
                        <div style="color:var(--text-muted); font-size:0.8rem;"><?= esc($store['contact_instagram'] ?? '@seblak.nyemilnyempil') ?></div>
                    </div>
                    <span class="crm-badge warning">DM Aktif</span>
                </div>

                <div style="display:flex; align-items:center; justify-content:space-between; padding:0.75rem 0.9rem; border-radius:10px; border:1px solid var(--border-color); background:var(--bg-subtle);">
                    <div>
                        <strong><i class="mdi mdi-email-outline" style="color:var(--brand);"></i> Email Resmi</strong>
                        <div style="color:var(--text-muted); font-size:0.8rem;"><?= esc($store['contact_email'] ?? 'halo@seblaknyempil.id') ?></div>
                    </div>
                    <span class="crm-badge primary">Terintegrasi</span>
                </div>
            </div>
        </section>

        <section class="crm-card">
            <h2 class="crm-card-title" style="margin-bottom:0.5rem;">Lokasi &amp; Jam Operasional</h2>
            <p style="margin:0.2rem 0; font-size:0.85rem;"><strong>Alamat:</strong> <?= esc($store['address'] ?? '-') ?></p>
            <p style="margin:0.2rem 0 0.75rem; font-size:0.85rem;"><strong>Jam Buka:</strong> <?= esc($store['operating_hours'] ?? '-') ?></p>
            <?php if (! empty($store['maps_url'])): ?>
                <a href="<?= esc($store['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn-crm btn-crm-outline btn-crm-sm">
                    <i class="mdi mdi-map-marker-outline"></i> Buka di Google Maps
                </a>
            <?php endif; ?>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
