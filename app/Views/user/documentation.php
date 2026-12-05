<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<section class="crm-card" style="margin-bottom:1.25rem;">
    <div class="crm-card-header">
        <div>
            <h2 class="crm-card-title">Alamat &amp; Lokasi Outlet <?= esc($store['store_name']) ?></h2>
            <small style="color:var(--text-muted);">Dokumentasi Nyata UMKM — Pemilik: <?= esc($store['owner_name']) ?></small>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="<?= esc($store['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn-crm btn-crm-primary btn-crm-sm">
                <i class="mdi mdi-map-marker-outline"></i> Lihat di Google Maps
            </a>
            <a href="https://wa.me/62<?= esc(ltrim(preg_replace('/\D+/', '', $store['contact_whatsapp']), '0')) ?>" target="_blank" rel="noopener noreferrer" class="btn-crm btn-crm-success btn-crm-sm">
                <i class="mdi mdi-whatsapp"></i> Chat Outlet
            </a>
        </div>
    </div>

    <div
        class="photo-reveal"
        tabindex="0"
        role="button"
        data-full-src="<?= base_url('assets/images/docs/outlet-spanduk.jpg') ?>"
        data-caption="Outlet <?= esc($store['store_name']) ?> — <?= esc($store['address']) ?>"
        aria-label="Lihat foto penuh outlet"
    >
        <img src="<?= base_url('assets/images/docs/outlet-spanduk.jpg') ?>" alt="Outlet Seblak Nyemil Nyempil Hessa Air Genting" class="photo-reveal__cover">
        <img src="<?= base_url('assets/images/docs/outlet-spanduk.jpg') ?>" alt="" aria-hidden="true" class="photo-reveal__full">
        <span class="photo-reveal__hint"><i class="mdi mdi-magnify-plus-outline"></i> Klik untuk perbesar</span>
    </div>

    <div style="margin-top:1rem; display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
        <div>
            <h3 style="margin:0 0 0.25rem; font-size:1.05rem;">Lokasi Outlet <?= esc($store['store_name']) ?></h3>
            <p style="margin:0; color:var(--text-muted);"><?= esc($store['address']) ?></p>
            <p style="margin:0.3rem 0 0; font-size:0.86rem;">
                <strong>Jam Buka:</strong> <?= esc($store['operating_hours']) ?> &bull;
                <strong>WhatsApp:</strong> <?= esc($store['contact_whatsapp']) ?> / <?= esc($store['contact_whatsapp_2']) ?>
            </p>
        </div>
    </div>
</section>

<section class="crm-card" style="margin-bottom:1.25rem;">
    <h2 class="crm-card-title" style="margin-bottom:0.9rem;">Dokumentasi Survei Lapangan Bersama Owner</h2>
    <div class="split-2">
        <figure style="margin:0;">
            <div
                class="photo-reveal"
                tabindex="0"
                role="button"
                data-full-src="<?= base_url('assets/images/docs/bersama-owner.jpg') ?>"
                data-caption="Foto Dokumentasi Bersama Owner UMKM Seblak Nyemil Nyempil (Ibu <?= esc($store['owner_name']) ?>)"
                aria-label="Lihat foto penuh bersama owner"
            >
                <img src="<?= base_url('assets/images/docs/bersama-owner.jpg') ?>" alt="Foto Dokumentasi Bersama Owner Novia Ariyandini" class="photo-reveal__cover">
                <img src="<?= base_url('assets/images/docs/bersama-owner.jpg') ?>" alt="" aria-hidden="true" class="photo-reveal__full">
                <span class="photo-reveal__hint"><i class="mdi mdi-magnify-plus-outline"></i> Foto Penuh</span>
            </div>
            <figcaption style="margin-top:0.5rem; font-size:0.86rem; color:var(--text-muted);">
                Kunjungan survei lapangan bersama Owner UMKM Seblak Nyemil Nyempil (Ibu <?= esc($store['owner_name']) ?>).
            </figcaption>
        </figure>

        <figure style="margin:0;">
            <div
                class="photo-reveal"
                tabindex="0"
                role="button"
                data-full-src="<?= base_url('assets/images/docs/suasana-outlet.jpg') ?>"
                data-caption="Suasana Pelayanan Pelanggan Seblak Prasmanan di Hessa Air Genting"
                aria-label="Lihat foto penuh suasana outlet"
            >
                <img src="<?= base_url('assets/images/docs/suasana-outlet.jpg') ?>" alt="Suasana Pelayanan Pelanggan Seblak Prasmanan" class="photo-reveal__cover">
                <img src="<?= base_url('assets/images/docs/suasana-outlet.jpg') ?>" alt="" aria-hidden="true" class="photo-reveal__full">
                <span class="photo-reveal__hint"><i class="mdi mdi-magnify-plus-outline"></i> Foto Penuh</span>
            </div>
            <figcaption style="margin-top:0.5rem; font-size:0.86rem; color:var(--text-muted);">
                Aktivitas pelanggan memilih topping seblak prasmanan dan area makan di outlet Hessa Air Genting.
            </figcaption>
        </figure>
    </div>
</section>

<section class="crm-card">
    <h2 class="crm-card-title" style="margin-bottom:0.9rem;">Galeri Foto Produk Asli UMKM</h2>
    <div class="product-grid">
        <?php foreach ($products as $p): $imgUrl = base_url($p['image_path']); ?>
            <article class="product-card">
                <div
                    class="photo-reveal photo-reveal--card"
                    tabindex="0"
                    role="button"
                    data-full-src="<?= esc($imgUrl) ?>"
                    data-caption="<?= esc($p['name']) ?> — <?= rupiah($p['price']) ?>"
                    aria-label="Lihat foto penuh <?= esc($p['name']) ?>"
                >
                    <img src="<?= esc($imgUrl) ?>" alt="<?= esc($p['name']) ?>" class="photo-reveal__cover" loading="lazy">
                    <img src="<?= esc($imgUrl) ?>" alt="" aria-hidden="true" class="photo-reveal__full" loading="lazy">
                </div>
                <div class="product-body">
                    <h3 class="product-title"><?= esc($p['name']) ?></h3>
                    <strong style="color:var(--brand);"><?= rupiah($p['price']) ?></strong>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?= $this->endSection() ?>
