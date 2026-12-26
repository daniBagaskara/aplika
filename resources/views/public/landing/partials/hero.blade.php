<section class="lp-hero" id="beranda">
    <div class="lp-hero-bg" aria-hidden="true">
        <div class="lp-orb lp-orb-blue"></div>
        <div class="lp-orb lp-orb-teal"></div>
        <div class="lp-grid-pattern"></div>
    </div>

    <div class="container position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="lp-pill-badge mb-3">
                    <span class="lp-pill-dot" aria-hidden="true"></span>
                    <span>Portal Sekolah &amp; ERP Digital Indonesia</span>
                </div>

                <h1 class="lp-hero-title mb-3">
                    <span class="lp-text-gradient">Aplika</span> — Portal Sekolah &amp; Administrasi Digital dalam Satu Platform
                </h1>

                <p class="lp-hero-subtitle mb-4">
                    Rapikan <strong>PPDB online</strong>, <strong>absensi QR</strong>, <strong>e-raport PDF</strong>, <strong>keuangan SPP</strong>, <strong>surat dinas</strong>, hingga <strong>Portal Siswa</strong> di HP dalam satu sistem terpadu untuk PAUD, TK, SD, SMP, SMA/SMK, dan yayasan multi-unit.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <a href="{{ $whatsappUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn lp-btn-primary lp-btn-lg js-wa-track"
                       data-wa-source="hero_primary">
                        <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>Coba Gratis {{ $trialDays }} Hari via WA
                    </a>
                    <a href="#fitur" class="btn lp-btn-outline lp-btn-lg">
                        <i class="bi bi-play-circle me-2" aria-hidden="true"></i>Jelajahi Fitur
                    </a>
                </div>

                <div class="lp-hero-meta d-flex flex-wrap align-items-center gap-x-4 gap-y-2">
                    <span><i class="bi bi-check-circle-fill text-teal me-1" aria-hidden="true"></i>Setup cepat 1-klik</span>
                    <span><i class="bi bi-check-circle-fill text-teal me-1" aria-hidden="true"></i>Tanpa batas data siswa</span>
                    <a href="{{ route('login') }}" class="lp-hero-login-link">
                        Sudah punya akun? <strong>Masuk &rarr;</strong>
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="lp-preview-shell">
                    <div class="lp-preview-topbar">
                        <div class="d-flex align-items-center gap-2">
                            <span class="lp-dot lp-dot-red"></span>
                            <span class="lp-dot lp-dot-yellow"></span>
                            <span class="lp-dot lp-dot-green"></span>
                            <span class="lp-preview-url">aplika-indonesia.web.id</span>
                        </div>
                        <span class="lp-preview-live"><span class="lp-live-dot"></span>Pratinjau Interaktif</span>
                    </div>

                    <div class="lp-role-switcher" role="tablist" aria-label="Pilih simulasi tampilan peran">
                        <button type="button" class="lp-role-tab active" role="tab" aria-selected="true" data-role-target="admin">
                            <i class="bi bi-speedometer2 me-1"></i>Admin TU
                        </button>
                        <button type="button" class="lp-role-tab" role="tab" aria-selected="false" data-role-target="treasurer">
                            <i class="bi bi-wallet2 me-1"></i>Bendahara
                        </button>
                        <button type="button" class="lp-role-tab" role="tab" aria-selected="false" data-role-target="teacher">
                            <i class="bi bi-qr-code-scan me-1"></i>Guru
                        </button>
                        <button type="button" class="lp-role-tab" role="tab" aria-selected="false" data-role-target="student">
                            <i class="bi bi-phone me-1"></i>Siswa
                        </button>
                    </div>

                    <div class="lp-preview-body">
                        {{-- Admin TU View --}}
                        <div class="lp-preview-panel active" data-role-panel="admin" role="tabpanel">
                            <div class="lp-mock-header">
                                <div>
                                    <div class="lp-mock-kicker">Dashboard Operasional &middot; TA {{ $academicYear }}</div>
                                    <div class="lp-mock-title">SMP Nusantara Contoh</div>
                                </div>
                                <span class="lp-mock-badge lp-mock-badge-teal">Aktif</span>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <div class="lp-mock-kpi">
                                        <span class="lp-mock-kpi-label">Siswa Aktif</span>
                                        <strong class="lp-mock-kpi-value">482</strong>
                                        <small class="lp-kpi-up">16 rombel</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="lp-mock-kpi">
                                        <span class="lp-mock-kpi-label">Pendaftar PPDB</span>
                                        <strong class="lp-mock-kpi-value">128</strong>
                                        <small class="lp-kpi-teal">Gel. 1 buka</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="lp-mock-kpi">
                                        <span class="lp-mock-kpi-label">Hadir Hari Ini</span>
                                        <strong class="lp-mock-kpi-value">96,4%</strong>
                                        <small class="lp-kpi-up">Scan QR</small>
                                    </div>
                                </div>
                            </div>
                            <div class="lp-mock-card mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-semibold text-white-90">Tren Kehadiran Mingguan</span>
                                    <span class="lp-mock-chip">Auto Rekap Excel</span>
                                </div>
                                <div class="lp-mini-bars" aria-hidden="true">
                                    <div class="lp-mini-bar"><span style="height: 82%"></span><small>Sen</small></div>
                                    <div class="lp-mini-bar"><span style="height: 91%"></span><small>Sel</small></div>
                                    <div class="lp-mini-bar"><span style="height: 88%"></span><small>Rab</small></div>
                                    <div class="lp-mini-bar"><span style="height: 96%"></span><small>Kam</small></div>
                                    <div class="lp-mini-bar"><span style="height: 94%"></span><small>Jum</small></div>
                                </div>
                            </div>
                            <div class="lp-mock-row">
                                <span><i class="bi bi-file-earmark-check text-teal me-2"></i>Surat Keterangan Aktif #042</span>
                                <span class="lp-mock-tag">Terverifikasi QR</span>
                            </div>
                        </div>

                        {{-- Bendahara View --}}
                        <div class="lp-preview-panel" data-role-panel="treasurer" role="tabpanel">
                            <div class="lp-mock-header">
                                <div>
                                    <div class="lp-mock-kicker">Keuangan &amp; Tagihan SPP</div>
                                    <div class="lp-mock-title">Ringkasan Kas Bulan Ini</div>
                                </div>
                                <span class="lp-mock-badge lp-mock-badge-blue">PDF Resmi</span>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <div class="lp-mock-kpi">
                                        <span class="lp-mock-kpi-label">Penerimaan SPP</span>
                                        <strong class="lp-mock-kpi-value">Rp84,6 jt</strong>
                                        <small class="lp-kpi-up">91% lunas</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="lp-mock-kpi">
                                        <span class="lp-mock-kpi-label">Menunggu Bayar</span>
                                        <strong class="lp-mock-kpi-value">Rp8,2 jt</strong>
                                        <small class="lp-kpi-warn">24 siswa</small>
                                    </div>
                                </div>
                            </div>
                            <div class="lp-mock-list">
                                <div class="lp-mock-row">
                                    <span><i class="bi bi-receipt me-2 text-teal"></i>Aulia Rahman &middot; IX-A</span>
                                    <span class="lp-mock-tag lp-mock-tag-green">Lunas &middot; Kwitansi</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span><i class="bi bi-award me-2 text-warning"></i>Rizky Pratama &middot; VIII-B</span>
                                    <span class="lp-mock-tag">Beasiswa 50%</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span><i class="bi bi-clock-history me-2 text-info"></i>Nabila Putri &middot; VII-C</span>
                                    <span class="lp-mock-tag lp-mock-tag-amber">Cicilan 2/3</span>
                                </div>
                            </div>
                        </div>

                        {{-- Guru View --}}
                        <div class="lp-preview-panel" data-role-panel="teacher" role="tabpanel">
                            <div class="lp-mock-header">
                                <div>
                                    <div class="lp-mock-kicker">Mode Guru &amp; Kiosk QR</div>
                                    <div class="lp-mock-title">Absensi Kelas VIII-A</div>
                                </div>
                                <span class="lp-mock-badge lp-mock-badge-teal">Live Scan</span>
                            </div>
                            <div class="lp-mock-qr-box mb-3">
                                <div class="lp-mock-qr-icon">
                                    <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-white">Scan QR Siswa Berhasil</div>
                                    <div class="small text-white-50">07:08 WIB &middot; Tepat waktu &middot; Tersimpan otomatis</div>
                                </div>
                            </div>
                            <div class="lp-mock-list">
                                <div class="lp-mock-row">
                                    <span><i class="bi bi-envelope-paper me-2 text-warning"></i>Pengajuan Izin Sakit (2)</span>
                                    <span class="lp-mock-tag lp-mock-tag-teal">Setujui 1-Klik</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span><i class="bi bi-journal-check me-2 text-info"></i>Input Nilai Matematika</span>
                                    <span class="lp-mock-tag lp-mock-tag-green">Siap Cetak Raport</span>
                                </div>
                            </div>
                        </div>

                        {{-- Siswa View --}}
                        <div class="lp-preview-panel" data-role-panel="student" role="tabpanel">
                            <div class="lp-mock-phone">
                                <div class="lp-mock-phone-head">
                                    <div>
                                        <div class="small text-white-50">Portal Siswa &middot; PWA</div>
                                        <div class="fw-bold text-white">Halo, Dimas!</div>
                                    </div>
                                    <span class="lp-mock-badge lp-mock-badge-teal">IX-B</span>
                                </div>
                                <div class="lp-mock-phone-grid">
                                    <div class="lp-phone-tile"><i class="bi bi-qr-code text-teal"></i><span>QR Absen</span></div>
                                    <div class="lp-phone-tile"><i class="bi bi-clock text-primary"></i><span>Jadwal</span></div>
                                    <div class="lp-phone-tile"><i class="bi bi-file-earmark-pdf text-danger"></i><span>E-Raport</span></div>
                                    <div class="lp-phone-tile"><i class="bi bi-card-heading text-warning"></i><span>Kartu Ujian</span></div>
                                    <div class="lp-phone-tile"><i class="bi bi-trophy text-success"></i><span>Beasiswa</span></div>
                                    <div class="lp-phone-tile"><i class="bi bi-receipt text-info"></i><span>Tagihan</span></div>
                                </div>
                                <div class="lp-mock-row mt-2">
                                    <span class="small"><i class="bi bi-check2-circle text-teal me-1"></i>SPP Desember: <strong>Lunas</strong></span>
                                    <span class="lp-mock-tag">Unduh PDF</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Trust Facts Strip (grounded in actual codebase capabilities) --}}
        <div class="lp-trust-strip lp-reveal">
            <div class="row g-3 text-center text-md-start align-items-center">
                <div class="col-6 col-md-3">
                    <div class="lp-trust-item">
                        <span class="lp-trust-icon"><i class="bi bi-layers"></i></span>
                        <div>
                            <strong>25+ Fitur</strong>
                            <small>Terbuka sejak Basic</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="lp-trust-item">
                        <span class="lp-trust-icon"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <strong>Multi-Tenant</strong>
                            <small>Isolasi data per sekolah</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="lp-trust-item">
                        <span class="lp-trust-icon"><i class="bi bi-patch-check"></i></span>
                        <div>
                            <strong>QR / HMAC</strong>
                            <small>Verifikasi keaslian PDF</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="lp-trust-item">
                        <span class="lp-trust-icon"><i class="bi bi-phone"></i></span>
                        <div>
                            <strong>Siap PWA</strong>
                            <small>Pasang langsung di HP</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
