<header class="lp-navbar-wrap" id="lpNavbar">
    <nav class="navbar navbar-expand-lg lp-navbar" aria-label="Navigasi utama">
        <div class="container">
            <a class="lp-brand" href="{{ route('home') }}" aria-label="Aplika — Portal Sekolah">
                <img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Logo Aplika" class="lp-brand-logo" width="38" height="38">
                <span class="lp-brand-text">
                    <span class="lp-brand-name">Aplika</span>
                    <span class="lp-brand-tag">Portal Sekolah</span>
                </span>
            </a>

            <button class="navbar-toggler lp-toggler border-0 shadow-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#lpMobileNav"
                    aria-controls="lpMobileNav"
                    aria-label="Buka menu navigasi">
                <i class="bi bi-list fs-2" aria-hidden="true"></i>
            </button>

            <div class="collapse navbar-collapse justify-content-between" id="lpDesktopNav">
                <ul class="navbar-nav mx-auto gap-lg-1">
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#peran">Untuk Siapa</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#harga">Harga</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#kalkulator">Estimasi</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#faq">FAQ</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('login') }}" class="btn lp-btn-ghost">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Masuk
                    </a>
                    <a href="{{ $whatsappUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn lp-btn-primary js-wa-track"
                       data-wa-source="navbar_cta">
                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Coba Gratis
                    </a>
                </div>
            </div>
        </div>
    </nav>
</header>

{{-- Offcanvas Mobile Navigation --}}
<div class="offcanvas offcanvas-end lp-offcanvas" tabindex="-1" id="lpMobileNav" aria-labelledby="lpMobileNavLabel">
    <div class="offcanvas-header border-bottom">
        <div class="d-flex align-items-center gap-2" id="lpMobileNavLabel">
            <img src="{{ asset('assets/images/aplika-logo.jpg') }}" alt="Logo Aplika" class="lp-brand-logo" width="34" height="34">
            <div>
                <div class="fw-bold lh-1 text-dark">Aplika</div>
                <small class="text-muted">Portal Sekolah</small>
            </div>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between">
        <ul class="nav flex-column gap-1 lp-mobile-links">
            <li><a class="nav-link" href="#fitur" data-bs-dismiss="offcanvas"><i class="bi bi-grid me-2"></i>Fitur Unggulan</a></li>
            <li><a class="nav-link" href="#peran" data-bs-dismiss="offcanvas"><i class="bi bi-people me-2"></i>Untuk Semua Peran</a></li>
            <li><a class="nav-link" href="#harga" data-bs-dismiss="offcanvas"><i class="bi bi-tag me-2"></i>Paket &amp; Harga</a></li>
            <li><a class="nav-link" href="#kalkulator" data-bs-dismiss="offcanvas"><i class="bi bi-calculator me-2"></i>Estimasi Paket</a></li>
            <li><a class="nav-link" href="#faq" data-bs-dismiss="offcanvas"><i class="bi bi-question-circle me-2"></i>Pertanyaan Umum</a></li>
        </ul>
        <div class="d-grid gap-2 pt-3 border-top">
            <a href="{{ route('login') }}" class="btn lp-btn-outline w-100 py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Akun Sekolah
            </a>
            <a href="{{ $whatsappUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="btn lp-btn-primary w-100 py-2 js-wa-track"
               data-wa-source="mobile_nav_cta">
                <i class="bi bi-whatsapp me-1"></i> Coba Gratis {{ $trialDays }} Hari
            </a>
        </div>
    </div>
</div>
