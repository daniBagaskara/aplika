{{-- Interactive 6-Module Showcase --}}
<section class="lp-section" id="fitur">
    <div class="container">
        <div class="lp-section-head text-center lp-reveal">
            <span class="lp-eyebrow">Modul Terpadu</span>
            <h2 class="lp-section-title">Satu Sistem, Semua Urusan Sekolah Beres</h2>
            <p class="lp-section-desc">
                Pilih modul di bawah untuk melihat bagaimana Aplika menyederhanakan pekerjaan harian sekolah tanpa pindah-pindah aplikasi atau spreadsheet.
            </p>
        </div>

        <div class="lp-module-tabs lp-reveal" role="tablist" aria-label="Kategori modul Aplika">
            <button type="button" class="lp-module-tab active" role="tab" aria-selected="true" data-module-target="ppdb">
                <i class="bi bi-person-plus"></i><span>PPDB Online</span>
            </button>
            <button type="button" class="lp-module-tab" role="tab" aria-selected="false" data-module-target="absensi">
                <i class="bi bi-qr-code-scan"></i><span>Absensi QR</span>
            </button>
            <button type="button" class="lp-module-tab" role="tab" aria-selected="false" data-module-target="akademik">
                <i class="bi bi-mortarboard"></i><span>Akademik &amp; Raport</span>
            </button>
            <button type="button" class="lp-module-tab" role="tab" aria-selected="false" data-module-target="keuangan">
                <i class="bi bi-wallet2"></i><span>Keuangan &amp; SPP</span>
            </button>
            <button type="button" class="lp-module-tab" role="tab" aria-selected="false" data-module-target="surat">
                <i class="bi bi-file-earmark-text"></i><span>Surat &amp; Aset</span>
            </button>
            <button type="button" class="lp-module-tab" role="tab" aria-selected="false" data-module-target="portal">
                <i class="bi bi-phone"></i><span>Portal Siswa</span>
            </button>
        </div>

        <div class="lp-module-stage lp-reveal">
            {{-- 1. PPDB Online --}}
            <div class="lp-module-panel active" data-module-panel="ppdb" role="tabpanel">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <span class="lp-panel-badge"><i class="bi bi-person-plus me-1"></i>Penerimaan Peserta Didik Baru</span>
                        <h3 class="lp-panel-title">PPDB Mandiri Tanpa Ribet, Langsung Jadi Siswa Aktif</h3>
                        <p class="lp-panel-text">
                            Bagikan satu tautan pendaftaran resmi sekolah. Calon orang tua dapat mendaftar tanpa membuat akun, mengunggah berkas persyaratan, mengecek status seleksi, hingga mencetak bukti pendaftaran PDF.
                        </p>
                        <ul class="lp-check-list">
                            <li><i class="bi bi-check2-circle"></i>Mendukung multi-gelombang, jalur masuk &amp; kuota per jalur</li>
                            <li><i class="bi bi-check2-circle"></i>Verifikasi berkas online (PDF/JPG/PNG) &amp; catatan panitia</li>
                            <li><i class="bi bi-check2-circle"></i>Konversi 1-klik pendaftar diterima ke Data Induk Siswa aktif</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="lp-feature-visual">
                            <div class="lp-fv-head">
                                <span class="fw-semibold">Alur PPDB Mandiri Sekolah</span>
                                <span class="lp-fv-status">Dibuka</span>
                            </div>
                            <div class="lp-fv-step">
                                <span class="lp-fv-num">1</span>
                                <div><strong>Isi Formulir &amp; Upload Berkas</strong><small>Calon siswa tidak perlu registrasi akun</small></div>
                            </div>
                            <div class="lp-fv-step">
                                <span class="lp-fv-num">2</span>
                                <div><strong>Cek Status dengan Kode &amp; No. WA</strong><small>Kode unik PPDB-2026-XXXX + bukti PDF</small></div>
                            </div>
                            <div class="lp-fv-step">
                                <span class="lp-fv-num lp-fv-num-teal">3</span>
                                <div><strong>Konversi Otomatis ke Rombel</strong><small>1 klik masuk data induk &amp; siap buat tagihan</small></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Absensi QR --}}
            <div class="lp-module-panel" data-module-panel="absensi" role="tabpanel">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <span class="lp-panel-badge"><i class="bi bi-qr-code-scan me-1"></i>Absensi &amp; Perizinan</span>
                        <h3 class="lp-panel-title">Absensi QR Kiosk, Perizinan Online &amp; Rekap Matriks Excel</h3>
                        <p class="lp-panel-text">
                            Gunakan tablet atau HP sebagai pemindai QR di gerbang atau kelas. Siswa dan guru cukup menunjukkan QR dinamis, atau mengajukan izin sakit/keperluan langsung lengkap dengan lampiran surat.
                        </p>
                        <ul class="lp-check-list">
                            <li><i class="bi bi-check2-circle"></i>Mode standalone Kiosk QR scanner anti-dobel scan</li>
                            <li><i class="bi bi-check2-circle"></i>Alur persetujuan (approval) izin siswa &amp; guru terintegrasi</li>
                            <li><i class="bi bi-check2-circle"></i>Analitik keterlambatan &amp; ekspor rekap matriks Excel</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="lp-feature-visual">
                            <div class="lp-fv-head">
                                <span class="fw-semibold">Mode Kiosk Gerbang Sekolah</span>
                                <span class="lp-fv-status">Aktif</span>
                            </div>
                            <div class="lp-fv-metrics">
                                <div class="lp-fv-metric"><strong>Hadir</strong><span class="text-success fw-bold">465</span></div>
                                <div class="lp-fv-metric"><strong>Izin</strong><span class="text-primary fw-bold">9</span></div>
                                <div class="lp-fv-metric"><strong>Sakit</strong><span class="text-warning fw-bold">6</span></div>
                                <div class="lp-fv-metric"><strong>Alpa</strong><span class="text-danger fw-bold">2</span></div>
                            </div>
                            <div class="lp-fv-note mt-3">
                                <i class="bi bi-file-earmark-excel text-success me-2"></i>
                                Ekspor rekap bulanan/semesteran ke Excel dalam hitungan detik.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Akademik & Raport --}}
            <div class="lp-module-panel" data-module-panel="akademik" role="tabpanel">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <span class="lp-panel-badge"><i class="bi bi-mortarboard me-1"></i>Akademik &amp; Ujian</span>
                        <h3 class="lp-panel-title">Dari Jadwal Pelajaran, E-Raport, hingga Kartu Ujian PDF</h3>
                        <p class="lp-panel-text">
                            Kelola tahun ajaran, semester, kalender pendidikan, mata pelajaran, rombongan belajar, dan input nilai guru. Terbitkan raport massal serta distribusi ruang &amp; kartu ujian otomatis.
                        </p>
                        <ul class="lp-check-list">
                            <li><i class="bi bi-check2-circle"></i>Template raport fleksibel &amp; penerbitan per kelas</li>
                            <li><i class="bi bi-check2-circle"></i>Auto-distribusi ruang, sesi, pengawas &amp; jadwal ujian</li>
                            <li><i class="bi bi-check2-circle"></i>Cetak kartu ujian, kartu meja, daftar hadir &amp; berita acara PDF</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="lp-feature-visual">
                            <div class="lp-fv-head">
                                <span class="fw-semibold">Paket Dokumen Ujian Siap Cetak</span>
                                <span class="lp-fv-status">Otomatis</span>
                            </div>
                            <div class="lp-fv-grid-pills">
                                <span><i class="bi bi-file-pdf text-danger me-1"></i>Kartu Ujian Bulk PDF</span>
                                <span><i class="bi bi-file-pdf text-danger me-1"></i>Kartu Meja Peserta</span>
                                <span><i class="bi bi-file-pdf text-danger me-1"></i>Daftar Hadir Ruang</span>
                                <span><i class="bi bi-file-pdf text-danger me-1"></i>Berita Acara Ujian</span>
                                <span><i class="bi bi-file-pdf text-teal me-1"></i>E-Raport Terverifikasi</span>
                                <span><i class="bi bi-calendar3 text-primary me-1"></i>Kalender Akademik</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Keuangan & SPP --}}
            <div class="lp-module-panel" data-module-panel="keuangan" role="tabpanel">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <span class="lp-panel-badge"><i class="bi bi-wallet2 me-1"></i>Keuangan Sekolah</span>
                        <h3 class="lp-panel-title">Tagihan SPP, Beasiswa &amp; Kwitansi Resmi Anti-Manipulasi</h3>
                        <p class="lp-panel-text">
                            Atur berbagai jenis biaya sekolah, buat tagihan rutin atau insidental per kelas/siswa, catat cicilan maupun potongan beasiswa, dan pantau tunggakan secara transparan.
                        </p>
                        <ul class="lp-check-list">
                            <li><i class="bi bi-check2-circle"></i>Status lunas, sebagian &amp; belum lunas tercatat rapi</li>
                            <li><i class="bi bi-check2-circle"></i>Invoice &amp; kwitansi PDF dilengkapi kode verifikasi HMAC</li>
                            <li><i class="bi bi-check2-circle"></i>Laporan tunggakan &amp; penerimaan siap ekspor Excel</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="lp-feature-visual">
                            <div class="lp-fv-head">
                                <span class="fw-semibold">Verifikasi Kwitansi Pembayaran</span>
                                <span class="lp-fv-status">Asli</span>
                            </div>
                            <div class="lp-fv-receipt">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted small">No. Kwitansi</span>
                                    <strong class="small tabular-nums">KWT/2026/12/0198</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted small">Jenis Tagihan</span>
                                    <strong class="small">SPP Desember + Praktikum</strong>
                                </div>
                                <div class="d-flex justify-content-between pt-2 border-top">
                                    <span class="small fw-semibold">Nominal Resmi Server</span>
                                    <strong class="text-teal tabular-nums">Rp350.000</strong>
                                </div>
                            </div>
                            <div class="lp-fv-note mt-3">
                                <i class="bi bi-shield-lock text-primary me-2"></i>
                                Orang tua dapat memindai QR untuk mencocokkan nominal resmi.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5. Surat & Aset --}}
            <div class="lp-module-panel" data-module-panel="surat" role="tabpanel">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <span class="lp-panel-badge"><i class="bi bi-file-earmark-text me-1"></i>Administrasi TU &amp; Aset</span>
                        <h3 class="lp-panel-title">Surat Otomatis Ber-Kop Sekolah &amp; Inventaris Terkontrol</h3>
                        <p class="lp-panel-text">
                            Buat surat keterangan aktif siswa, undangan, atau surat dinas langsung dengan kop surat, tanda tangan, stempel, penomoran otomatis, dan halaman verifikasi publik anti-pemalsuan.
                        </p>
                        <ul class="lp-check-list">
                            <li><i class="bi bi-check2-circle"></i>Template surat mandiri dengan variabel otomatis siswa/guru</li>
                            <li><i class="bi bi-check2-circle"></i>Halaman verifikasi keaslian surat via kode QR</li>
                            <li><i class="bi bi-check2-circle"></i>Daftar inventaris, kondisi barang, lokasi &amp; log perawatan</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="lp-feature-visual">
                            <div class="lp-fv-head">
                                <span class="fw-semibold">Pusat Surat &amp; Inventaris</span>
                                <span class="lp-fv-status">Multi-Unit</span>
                            </div>
                            <div class="lp-fv-step">
                                <span class="lp-fv-num"><i class="bi bi-patch-check"></i></span>
                                <div><strong>Surat Keterangan &amp; Dinas</strong><small>Auto-fill kop, stempel &amp; tanda tangan sekolah</small></div>
                            </div>
                            <div class="lp-fv-step">
                                <span class="lp-fv-num lp-fv-num-teal"><i class="bi bi-box-seam"></i></span>
                                <div><strong>Inventaris &amp; Mutasi Aset</strong><small>Pantau baik / rusak ringan / rusak berat &amp; servis</small></div>
                            </div>
                            <div class="lp-fv-step">
                                <span class="lp-fv-num"><i class="bi bi-buildings"></i></span>
                                <div><strong>Multi-Unit / Jenjang Yayasan</strong><small>Kelola TK, SD, SMP dalam satu dashboard</small></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 6. Portal Siswa --}}
            <div class="lp-module-panel" data-module-panel="portal" role="tabpanel">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <span class="lp-panel-badge"><i class="bi bi-phone me-1"></i>Tersedia di Paket Pro &amp; Premium</span>
                        <h3 class="lp-panel-title">Portal Siswa &amp; Orang Tua Langsung dari Browser HP</h3>
                        <p class="lp-panel-text">
                            Siswa cukup login memakai NIS atau email tanpa perlu repot download aplikasi berat dari Play Store. Tinggal pasang sebagai PWA untuk akses cepat setiap hari.
                        </p>
                        <ul class="lp-check-list">
                            <li><i class="bi bi-check2-circle"></i>QR absensi pribadi &amp; form pengajuan izin dari HP</li>
                            <li><i class="bi bi-check2-circle"></i>Jadwal pelajaran, nilai, e-raport PDF &amp; kartu ujian</li>
                            <li><i class="bi bi-check2-circle"></i>Cek tagihan SPP, unduh kwitansi &amp; info lomba/beasiswa</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="lp-feature-visual">
                            <div class="lp-fv-head">
                                <span class="fw-semibold">Login Mudah untuk Siswa</span>
                                <span class="lp-fv-status">PWA</span>
                            </div>
                            <div class="lp-fv-grid-pills">
                                <span><i class="bi bi-person-badge text-primary me-1"></i>Masuk via NIS / Email</span>
                                <span><i class="bi bi-phone-flip text-teal me-1"></i>Kunci Perangkat Aman</span>
                                <span><i class="bi bi-bookmark-star text-warning me-1"></i>Bookmark Beasiswa</span>
                                <span><i class="bi bi-qr-code text-dark me-1"></i>QR Absensi Dinamis</span>
                                <span><i class="bi bi-download text-success me-1"></i>Unduh Raport &amp; Kwitansi</span>
                                <span><i class="bi bi-shield-check text-primary me-1"></i>Ganti Password Mandiri</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Ecosystem by Role --}}
<section class="lp-section lp-section-alt" id="peran">
    <div class="container">
        <div class="lp-section-head text-center lp-reveal">
            <span class="lp-eyebrow">Dirancang untuk Ekosistem Sekolah</span>
            <h2 class="lp-section-title">Setiap Peran Mendapat Dashboard yang Relevan</h2>
            <p class="lp-section-desc">Hak akses terpisah dan aman sehingga setiap staf fokus pada tugasnya masing-masing.</p>
        </div>

        <div class="row g-3 g-lg-4 lp-reveal">
            <div class="col-md-6 col-lg-4">
                <div class="lp-role-card">
                    <div class="lp-role-card-icon bg-soft-blue"><i class="bi bi-building"></i></div>
                    <h3>Kepala Sekolah &amp; Yayasan</h3>
                    <p>Pantau ringkasan kehadiran, pendaftar PPDB, laporan keuangan, dan seluruh unit jenjang sekolah dari satu layar.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="lp-role-card">
                    <div class="lp-role-card-icon bg-soft-teal"><i class="bi bi-person-gear"></i></div>
                    <h3>Operator &amp; Tata Usaha</h3>
                    <p>Kelola data induk siswa/guru, impor Excel, mutasi kelas, kenaikan kelas, alumni, surat dinas, dan inventaris.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="lp-role-card">
                    <div class="lp-role-card-icon bg-soft-amber"><i class="bi bi-cash-stack"></i></div>
                    <h3>Bendahara Sekolah</h3>
                    <p>Buat tagihan SPP rutin, catat cicilan, terapkan potongan beasiswa, cetak kwitansi PDF &amp; rekap tunggakan cepat.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="lp-role-card">
                    <div class="lp-role-card-icon bg-soft-indigo"><i class="bi bi-easel"></i></div>
                    <h3>Guru &amp; Wali Kelas</h3>
                    <p>Input absensi &amp; nilai lebih praktis, setujui izin siswa, lihat jadwal mengajar, dan siapkan raport tanpa lembar tercecer.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="lp-role-card">
                    <div class="lp-role-card-icon bg-soft-green"><i class="bi bi-mortarboard"></i></div>
                    <h3>Siswa &amp; Orang Tua</h3>
                    <p>Akses Portal Siswa lewat HP untuk cek jadwal, kehadiran, raport, kartu ujian, info beasiswa, dan bukti bayar SPP.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="lp-role-card lp-role-card-cta">
                    <div>
                        <div class="lp-role-card-icon bg-white-glass"><i class="bi bi-lightning-charge"></i></div>
                        <h3>Mulai dalam 3 Langkah</h3>
                        <p>1. Setup Cepat 1-Klik &bull; 2. Impor Excel &amp; bagikan link PPDB &bull; 3. Operasional &amp; Portal Siswa aktif.</p>
                    </div>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn lp-btn-white btn-sm align-self-start js-wa-track" data-wa-source="role_card_cta">
                        Konsultasi via WA &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
