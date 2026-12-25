# Panduan Deploy Aplika — cPanel (AnyMhost Paket Newbie)

Ukuran aplikasi **± 2,4 MB** (tanpa `vendor`), total dengan `vendor` production **± 40–50 MB** — sangat aman di storage **2 GB** paket Newbie.

> **Penting:** Aplika memakai **Laravel 13**, jadi **wajib PHP 8.3+** (8.3 / 8.4 / 8.5).

---

## 1. Pengaturan Awal di cPanel

### A. Pilih Versi PHP & Ekstensi
Buka **Select PHP Version** (atau **MultiPHP Manager**):
- Pilih **PHP 8.3** (atau 8.4 / 8.5 jika tersedia).
- Aktifkan ekstensi:
  `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`, `zip`, `intl`, `bcmath`, `curl`.

### B. Buat Database MySQL
Buka **MySQL® Database Wizard**:
1. Buat database (mis. `usercpanel_aplika`).
2. Buat user DB + password kuat.
3. Centang **ALL PRIVILEGES**.
4. Simpan nama DB, user DB, dan password untuk file `.env`.

### C. Aktifkan SSL (Gratis)
Buka **SSL/TLS Status** → klik **Run AutoSSL** pada domain Anda.

---

## 2. Upload File ke Server

Disarankan **pisahkan kode inti Laravel dari `public_html`** agar `.env` & source code aman:
```text
/home/USERCPANEL/
├── aplika/          ← semua file project Laravel
└── public_html/     ← hanya isi folder aplika/public/ (atau symlink ke aplika/public)
```

### Cara Upload
1. Kompres isi folder `c:\xampp\htdocs\aplika` menjadi `.zip` (**kecuali**: `vendor/`, `node_modules/`, `.env`, `.phpunit.result.cache`, `tests/`).
   - Ukuran zip sangat kecil (± 2 MB), cepat di-upload lewat **File Manager → Upload**.
2. Ekstrak ke `/home/USERCPANEL/aplika`.
3. Hubungkan `public_html`:
   - **Opsi A (Paling rapi — lewat Terminal/SSH):**
     ```bash
     rm -rf ~/public_html
     ln -s ~/aplika/public ~/public_html
     ```
     *(Gunakan hanya jika `public_html` masih kosong/bawaan.)*
   - **Opsi B (Tanpa hapus `public_html`):**
     Salin seluruh isi `~/aplika/public/` ke `~/public_html/`, lalu ubah 2 baris path di `~/public_html/index.php`:
     ```php
     require __DIR__.'/../aplika/vendor/autoload.php';
     $app = require_once __DIR__.'/../aplika/bootstrap/app.php';
     ```
     dan di `~/aplika/app/Providers/AppServiceProvider.php` → tidak perlu diubah jika `ln -s` digunakan.

---

## 3. Buat File `.env` Production

Di dalam `~/aplika`, salin `.env.example` menjadi `.env`, lalu sesuaikan:

```env
APP_NAME=Aplika
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://domain-anda.id
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=usercpanel_aplika
DB_USERNAME=usercpanel_dbuser
DB_PASSWORD=PASSWORD_DB_ANDA

SESSION_DRIVER=database
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
CACHE_STORE=database

APLIKA_SUPERADMIN_NAME="Super Admin Aplika"
APLIKA_SUPERADMIN_EMAIL="superadmin@domain-anda.id"
APLIKA_SUPERADMIN_PASSWORD="GantiPasswordKuat123!"
```

---

## 4. Jalankan Perintah Instalasi via Terminal / SSH

Buka **Terminal** di cPanel (atau SSH dari komputer):

```bash
cd ~/aplika
chmod +x deploy.sh
./deploy.sh
php artisan key:generate --force
```

Lalu isi data awal:
- **Mode bersih (production asli — hanya paket & Super Admin):**
  ```bash
  php artisan db:seed --force
  ```
- **Mode demo (jika ingin tampilkan sekolah & siswa contoh):**
  ```bash
  php artisan db:seed --class=DemoDataSeeder --force
  ```

Setelah seed, jalankan cache ulang:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 5. Cek Setelah Live
- Buka `https://domain-anda.id` → otomatis ke `/login` dengan logo Aplika.
- Login Super Admin menggunakan email & password dari `.env` (`APLIKA_SUPERADMIN_EMAIL` / `APLIKA_SUPERADMIN_PASSWORD`).
- Tes upload logo sekolah & cetak 1 PDF (Rapor / Surat / Kwitansi) untuk memastikan ekstensi `gd` & symlink `storage` berjalan normal.
- **Jangan lupa**: ubah password Super Admin bila sebelumnya memakai password default.
