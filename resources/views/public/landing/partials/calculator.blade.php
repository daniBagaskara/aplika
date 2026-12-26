<section class="lp-section lp-section-alt" id="kalkulator">
    <div class="container">
        <div class="lp-calc-card lp-reveal">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <span class="lp-eyebrow">Simulasi Cepat</span>
                    <h2 class="lp-section-title mb-2">Hitung Rekomendasi Paket &amp; Waktu Kerja yang Dihemat</h2>
                    <p class="text-muted mb-4">
                        Geser jumlah siswa aktif dan tentukan apakah sekolah membutuhkan Portal Siswa. Kami rekomendasikan paket terbaik beserta estimasi penghematan jam administrasi TU per bulan.
                    </p>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-end mb-2">
                            <label for="lpStudentRange" class="form-label fw-semibold mb-0">Jumlah Siswa Aktif</label>
                            <span class="lp-calc-count tabular-nums" id="lpStudentCountLabel">350 siswa</span>
                        </div>
                        <input type="range"
                               class="form-range lp-range"
                               id="lpStudentRange"
                               min="50"
                               max="3000"
                               step="50"
                               value="350">
                        <div class="d-flex justify-content-between small text-muted mt-1">
                            <span>50</span>
                            <span>500</span>
                            <span>1.000</span>
                            <span>2.000</span>
                            <span>3.000</span>
                        </div>
                    </div>

                    <div class="lp-calc-switch-box">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input mt-0" type="checkbox" role="switch" id="lpNeedPortal" checked>
                            <label class="form-check-label fw-semibold" for="lpNeedPortal">
                                Aktifkan Portal Siswa (QR Absen, Jadwal, Nilai &amp; Tagihan di HP)
                            </label>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="lp-calc-result">
                        <div class="small text-white-50 mb-1">Rekomendasi Paket Aplika</div>
                        <div class="d-flex align-items-baseline justify-content-between gap-2 mb-3">
                            <strong class="lp-calc-plan-name" id="lpCalcPlanName">Pro</strong>
                            <span class="lp-calc-plan-price tabular-nums" id="lpCalcPlanPrice">Rp399.000<small>/bln</small></span>
                        </div>
                        <div class="lp-calc-reason mb-3" id="lpCalcReason">
                            Seluruh fitur ERP terbuka + Portal Siswa aktif untuk hingga 1.000 akun siswa.
                        </div>
                        <div class="lp-calc-saving-box mb-4">
                            <i class="bi bi-clock-history text-teal fs-4" aria-hidden="true"></i>
                            <div>
                                <div class="small text-white-50">Estimasi waktu TU yang dihemat</div>
                                <strong class="tabular-nums fs-5 text-white" id="lpCalcHours">± 42 jam / bulan</strong>
                            </div>
                        </div>
                        <a href="{{ $whatsappUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           id="lpCalcWaBtn"
                           class="btn lp-btn-teal w-100 py-2 js-wa-track"
                           data-wa-source="calculator_cta">
                            <i class="bi bi-whatsapp me-2"></i>Klaim Uji Coba Paket Ini
                        </a>
                        <div class="text-center small text-white-50 mt-2">
                            Konsultasi langsung dengan tim Aplika di <span class="text-white">{{ $whatsappDisplay }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
