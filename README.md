# Sistem CRM Berbasis Web — UMKM Seblak Nyemil Nyempil

Aplikasi **Customer Relationship Management (CRM)** berbasis web menggunakan **CodeIgniter 4.7.5** dan **MySQL** untuk UMKM **Seblak Nyemil Nyempil** (Jalan Hessa Air Genting, Kebun Kelapa Dusun IV, Kab. Asahan, Sumatera Utara).

## Akun Demo & Segmen RFM

| Peran | Username | Password | Keterangan |
|---|---|---|---|
| **Owner** | `owner` | `owner123` | Novia Ariyandini — Dashboard Analitik (8 KPI + 2 Grafik), RFM, Promo, Target, Laporan |
| **Admin** | `admin` | `admin123` | Operasional Harian, Verifikasi Pesanan & Kurir Lokal, Kasir Langsung, Stok |
| **User (Champions)** | `gitsa` | `user123` | Gitsa Laras Tika — Punya 1 pesanan berstatus `Sedang Diantar` siap uji tombol **"Pesanan Diterima"** |
| **User (Loyal)** | `rafi` | `user123` | Rafi Hidayat — Akses promo segmen `LOYAL10` |
| **User (Potential)** | `sari` | `user123` | Sari Dewi — Akses promo segmen `POTEN5K` |
| **User (At Risk)** | `nadia` | `user123` | Nadia Khairani — Akses promo `WINBACK15` |
| **User (Lost)** | `wulan` | `user123` | Wulan Safitri — Segmen Lost / Hibernating |

---

## Cara Menjalankan di Laragon (Windows)

1. Salin folder `seblak-crm` ke `C:\laragon\www\seblak-crm`.
2. Pastikan **PHP 8.2+** aktif di Laragon dan ekstensi **`intl`** sudah aktif (`Menu Laragon -> PHP -> Extensions -> intl`).
3. Jalankan **Start All** di Laragon (Apache + MySQL).
4. Buat database `db_seblak_crm` melalui phpMyAdmin/HeidiSQL, lalu pilih salah satu:
   - **Cara A (Impor SQL):** Impor file `database/seblak_crm.sql` langsung ke `db_seblak_crm`.
   - **Cara B (Spark CLI):** Buka Terminal Laragon di folder `seblak-crm` dan jalankan:
     ```bash
     php spark migrate:refresh
     php spark db:seed SeblakCrmSeeder
     ```
5. Buka di browser melalui `http://seblak-crm.test` (pretty URL Laragon) atau jalankan `php spark serve --port=8080` lalu buka `http://localhost:8080`.

---

## Cara Deploy ke Hosting Gratis (DOM Cloud / Alwaysdata)

CodeIgniter 4 membutuhkan **PHP 8.2+** dengan ekstensi **`intl`** aktif. Disarankan memakai **DOM Cloud** (`domcloud.co`) atau **Alwaysdata** (`alwaysdata.com`).

1. Upload seluruh isi folder `seblak-crm` ke direktori web hosting.
2. Arahkan **Document Root / Web Root** ke subfolder **`public/`**.
3. Pastikan folder `writable/` dan `public/uploads/` memiliki izin tulis (`775`).
4. Buat database MySQL di panel hosting, impor `database/seblak_crm.sql` via phpMyAdmin.
5. Sesuaikan file `.env`:
   ```env
   CI_ENVIRONMENT = production
   app.baseURL = 'https://subdomain-anda.domcloud.dev/'
   database.default.hostname = localhost
   database.default.database = nama_db_hosting
   database.default.username = user_db_hosting
   database.default.password = password_db_hosting
   ```

---

## Panduan Presentasi 3 Pilar CRM
1. **Operasional CRM:** Katalog mandiri dengan foto produk asli, kustomisasi Seblak (Level 1–5 & Berkuah/Nyemek), kalkulasi subtotal otomatis di keranjang, kasir langsung Admin, serta pelacakan status pesanan.
2. **Analitikal CRM (Metode RFM):** Perhitungan skor *Recency*, *Frequency*, dan *Monetary* secara dinamis hanya dari transaksi berstatus `Selesai` (`completed`), membagi pelanggan ke 5 segmen (*Champions*, *Loyal*, *Potential*, *At Risk*, *Lost*), serta menampilkan 8 KPI dan 2 grafik di Dashboard Owner.
3. **Kolaboratif CRM:** Integrasi layanan pengantaran lokal (*Kurir Hemat Hessa* / *Kurir Lokal Express*) dengan konfirmasi **Pesanan Diterima** oleh pelanggan, promo voucher tersegmentasi, halaman **Dokumentasi UMKM** dengan tautan **Google Maps**, dan kontak **WhatsApp** outlet.
