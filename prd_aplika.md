# Product Requirements Document (PRD) — APLIKA

* **Nama Produk:** Aplika

* **Model Bisnis:** SaaS (Software as a Service) Administrasi Sekolah

* **Target Pasar:** Sekolah Swasta Menengah/Kecil & PAUD/TK

* **Stack Teknis Utama:** Laravel (PHP), MySQL/MariaDB, Blade + Bootstrap 5, JavaScript (DataTables, Select2, Chart.js), Git

* **Status Dokumen:** Draft MVP, Struktur Paket, Panduan UI/UX & Rencana Test (v1.2)

## 1. Ringkasan & Tujuan Produk

**Aplika** adalah aplikasi web administrasi sekolah berbasis SaaS yang membantu sekolah swasta menengah/kecil dan PAUD/TK merapikan pendataan siswa/guru, proses penerimaan siswa baru (PPDB/SPMB mandiri), surat-menyurat, keuangan/SPP, absensi, dan inventaris dalam satu sistem terpusat.

### Prinsip Utama Pengembangan

1. **Satu Basis Kode (*Multi-Tenant*):** Semua sekolah menggunakan satu aplikasi yang sama dengan isolasi data per sekolah (`school_id`).

2. **Konfiguratif, Bukan *Custom*:** Penyesuaian umum (kop surat, tahun ajaran, jenis tagihan, penandatangan) dilakukan lewat pengaturan aplikasi, bukan mengubah kode per sekolah.

3. **Hemat Biaya & Mudah Dirawat:** Dirancang agar bisa dijalankan dan dipelihara oleh satu *developer* di infrastruktur hemat biaya sejak tahap awal.

4. **Batas Paket yang Tegas:** Perbedaan antara **Basic**, **Pro**, dan **Premium** dibuat jelas pada kapasitas, alur kerja, dan fitur operasional agar sekolah naik kelas sesuai kebutuhan nyata.

## 2. Identitas Visual, Frontend Stack & Panduan UI/UX

Antarmuka **Aplika** dirancang modern, bersih, dan ramah bagi staf Tata Usaha (TU) maupun Kepala Sekolah agar nyaman digunakan dalam durasi kerja panjang di layar laptop maupun tablet.

### 2.1. Stack Frontend

* **Template Engine & CSS Framework:** **Laravel Blade + Bootstrap 5** (ringan, responsif, dan cepat dikembangkan).

* **Komponen Interaktif Pendukung:**

  * **DataTables:** Pencarian instan, penyortiran, dan paginasi untuk tabel data siswa, tagihan SPP, dan arsip surat.

  * **Select2:** Pencarian cepat pada *dropdown* data siswa, kelas/rombel, dan jenis tagihan.

  * **Chart.js:** Visualisasi grafik ringkasan kehadiran, pendaftar PPDB, dan pemasukan SPP di dashboard.

  * **DomPDF / Snappy:** Ekspor dokumen surat dinas, bukti pendaftaran PPDB, dan kwitansi pembayaran ke format PDF siap cetak.

### 2.2. Palet Warna (*Brand Palette*)

* **Primary Navy / Deep Blue (`#0B4F9F` / `#0A3D7A`):** Digunakan untuk *sidebar* navigasi utama, *header* penekanan, dan tombol aksi utama (*Primary CTA*).

* **Accent Blue (`#1E88E5` / `#2196F3`):** Digunakan untuk status menu aktif, tautan, ikon utama, dan sorotan elemen interaktif.

* **Background Canvas (`#F4F7FB`):** Warna dasar halaman kerja agar mata tidak cepat lelah.

* **Card & Surface (`#FFFFFF`):** Permukaan bersih untuk kartu ringkasan (*KPI cards*), formulir, dan tabel data dengan *border* halus (`#E2E8F0`).

* **Semantic Colors:** Hijau (`#16A34A`) untuk status lunas/aktif, Kuning/Oranye (`#F59E0B`) untuk masa *trial*/menunggu verifikasi, dan Merah (`#DC2626`) untuk tunggakan/kedaluwarsa.

### 2.3. Tipografi & Struktur Layout

* **Tipografi:** **Plus Jakarta Sans** atau **Inter** (sans-serif modern dengan keterbacaan angka dan tabel yang sangat jelas).

* **Tata Letak Aplikasi (*App Shell*):**

  * **Sidebar Kiri Tetap (*Fixed Left Sidebar*):** Berlatar biru tua (`#0A3D7A`) dengan logo **APLIKA** di bagian atas. Menu navigasi ditampilkan secara dinamis mengikuti hak akses peran (*role*) dan paket langganan sekolah (*Basic*, *Pro*, atau *Premium*). Fitur di luar paket dapat ditampilkan dengan label *upgrade* atau disembunyikan sesuai kebijakan.

  * **Topbar Ringkas:** Menampilkan nama sekolah aktif, tahun ajaran aktif, indikator status/masa berlaku paket, dan menu profil pengguna.

  * **Area Konten Utama:**

    * *Dashboard:* Baris atas berisi kartu ringkasan angka (Total Siswa, Pendaftar PPDB, Ringkasan SPP/Kehadiran), diikuti grafik tren dan pintasan aksi cepat.

    * *Halaman Kerja (CRUD):* Menggunakan halaman penuh atau panel terstruktur yang lapang—menghindari *modal pop-up* yang terlalu sempit untuk formulir panjang seperti biodata siswa atau pengaturan surat.

    * *Halaman Publik (PPDB Mandiri & Login):** Tampilan bersih dengan identitas **Aplika** + nama & logo sekolah terkait pada halaman formulir pendaftaran calon siswa baru.

## 3. Target Pengguna & Peran (*Roles*)

### Level Penyedia (Aplika)

* **Super Admin:** Mengelola data sekolah (*tenants*), paket aktif, masa berlaku langganan, status akun (*trial*, *active*, *expired*, *suspended*), dan pencatatan pembayaran/tagihan.

### Level Sekolah

* **Admin Sekolah / Operator TU:** Mengelola profil sekolah, tahun ajaran, rombongan belajar (rombel), PPDB, data induk siswa/guru, dan surat-menyurat.

* **Bendahara:** Mengelola tagihan rutin/biaya, pencatatan pembayaran, status tunggakan, dan laporan keuangan (sesuai paket).

* **Kepala Sekolah / Guru:** Mengakses laporan/rekap data dan/atau mencatat absensi harian sesuai hak akses paket.

## 4. Sistem Penyedia (Panel Super Admin Aplika)

Panel ini menjadi pusat kendali operasional bisnis Aplika:

1. **Manajemen Sekolah (*Tenants*):**

   * Membuat akun sekolah baru beserta admin awal.

   * Mengatur status sekolah (`trial`, `active`, `expired`, `suspended`) dan tanggal kedaluwarsa (`expired_at`).

   * Melihat ringkasan pemakaian kuota (jumlah siswa aktif dan jumlah akun pengguna).

2. **Manajemen Paket & *Feature Flag*:**

   * Menentukan fitur mana yang aktif untuk paket **Basic**, **Pro**, dan **Premium**.

   * Menentukan batas kapasitas siswa dan jumlah pengguna per paket.

3. **Manajemen Tagihan & Pembayaran Manual:**

   * Membuat catatan tagihan/invoice berdasarkan periode (bulanan/semesteran/tahunan).

   * Menandai pembayaran lunas dan otomatis memperpanjang tanggal kedaluwarsa langganan sekolah.

4. **Kontrol Akses Masa Aktif (*Middleware*):**

   * Jika masa aktif habis (`expired`), akses operasional/ubah data dikunci ke halaman informasi perpanjangan, sementara data tetap tersimpan aman dan dapat dipulihkan setelah perpanjangan.

## 5. Matriks Fitur Per Paket (Tegas & Terukur)

### Ringkasan Perbedaan Utama

* **BASIC:** Fokus **merapikan data induk, PPDB sederhana, dan cetak surat standar** untuk sekolah kecil/PAUD/TK dengan kebutuhan ringan.

* **PRO:** Fokus **operasional harian penuh** (PPDB lebih lengkap, data induk + template impor/ekspor, SPP/tagihan rutin, absensi rutin, dan inventaris dasar).

* **PREMIUM:** Fokus **skala lebih besar, kontrol lebih ketat, dan pengelolaan multi-unit/jenjang** serta laporan/pengaturan yang lebih fleksibel.

### Tabel Detail Fitur Per Paket

| Modul / Aspek | **BASIC** | **PRO** | **PREMIUM** | 
| ----- | ----- | ----- | ----- | 
| **Profil & Pengaturan Sekolah** | Pengaturan dasar: nama sekolah, alamat, logo/kop surat standar, tahun ajaran aktif. | Semua fitur **Basic** + pengaturan format penomoran surat & data penandatangan. | Semua fitur **Pro** + dukungan **multi-unit/jenjang** (mis. TK & SD dalam satu lembaga/yayasan) serta pengaturan hak akses lebih rinci. | 
| **PPDB / Penerimaan Siswa Baru** | Formulir pendaftaran *online* (1 gelombang/jalur umum), daftar calon pendaftar, dan tombol konversi pendaftar diterima menjadi siswa aktif. | Semua fitur **Basic** + status verifikasi berkas, status biaya pendaftaran/daftar ulang, dan cetak bukti pendaftaran. | Semua fitur **Pro** + multi-gelombang/jalur masuk, kuota per gelombang/jalur, dan rekap statistik pendaftar. | 
| **Manajemen Data Induk & Rombel** | CRUD data siswa & guru/staf, pembagian kelas/rombel, impor/ekspor CSV/Excel dasar, serta proses kenaikan kelas/kelulusan sederhana. | Semua fitur **Basic** + template impor/ekspor Excel yang disesuaikan untuk mempermudah pemindahan data (seperti format pendataan umum) & riwayat mutasi siswa. | Semua fitur **Pro** + riwayat lengkap per tahun ajaran/mutasi/alumni serta validasi data induk lebih ketat. | 
| **Surat-Menyurat** | *Template* surat bawaan standar (mis. surat keterangan aktif siswa, surat pengantar, surat undangan) dengan *auto-fill* data & cetak/PDF. | Semua fitur **Basic** + arsip digital surat masuk & keluar, pencarian arsip, dan riwayat nomor surat. | Semua fitur **Pro** + pengelolaan *template* surat mandiri (pengaturan variabel & susunan isi surat dari menu pengaturan tanpa ubah kode). | 
| **Keuangan / SPP** | **Tidak termasuk** (hanya catatan kas masuk/keluar umum sederhana jika diperlukan, tanpa sistem tagihan siswa). | Tagihan rutin siswa (SPP/iuran), catat pembayaran masuk, status lunas/belum lunas/sebagian, kwitansi cetak, dan laporan tunggakan per periode. | Semua fitur **Pro** + potongan/beasiswa/cicilan per siswa, rekap kas vs bank, dan laporan keuangan periode fleksibel. | 
| **Absensi** | Pencatatan absensi harian/rekap sederhana per kelas secara manual/batch. | Absensi harian siswa & guru/staf + rekap kehadiran bulanan/semesteran otomatis. | Semua fitur **Pro** + rekap keterlambatan/ketidakhadiran berulang & laporan rekap per wali kelas/unit. | 
| **Inventaris / Aset** | **Tidak termasuk.** | Daftar aset/inventaris sekolah, kode barang, lokasi, kondisi (baik/rusak ringan/rusak berat), dan penanggung jawab. | Semua fitur **Pro** + histori perbaikan/perawatan aset, mutasi antar-lokasi/unit, dan rekap stok perlengkapan. | 
| **Kapasitas & Pengguna** | Maks. **150 siswa aktif**, maks. **2 akun pengguna** (Admin TU & Kepsek/Guru). | Maks. **400 siswa aktif**, maks. **5 akun pengguna** (Admin TU, Bendahara, Kepsek, Guru). | Kapasitas lebih besar (mis. **1.000+ siswa aktif** atau sesuai kesepakatan paket) & **multi-user** sesuai peran/unit. | 
| **Dukungan (*Support*)** | Dukungan standar via WhatsApp/email pada jam kerja. | Dukungan prioritas lebih cepat + bantuan *onboarding* awal (panduan & impor data awal standar). | Dukungan prioritas tertinggi + pendampingan *setup* awal multi-unit & *backup* terjadwal. | 

## 6. Rancangan Skema Database Inti (Laravel)

Berikut struktur tabel utama agar isolasi data antar-sekolah (`school_id`) dan pembatasan paket berjalan konsisten:

 1. **`plans`**: `id`, `code` (`basic`, `pro`, `premium`), `name`, `max_students`, `max_users`, `features_json`, `monthly_price`, `semester_price`, `annual_price`.

 2. **`schools`**: `id`, `name`, `npsn_or_code`, `address`, `phone`, `email`, `logo_path`, `active_academic_year`, `plan_id`, `status` (`trial`, `active`, `expired`, `suspended`), `trial_ends_at`, `subscription_ends_at`, `created_at`, `updated_at`.

 3. **`subscriptions` / `invoices`**: `id`, `school_id`, `plan_id`, `billing_cycle` (`monthly`, `semester`, `annual`), `amount`, `status` (`unpaid`, `paid`, `cancelled`), `period_start`, `period_end`, `paid_at`, `notes`.

 4. **`users`**: `id`, `school_id` (nullable untuk Super Admin), `name`, `email`, `password`, `role` (`super_admin`, `school_admin`, `treasurer`, `teacher`, `principal`), `is_active`.

 5. **`academic_classes` (Rombel)**: `id`, `school_id`, `name`, `level`, `academic_year`.

 6. **`ppdb_applicants`**: `id`, `school_id`, `registration_code`, `full_name`, `birth_date`, `gender`, `parent_name`, `parent_phone`, `wave_or_track`, `document_status`, `payment_status`, `admission_status` (`pending`, `accepted`, `rejected`), `converted_student_id`.

 7. **`students`**: `id`, `school_id`, `class_id` (nullable), `nis`, `nisn`, `full_name`, `gender`, `birth_place`, `birth_date`, `parent_name`, `parent_phone`, `address`, `status` (`active`, `graduated`, `moved`, `inactive`).

 8. **`teachers`**: `id`, `school_id`, `nip_or_nuptk`, `full_name`, `phone`, `position`, `status` (`active`, `inactive`).

 9. **`letters`**: `id`, `school_id`, `letter_type` (`incoming`, `outgoing`, `template_based`), `letter_number`, `letter_date`, `subject`, `recipient_or_sender`, `body_or_file`, `template_key`.

10. **`fee_types` & `student_bills` & `payments`** *(Pro & Premium)*: mengelola jenis tagihan, tagihan per siswa/periode, dan riwayat pembayaran/cicilan.

11. **`attendances`** *(Basic, Pro, Premium)*: mencatat kehadiran harian/rekap per tanggal, target (`student`/`teacher`), dan status (`present`, `sick`, `permission`, `absent`, `late`).

12. **`assets`** *(Pro & Premium)*: mencatat barang inventaris, kode, lokasi, kondisi, dan riwayat perawatan (pada *Premium*).

## 7. Rencana Pengujian & Skenario Test (QA / Automated & Manual)

Untuk menjaga kualitas sistem sejak awal dan mencegah *bug* kritis (terutama kebocoran data antar-sekolah atau salah buka fitur paket), setiap fitur utama wajib memiliki skenario pengujian (*Feature/Unit Test* di Laravel maupun verifikasi manual).

### 7.1. Pengujian Isolasi Data Multi-Tenant (`school_id`)
* **Test Isolasi Data Siswa:** Admin Sekolah A tidak dapat melihat, mengedit, atau menghapus data siswa milik Sekolah B (meski mengakses URL/ID secara langsung $\rightarrow$ harus mengembalikan `403` atau `404`).
* **Test Isolasi PPDB, Surat & Keuangan:** Data pendaftar PPDB, arsip surat, tagihan SPP, dan inventaris milik Sekolah A tidak muncul di daftar maupun laporan Sekolah B.
* **Test Akses Super Admin:** Super Admin dapat memantau daftar semua sekolah tanpa terhalang *scope* sekolah tunggal, sementara pengguna biasa tidak bisa mengakses rute `/super-admin/*`.

### 7.2. Pengujian Paket Langganan (*Feature Flag* & Kuota)
* **Test Pembatasan Fitur per Paket:**
  * Akun paket **Basic** ditolak (`403` atau diarahkan ke halaman info *upgrade*) saat mengakses modul **Keuangan/SPP** atau **Inventaris/Aset**.
  * Akun paket **Pro** dapat mengakses modul **Keuangan/SPP** dan **Inventaris/Aset**, namun dibatasi pada fitur khusus **Premium** (misalnya manajemen multi-unit/jenjang).
  * Akun paket **Premium** dapat mengakses seluruh modul sesuai spesifikasi paket.
* **Test Batas Kapasitas Siswa & Pengguna:**
  * Jika paket **Basic** memiliki batas maksimal `150` siswa aktif, penambahan siswa ke-`151` ditolak dengan pesan jelas bahwa kuota paket telah penuh.
  * Jika akun pengguna sudah mencapai batas paket, penambahan akun baru ditolak dengan pesan yang informatif.

### 7.3. Pengujian Masa Aktif, Trial & Pembayaran (Sistem Penyedia)
* **Test Status `trial` & `active`:** Sekolah dengan masa *trial* atau langganan aktif yang belum kedaluwarsa dapat mengakses fitur sesuai paketnya.
* **Test Status `expired` & `suspended`:** Jika masa aktif berakhir atau akun di-*suspend*, akses operasional/ubah data diblokir ke halaman pemberitahuan perpanjangan tanpa menghapus data sekolah di database.
* **Test Perpanjangan Langganan:** Saat *invoice*/pembayaran ditandai lunas oleh Super Admin, tanggal berakhir langganan (`subscription_ends_at`) diperpanjang sesuai periode yang dipilih dan status sekolah kembali menjadi `active`.

### 7.4. Pengujian Alur Inti Operasional Sekolah
* **Test Konversi PPDB ke Siswa Aktif:** Calon pendaftar yang diubah statusnya menjadi `accepted` dapat dikonversi menjadi data `students` aktif dengan `school_id` yang sama dan tercatat `converted_student_id`.
* **Test Penomoran Surat & Validasi Form:** Pembuatan surat menghasilkan nomor surat sesuai format/aturan serta menolak input wajib yang kosong atau tidak valid.

### 7.5. Checklist Pengujian UI/UX & Responsivitas
* **Navigasi & Menu:** Menu di *sidebar* tampil sesuai paket dan peran pengguna; tidak ada tautan rusak pada halaman utama.
* **Kenyamanan Input:** Formulir data siswa, PPDB, dan pengaturan dapat diakses dengan nyaman di layar laptop/desktop maupun tablet tanpa terpotong.
* **Pencetakan / Ekspor:** Halaman cetak surat, kwitansi, dan ekspor data tampil rapi tanpa elemen navigasi aplikasi ikut tercetak.

## 8. Tahapan Implementasi MVP (Agar Cepat Jadi & Teruji)

1. **Tahap 1 — Fondasi Multi-Tenant, Layout Utama & Super Admin:** Autentikasi, *App Shell* (Sidebar Navy + Topbar + Canvas bersih sesuai identitas Aplika), *role & middleware* pengecekan paket/masa aktif, serta panel Super Admin untuk menambah sekolah dan mengatur paket/masa aktif + *test* isolasi & langganan.

2. **Tahap 2 — Inti Basic (PPDB + Data Induk + Surat Dasar):** Form PPDB sederhana, konversi ke siswa aktif, data siswa/guru/rombel, impor/ekspor dasar, dan cetak surat standar + *test* alur inti.

3. **Tahap 3 — Modul Operasional Pro (SPP + Absensi + Inventaris):** Tagihan & pembayaran SPP, absensi harian/rekap, dan daftar aset + *test* *feature flag* & kuota.

4. **Tahap 4 — Penguatan Premium:** Multi-unit/jenjang, pengaturan *template* surat mandiri, dan laporan lanjutan.