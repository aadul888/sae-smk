# Sistem Aplikasi Edukasi (SAE)

Platform Sistem Informasi & Administrasi Digital Sekolah terintegrasi Dapodik Kemendikbudristek, Presensi RFID, dan Sistem Pembaruan Otomatis.

---

## 🚀 Fitur Utama

- **Instalasi Otomatis (Web Wizard):** Konfigurasi `.env`, migrasi database, dan akun admin instan via browser (`/install`).
- **Sinkronisasi Dapodik:** Tarik dan sinkronisasi data Sekolah, GTK, Rombongan Belajar, dan Peserta Didik dengan skema UUID Dapodik murni.
- **Manajemen Akun Otomatis:** Pembuatan akun peserta didik instan (Username & Password: NISN).
- **Pembaruan Sistem Otomatis (Update Center):** Deteksi commit remote GitHub, eksekusi migrasi database, sinkronisasi file kode, dan flush cache sekali klik.
- **Multi-Role Dashboard:** Akses terpisah untuk Administrator, Guru, Tendik, dan Peserta Didik.
- **Modern Responsive UI:** Dukungan mode Gelap / Terang (Dark/Light Mode), SweetAlert2 interaktif, dan navigasi mobile.

---

## 📋 Persyaratan Sistem

- PHP `>= 8.3` (Laravel 13)
- Ekstensi PHP wajib: `pdo_mysql`, `zip`, `gd` (ekstensi lain sudah menyatu di PHP 8.3)
- MySQL `>= 8.0` atau MariaDB `>= 10.4`
- Composer `>= 2.2`
- Git (opsional, direkomendasikan untuk fitur Update Center)

---

## 📚 Dokumentasi Pengembangan

Dokumentasi pengembangan lengkap (arsitektur, standar UI, konvensi kode, RBAC,
panduan modul, upgrade server) berada di folder **`.agents/docs/`** — folder ini
**sengaja tidak masuk repositori** agar repo tetap bersih (hanya `README.md` ini
yang berupa markdown).

| Dokumen di `.agents/docs/` | Isi |
|---|---|
| `README.md` | Indeks dokumentasi — mulai dari sini |
| `ARSITEKTUR_LENGKAP.md` | Arsitektur sistem menyeluruh dari hulu ke hilir |
| `UPGRADE_SERVER_AAPANEL.md` | Panduan upgrade server aaPanel (PHP 8.3, composer, migrasi, rollback) |
| `UI_DESIGN_STANDARDS.md` | **Wajib dibaca** sebelum mengubah antarmuka: design token, komponen, konsistensi |
| `PANDUAN_PEMBUATAN_MODUL_DAN_FITUR.md` | Alur baku menambah modul/fitur baru |
| `code-style-guide.md` | Konvensi penulisan kode |
| `PROJECT_STRUCTURE.md` | Peta struktur folder & arsitektur |
| `MODULE_DEPENDENCIES.md` | Ketergantungan antar modul |
| `HAK_AKSES.md` | Cara kerja RBAC, hak akses, sidebar |
| `WORKLOG.md` | Riwayat keputusan teknis & hasil tes |

> **Catatan AI Agent:** petunjuk kerja + peta dokumen ada di `.agents/AGENTS.md`,
> cheat sheet modul di `.agents/skills/SKILL.md`.

### Ringkasan Standar UI

Seluruh tampilan memakai **design token** dari `public/css/tokens.css` dan **komponen Blade** dari `resources/views/components/sae/`.

```blade
{{-- Jangan menulis nilai mentah seperti style="border-radius: 10px" --}}
<x-sae.page-header title="Data Siswa" subtitle="Daftar peserta didik" icon="fas fa-users">
    <x-slot:actions>
        <x-sae.button variant="primary" icon="fas fa-plus">Tambah</x-sae.button>
    </x-slot:actions>
</x-sae.page-header>

<x-sae.card title="Ringkasan">
    <div class="sae-stat-grid">
        <x-sae.stat :value="42" label="Total" icon="fas fa-users" />
    </div>
</x-sae.card>
```

Urutan pemuatan CSS wajib: `tokens.css` → `components.css` → `sae.css` → CSS modul.
Dijaga otomatis oleh `DesignConsistencyTest`.

> **Penting saat menjalankan test:** jalankan `php artisan config:clear` lebih dulu.
> `config:cache` mem-bake nilai `.env` sehingga mengalahkan `CACHE_DRIVER=array` pada
> `phpunit.xml` dan menyebabkan kegagalan test palsu.

---

## 🛠️ Instalasi (Fresh Install)

> **⚠️ DocumentRoot wajib ke `public/`.** Entry point Laravel ada di folder `public/`.
> Jangan buka root proyek langsung ke internet. Di nginx proteksi wajib lewat server
> block (lihat **Hardening Nginx**). Root `.htaccess` hanya berlaku di Apache/LiteSpeed.

> **Urutan penting:** buat `.env` + `APP_KEY` **sebelum** membuka browser. Tanpa
> `APP_KEY`, Laravel membalas **HTTP 500** (termasuk pada halaman `/install`).

---

### Skenario Utama: VPS dengan aaPanel

#### 1. Prasyarat (App Store aaPanel)

- **PHP 8.3** — pasang ekstensi: `pdo_mysql`, `zip`, `gd`.
- **MySQL 8.0+** atau **MariaDB 10.4+** (App Store > MySQL/Database).
- **Nginx** (WebEngine situs = Nginx).
- **Composer** (App Store > *Composer Installer*, atau pakai `composer.phar`).

> **PHP CLI:** pastikan versi default CLI = 8.3. Cek: `php -v`. Bila masih versi lain,
> set lewat aaPanel > App Store > PHP 8.3 > *Set as CLI default*, atau jalankan
> perintah dengan `php83` bila tersedia.

#### 2. Buat Situs & Database

1. **Website > Add Site:** domain (`sae.smakpal.sch.id`), PHP `8.3`, MySQL: buat
   database + user baru (catat nama DB, user, password).
2. **Website > <domain> > Site Directory:** ubah **Running directory** dari `/`
   menjadi **`/public`** → Save.
3. **Website > <domain> > URL Rewrite:** pilih preset **Laravel 5** → Save.
4. **Website > <domain> > Web Server:** pastikan **WebEngine = Nginx**.

#### 3. Kloning Kode & Siapkan `.env` (Terminal aaPanel)

```bash
cd /www/wwwroot/sae.smakpal.sch.id
git clone https://github.com/aadul888/sae-smk.git .
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate

# Beri kepemilikan ke user web server agar wizard bisa menulis .env & migrasi
chown -R www:www /www/wwwroot/sae.smakpal.sch.id
chmod -R 775 storage bootstrap/cache
```

> Jangan jalankan `deploy.sh` di sini. Migrasi dijalankan oleh web wizard setelah
> database dikonfigurasi dari browser; `deploy.sh` butuh `.env` yang sudah berisi
> kredensial DB (lihat **Pembaruan Sistem**).

#### 4. Selesaikan via Web Wizard

Buka `https://domain-anda.sch.id` di browser → otomatis masuk `/install` → isi host,
nama database, user, password MySQL → **Mulai Instalasi & Migrasi** → selesai, login.

Setelah berhasil, jalankan `./deploy.sh` untuk merapikan izin berkas & cache (opsional,
aman diulang):

```bash
cd /www/wwwroot/sae.smakpal.sch.id && chmod +x deploy.sh && ./deploy.sh
```

> **PENTING (keamanan berkas unggahan):** admin menu **Website > <domain>** ubah juga
> PHP handler agar hanya `/index.php` yang dieksekusi. Lihat
> **aaPanel: Menutup Eksekusi PHP di Folder Unggahan**.

---

### Skenario Lain: CyberPanel / cPanel / DirectAdmin / Hostinger / VPS Nginx polos

Prinsipnya identik dengan aaPanel — hanya **lokasi menu** yang berbeda:

| Hal yang wajib sama | Keterangan |
|---|---|
| DocumentRoot → `public/` | Set di panel (CyberPanel: *vHost Conf*; cPanel addon domain: Document Root; DirectAdmin: *Domain Setup*) |
| URL Rewrite Laravel | `try_files $uri $uri/ /index.php?$query_string;` (nginx) atau `.htaccess` (Apache/LiteSpeed) |
| PHP `>= 8.3` + `pdo_mysql`, `zip`, `gd` | via panel *Select PHP Version* / *MultiPHP* |
| `.env` + `APP_KEY` sebelum akses browser | `cp .env.example .env && php artisan key:generate` |
| Kepemilikan folder ke user web server | `chown -R www-data:www-data .` (Debian/Ubuntu) — cPanel: user akun hosting |

- **VPS nginx polos (Ubuntu/Debian):** pakai template `nginx.conf` di repo:
  ```bash
  cp nginx.conf /etc/nginx/conf.d/sae.conf   # sesuaikan server_name & fastcgi_pass
  nginx -t && systemctl reload nginx
  ```
- **Shared hosting cPanel tanpa SSH:** upload/clone ke `public_html`, arahkan Document
  Root ke `public_html/public`, lalu jalankan Composer via menu *PHP Composer* panel,
  atau unggah `vendor/` dari instalasi lokal.
- **Pengembangan / CLI lokal (Windows/Laragon):** lihat **Instalasi CLI (Pengembang)**.

---

## 🔒 Hardening Nginx (keamanan berkas unggahan)

Berkas unggahan pengguna disimpan di `storage/app/public/` (dibuka lewat symlink
`public/storage`) dan sebagian di `public/uploads/`. Aplikasi sudah menolak ekstensi
berbahaya dan meng-encode ulang gambar, tetapi **server harus jadi lapis kedua**:

1. **PHP hanya boleh dijalankan untuk `/index.php`.** Bila `location ~ \.php$` cocok
   dengan `.php` di mana saja, berkas `.php` yang lolos ke folder unggahan akan
   dieksekusi penuh. Aturan yang benar ada di `nginx.conf`:
    ```nginx
    location = /index.php { fastcgi_pass ...; }   # entry point
    location ~ \.php$ { deny all; return 403; }   # sisanya ditolak
    ```
2. **`autoindex off;`** supaya isi folder unggahan tidak bisa dienumerasi.
3. **Jangan blokir `/storage/`.** Sebagian template lama menaruh `storage` di daftar
   `deny all` — itu membuat semua foto & berkas siswa 404. Yang perlu diblokir hanya
   berkas sensitif di dalamnya: `/storage/(logs|framework|app/private|app/archives)/`.
4. **`.htaccess` tidak berlaku di nginx.** Penjaga `.htaccess` yang ditulis otomatis oleh
   `ImageOptimizerService` hanya untuk Apache/OpenLiteSpeed (nginx mengabaikannya,
   jadi berkas itu tidak ditulis saat server terdeteksi nginx).

### aaPanel: Menutup Eksekusi PHP di Folder Unggahan

Berkas vhost aaPanel ada di `/www/server/panel/vhost/nginx/<domain>.conf`.
Handler PHP default-nya `include enable-php-83.conf;` yang isinya:

```nginx
# /www/server/nginx/conf/enable-php-83.conf  (JANGAN diubah global — dipakai semua situs)
location ~ [^/]\.php(/|$) {
    fastcgi_pass unix:/tmp/php-cgi-83.sock;
    ...
}
```

Pola `[^/]\.php(/|$)` mengeksekusi **setiap** `.php` di bawah DocumentRoot. Ganti
**khusus untuk situs ini** — di vhost milik domain Anda, hapus baris
`include enable-php-83.conf;` lalu tempel:

```nginx
# PHP hanya untuk entry point Laravel
location = /index.php {
    fastcgi_pass unix:/tmp/php-cgi-83.sock;   # sesuaikan socket PHP-83 aaPanel
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    include fastcgi_params;
    fastcgi_read_timeout 300;
}

# Semua .php lain (termasuk di folder unggahan) tidak boleh dieksekusi
location ~ \.php$ {
    deny all;
    return 403;
}

autoindex off;   # cegah enumerasi isi folder unggahan
```

Terapkan:

```bash
nginx -t && systemctl reload nginx
```

**Catatan aaPanel:** mengubah **PHP version** atau pengaturan situs dari panel dapat
menulis ulang baris `include` tersebut. Setelah perubahan apa pun di panel, ulangi
langkah ini — sumber acuan tetap `nginx.conf` di repo. Bila situs beralih WebEngine ke
**OpenLiteSpeed**, `.htaccess` penjaga akan otomatis berlaku (OLS membacanya).

Verifikasi cepat setelah reload:

```bash
# harus 403 / 404, BUKAN dieksekusi
echo '<?php echo "RCE";' > public/uploads/probe.php
curl -i https://domain-anda.sch.id/uploads/probe.php
rm public/uploads/probe.php

# foto harus 200
curl -I https://domain-anda.sch.id/storage/assets/sekolah/<nama-file-logo>
```

---

### Instalasi CLI (Pengembang / Pengujian Lokal)

Untuk pengembangan lokal (Windows/Laragon, macOS, Linux) tanpa panel web:

```bash
git clone https://github.com/aadul888/sae-smk.git
cd sae-smk
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan kredensial database di `.env` lalu migrasi:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_sae
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate --force
php artisan storage:link
php artisan serve
```

Alternatif tanpa CLI: hapus saja `.env` lalu buka `http://localhost/install` agar web
wizard mengisi `.env` otomatis. **CATATAN:** untuk itu `APP_KEY` harus sudah ada
sebelumnya — jalankan `php artisan key:generate` lebih dulu, atau buat `.env` kosong
berisi `APP_KEY=base64:...` yang valid.

---

## 🔑 Akun Default Setelah Instalasi

| Role              | Username / Email             | Password Default          |
| :---------------- | :--------------------------- | :------------------------ |
| **Administrator** | `admin@sae.id` / `admin`     | `Admin543!`               |
| **Guru / Tendik** | `gtk@sae.id` / NUPTK         | `Geteka543!` / `123456`   |
| **Peserta Didik** | `pesertadidik@sae.id` / NISN | `PesertaDidik543!` / NISN |

> **Catatan:** Segera ganti password akun setelah berhasil login pertama kali.

---

## 🔁 Konfigurasi Ulang Sistem

Jika ingin mengulang proses instalasi atau mengganti database server:

1. Hapus file `.env` di root folder (`rm .env`).
2. Buat ulang `.env` + kunci agar halaman installer bisa boot (jika tidak, `/install`
   membalas **HTTP 500**):
   ```bash
   cp .env.example .env && php artisan key:generate
   ```
3. Akses kembali halaman installer melalui browser: `http://domain-anda/install`.
4. Masukkan kredensial database baru dan klik tombol instalasi.

---

## 🔄 Pembaruan Sistem (Update Center)

1. Masuk ke Dashboard sebagai **Administrator**.
2. Buka menu **Update Sistem** (`/dashboard/update`).
3. Klik **Periksa Pembaruan** untuk mengecek versi terbaru dari repositori GitHub.
4. Jika pembaruan tersedia, klik tombol **Pasang Sekarang**. Sistem akan menarik perubahan kode, menjalankan skema migrasi database baru, dan membersihkan cache secara otomatis.

---

## 📄 Lisensi

Sistem Aplikasi Edukasi (SAE) dilindungi hak cipta di bawah lisensi [MIT](LICENSE).
