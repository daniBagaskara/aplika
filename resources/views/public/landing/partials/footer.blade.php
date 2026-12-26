{{-- Bottom High-Contrast CTA Banner --}}
<section class="lp-cta-section">
    <div class="container">
        <div class="lp-cta-banner lp-reveal">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="lp-cta-badge">Gratis {{ $trialDays }} Hari &middot; Tanpa Kartu Kredit</span>
                    <h2 class="lp-cta-title mt-2 mb-2">Siap Modernisasi Administrasi Sekolah Anda?</h2>
                    <p class="lp-cta-text mb-0">
                        Hubungi tim Aplika lewat WhatsApp untuk aktivasi akun uji coba sekolah, panduan Setup Cepat 1-Klik, dan sesi demo singkat sesuai jenjang sekolah Anda.
                    </p>
                </div>
                <div class="col-lg-4 d-flex flex-column flex-sm-row flex-lg-column gap-2 justify-content-lg-end">
                    <a href="{{ $whatsappUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn lp-btn-teal lp-btn-lg justify-content-center js-wa-track"
                       data-wa-source="bottom_banner">
                        <i class="bi bi-whatsapp me-2"></i>Coba Gratis via WA
                    </a>
                    <a href="{{ route('login') }}" class="btn lp-btn-glass lp-btn-lg justify-content-center">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Portal Sekolah
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="lp-footer">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom lp-footer-border">
            <div class="col-lg-5">
                <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3">
                    <img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Logo Aplika" class="lp-brand-logo" width="38" height="38">
                    <div>
                        <div class="fw-bold text-white fs-5 lh-1">Aplika</div>
                        <small class="text-white-50">Portal Sekolah Indonesia</small>
                    </div>
                </a>
                <p class="lp-footer-desc mb-3">
                    Platform SaaS <strong>portal sekolah</strong> dan ERP administrasi digital untuk PAUD, TK, SD, SMP, SMA/SMK, serta yayasan multi-unit di Indonesia.
                </p>
                <div class="d-flex flex-wrap gap-3 small">
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="lp-footer-link js-wa-track" data-wa-source="footer_wa">
                        <i class="bi bi-whatsapp me-1 text-teal"></i>{{ $whatsappDisplay }}
                    </a>
                    @if(!empty($seo['contact_email']))
                        <a href="mailto:{{ $seo['contact_email'] }}" class="lp-footer-link">
                            <i class="bi bi-envelope me-1 text-teal"></i>{{ $seo['contact_email'] }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="col-6 col-lg-2 offset-lg-1">
                <h3 class="lp-footer-title">Navigasi</h3>
                <ul class="lp-footer-list">
                    <li><a href="#beranda">Beranda</a></li>
                    <li><a href="#fitur">Fitur Unggulan</a></li>
                    <li><a href="#peran">Untuk Siapa</a></li>
                    <li><a href="#harga">Paket &amp; Harga</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h3 class="lp-footer-title">Solusi Utama</h3>
                <ul class="lp-footer-list">
                    <li><a href="#fitur">PPDB Online</a></li>
                    <li><a href="#fitur">Absensi QR Kiosk</a></li>
                    <li><a href="#fitur">E-Raport &amp; Ujian</a></li>
                    <li><a href="#fitur">Keuangan &amp; SPP</a></li>
                    <li><a href="#fitur">Portal Siswa PWA</a></li>
                </ul>
            </div>

            <div class="col-lg-2">
                <h3 class="lp-footer-title">Akses</h3>
                <ul class="lp-footer-list">
                    <li><a href="{{ route('login') }}">Masuk Portal</a></li>
                    <li><a href="{{ route('password.request') }}">Lupa Kata Sandi</a></li>
                    <li><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="js-wa-track" data-wa-source="footer_demo">Jadwalkan Demo</a></li>
                </ul>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 small text-white-50">
            <div>&copy; {{ date('Y') }} <strong>Aplika</strong> &middot; aplika-indonesia.web.id. Seluruh hak cipta dilindungi.</div>
            <div>Portal Sekolah &amp; Administrasi Digital Terpadu</div>
        </div>
    </div>
</footer>
