# UI/UX Design Rules — Aplika SaaS

Aturan ini wajib diikuti setiap kali membuat, mengubah, atau merapikan antarmuka (UI) pada proyek **Aplika** (baik panel Super Admin/Penyedia maupun portal Sekolah/Tenant).

Target kualitas visual: bersih, tenang, padat informasi tapi lega dibaca (referensi presisi & kepadatan ala Linear, Stripe Dashboard, dan Vercel)—**bukan** tampilan template admin generik buatan AI.

---

## 1. Prinsip Inti Desain

- **Satu fokus, selebihnya tenang:** Biarkan data dan aksi utama yang menonjol. Hilangkan dekorasi yang tidak membawa informasi.
- **Struktur adalah informasi:** Garis pemisah (*border*), spasi, dan kontras warna dipakai untuk memisahkan hierarki data, bukan untuk membungkus semua hal ke dalam kotak.
- **Muat di layar kerja nyata:** Desain wajib nyaman di layar laptop `1366x768` dan `1440x900` tanpa membuang ruang vertikal di bagian atas, serta rapi di layar mobile (`375px`).
- **Tulis untuk pengguna, bukan untuk developer:** Gunakan istilah operasional sekolah & langganan yang langsung dipahami dalam Bahasa Indonesia yang konsisten.

---

## 2. Token Warna (Terkunci)

Gunakan hanya palet berikut agar seluruh halaman terasa seragam. Jangan mengarang warna pastel acak untuk ikon atau latar kartu.

### Warna Inti (Tema Hijau–Biru Modern)
- **Sidebar Anchor:** `#0B1F3A` (navy dalam bernuansa dingin, tenang, kontras bersih untuk navigasi utama)
- **Brand Primary (Aksi Utama & Menu Aktif):** `#1D4ED8` (hover: `#1E40AF`, tint halus: `#EFF6FF`)
- **Accent Secondary (Hijau–Teal untuk Aksen Data, Grafik & Progress Sehat):** `#0F766E` (hover: `#115E59`, tint halus: `#F0FDFA`, bar: `#0D9488`)
- **Canvas Background:** `#F8FAFC` (latar utama halaman, jangan pakai abu-abu terlalu gelap)
- **Surface (Kartu & Panel):** `#FFFFFF`
- **Subtle Surface (Callout / Filter Ringkas):** `#F1F5F9` / `#F8FAFC`
- **Border Halus:** `#E2E8F0` (1px solid, hindari shadow tebal)
- **Teks Utama:** `#0F172A` | **Teks Sekunder:** `#475569` | **Teks Muted:** `#64748B`

### Warna Semantik Status (Hanya untuk status & peringatan)
- **Aktif / Lunas:** Teks `#15803D`, Titik `#16A34A`, Latar tipis `#F0FDF4`
- **Trial / Menunggu / Jatuh Tempo Dekat:** Teks `#B45309`, Titik `#D97706`, Latar tipis `#FFFBEB`
- **Kedaluwarsa / Ditangguhkan / Gagal:** Teks `#B91C1C`, Titik `#DC2626`, Latar tipis `#FEF2F2`
- **Netral / Draf / Nonaktif:** Teks `#475569`, Titik `#94A3B8`, Latar tipis `#F1F5F9`

*(Catatan: Hindari penggunaan gradien dekoratif dan `box-shadow` tebal. Cukup `border: 1px solid #E2E8F0` dan `box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04)` jika perlu.)*

---

## 3. Tipografi & Angka

- **Font Utama:** `Plus Jakarta Sans` (fallback: `Inter`, `system-ui`, `sans-serif`).
- **Angka Wajib Sejajar:** Terapkan `font-variant-numeric: tabular-nums` pada semua angka KPI, jumlah siswa, kuota (`10/150`), NPSN, tanggal, dan nominal Rupiah (`Rp 6.340.000`).
- **Skala Ukuran:**
  - Judul Halaman (`h1`): `20px–22px`, `font-weight: 600`, `tracking: -0.02em`
  - Judul Seksi / Panel (`h2`): `15px–16px`, `font-weight: 600`
  - Nilai KPI Utama: `26px–28px`, `font-weight: 700`, `tracking: -0.02em`
  - Teks Utama / Isi Tabel: `13.5px–14px`, `line-height: 1.5`
  - Meta / Keterangan Pendukung: `12px–12.5px`, warna `#64748B`
- **Aturan Kapitalisasi:** Gunakan **Sentence case** untuk semua judul, label KPI, tombol, dan tab. `UPPERCASE` hanya boleh dipakai terbatas pada header kolom tabel (`11px`, `font-weight: 600`, `letter-spacing: 0.04em`) atau label kategori sidebar.
- **Panjang Baris:** Teks paragraf/deskripsi maksimal 75–80 karakter per baris.

---

## 4. Tata Letak & Struktur Halaman

- **Single Header (Dilarang Double Header):** Gabungkan navigasi atas dan judul halaman secara ringkas. Jangan menumpuk topbar judul aplikasi di atas judul dashboard yang mengulang kalimat serupa.
  - Topbar cukup berisi: breadcrumb / judul halaman aktif di kiri, dan profil pengguna di kanan (tinggi maksimal `56px–60px`, latar putih `#FFFFFF` dengan `border-b #E2E8F0`, **bukan** topbar gelap).
  - Baris aksi halaman (judul + tombol aksi utama) rapat dan sejajar dalam satu baris.
- **Anti Card-in-Card:** Jangan menaruh kartu ber-border di dalam kartu ber-border lain. Untuk daftar di dalam panel (misal *Distribusi Paket* atau *Riwayat Tagihan*), gunakan baris daftar dengan pemisah tipis `divide-y divide-slate-200`.
- **Radius Konsisten & Terukur:** Panel/kartu utama `10px–12px`, input & tombol `8px`, badge kecil `6px`. Jangan membulatkan semua elemen jadi pill penuh secara sembarangan.

---

## 5. Panduan Per Komponen

### A. Kartu KPI (Dashboard)
- Susunan bersih: **Label (Sentence case)** di atas → **Angka utama (`tabular-nums`)** di tengah → **1 baris konteks seragam** di bawah.
- **Hapus kotak ikon pastel dekoratif** di pojok kanan kartu KPI. Jika ingin indikator visual, cukup ikon garis tipis `16px` berwarna netral di sebelah label atau tidak perlu ikon sama sekali.
- Seragamkan tinggi dan struktur baris bawah di semua kartu dalam satu baris grid.

### B. Tabel Data & Responsif Mobile
- **Proporsi kolom sesuai isi:** Kolom identitas utama (misal *Sekolah* berisi Nama + NPSN) harus mendapat porsi lebar terbesar agar maksimal 2 baris rapi. Terapkan `whitespace-nowrap` pada NPSN, tanggal, angka kuota, dan nominal Rupiah.
- **Maksimal 1–2 elemen visual per baris:** Jangan menumpuk avatar kotak + badge paket + badge status + tombol ber-border sekaligus.
  - Paket (`Basic`, `Pro`, `Premium`): cukup teks monokrom rapi atau tag tipis netral tanpa warna mencolok.
  - Status: pakai **dot indicator kecil (`6px`) + teks** (atau pill sangat ringan) daripada kotak merah/hijau tebal.
  - Aksi baris (`Detail`, `Edit`): gunakan ghost button / text link yang baru muncul background tipis saat hover.
- **Progress Bar Kuota:** Tipis (`4px–5px`), warna sehat `#0D9488` (berubah ke amber jika ≥80%, merah jika ≥95%), dengan teks `10 / 150` tepat di atasnya.
- **Responsif Mobile (`< 768px`):** Jangan biarkan tabel melebar horizontal tak terkendali. Ubah setiap baris tabel baca menjadi **mobile card list** (`d-md-none`) yang rapi (judul & status di baris atas, metrik kuota/paket di tengah, tombol aksi di bawah). Untuk tabel input form (mis. absensi harian & input nilai), gunakan transformasi CSS *table-to-cards* agar tidak menduplikasi atribut `name=""` pada DOM.

### C. Form Tambah & Edit
- **Halaman khusus untuk form penuh:** Form yang memiliki banyak field atau relasi (seperti *Tambah/Edit Sekolah*, *Atur Paket & Feature Flag*, *Buat Tagihan Manual*) wajib menggunakan **halaman dedikatif tersendiri**, bukan dipaksa masuk ke dalam modal sempit.
- **Modal hanya untuk aksi ringkas:** Konfirmasi hapus/tangguhkan, ganti status cepat, atau pratinjau singkat.
- **Struktur form:** Batasi lebar form maksimal `720px–840px` agar mudah dipindai, kelompokkan field berdasarkan seksi logis dengan garis pemisah tipis, dan letakkan tombol aksi utama di kanan bawah (atau sticky bar bawah jika form panjang).
- **Dropdown panjang (pilih Sekolah/Tenant/Paket):** Wajib mendukung pencarian (*searchable select*) dan kursor langsung fokus ke kotak pencarian saat dropdown dibuka.

### D. Status Tenant & Tagihan (Standar Konsisten)
Gunakan satu bahasa (Bahasa Indonesia saja, tanpa terjemahan dalam kurung):
- **Status Tenant:** `Aktif`, `Uji Coba`, `Akan Berakhir`, `Kedaluwarsa`, `Ditangguhkan`
- **Status Tagihan:** `Lunas`, `Menunggu Pembayaran`, `Jatuh Tempo`, `Dibatalkan`

### E. Empty State & Pesan Error
- **Empty state:** Jangan cuma teks "Tidak ada data". Jelaskan singkat apa yang belum ada dan sediakan 1 tombol CTA langsung (misal: *"Belum ada sekolah terdaftar. Tambahkan sekolah pertama untuk mulai mengatur kuota dan langganan."* + tombol `Tambah sekolah`).
- **Error validasi:** Langsung sebutkan masalah dan cara memperbaikinya (misal: *"NPSN harus terdiri dari 8 digit angka"*), tanpa kata "Maaf" atau bahasa kaku.

---

## 6. Aturan Copywriting UI

- **Satu nama produk konsisten:** Gunakan **Aplika** (hindari mencampur *Panel Penyedia SaaS*, *Dashboard Pusat Kendali Aplika*, *Aplika SaaS Core* di satu layar).
- **Active voice pada tombol:** Sebutkan aksi nyata (`Simpan perubahan`, `Tambah sekolah`, `Buat tagihan`, `Tangguhkan akses`), bukan kata generik (`Submit`, `Proses`, `OK`).
- **Konsisten sepanjang alur:** Tombol `Simpan paket` menghasilkan notifikasi `Paket berhasil disimpan`.
- **Hilangkan simbol tempelan:** Jangan menambahkan panah `→` di setiap link atau menggabungkan 3–4 metadata dengan titik tengah (`•`) secara berlebihan.

---

## 7. Daftar Larangan (AI Anti-Patterns)

Agent **dilarang** melakukan hal berikut kecuali diminta eksplisit:
1. Menaruh *double header* yang menghabiskan >140px ruang atas.
2. Menambahkan ikon pastel dalam kotak membulat di pojok kanan kartu statistik.
3. Membuat *card-in-card* (kartu putih ber-border di dalam kartu putih ber-border).
4. Memakai animasi `fade-in-up` di setiap section atau efek hover *scale/bounce* berlebihan pada setiap kartu (animasi hanya untuk umpan balik aksi pengguna seperti buka menu, modal, atau simpan).
5. Menggunakan label ALL-CAPS di luar header kolom tabel atau label kecil sidebar.
6. Mencampur Bahasa Indonesia dan Inggris dalam satu badge/label (`Ditangguhkan (Suspended)`, `Aktif/Trial`).

---

## 8. Alur Kerja Wajib Agent Sebelum & Sesudah Coding

Setiap kali mengerjakan task UI di proyek ini, ikuti 3 langkah ini secara berurutan:

1. **Rencana + Self-Critique (Sebelum edit kode):**
   - Tulis ringkas tata letak (boleh pakai wireframe ASCII singkat), hierarki komponen, dan data apa yang diprioritaskan.
   - Cek ulang rencana terhadap bagian **Daftar Larangan** di atas. Jika masih ada bagian yang terasa seperti dashboard admin generik, perbaiki rencananya dulu sebelum menulis kode.
2. **Implementasi Bersih:**
   - Jaga struktur CSS/utility tetap rapi tanpa aturan saling menimpa (`!important` hanya jalan terakhir).
   - Pastikan fokus keyboard (`focus-visible`) terlihat jelas pada tombol, link, dan input.
3. **Verifikasi Visual (`/browser`):**
   - Buka halaman hasil perubahan di browser pada viewport desktop (`1366x768`) dan mobile (`375x812`).
   - Periksa: apakah ada teks penting yang patah jadi 3–4 baris? Apakah tabel meluber di mobile? Apakah baris utama konten terlihat *above the fold* tanpa scroll? Jika ada yang janggal, perbaiki langsung sebelum melapor selesai.