<section class="lp-section" id="harga">
    <div class="container">
        <div class="lp-section-head text-center lp-reveal">
            <span class="lp-eyebrow">Harga Transparan</span>
            <h2 class="lp-section-title">Semua Modul ERP Terbuka Sejak Paket Basic</h2>
            <p class="lp-section-desc">
                Tanpa batas jumlah data siswa, staf, maupun arsip alumni. Pilih paket sesuai kebutuhan akses Portal Siswa sekolah Anda.
            </p>
        </div>

        {{-- Billing Cycle Toggle --}}
        <div class="d-flex justify-content-center mb-5 lp-reveal">
            <div class="lp-billing-toggle" role="tablist" aria-label="Pilih siklus pembayaran">
                <button type="button" class="lp-billing-btn active" role="tab" aria-selected="true" data-cycle="monthly">
                    Bulanan
                </button>
                <button type="button" class="lp-billing-btn" role="tab" aria-selected="false" data-cycle="semester">
                    Semester
                    <span class="lp-save-badge">Hemat</span>
                </button>
                <button type="button" class="lp-billing-btn" role="tab" aria-selected="false" data-cycle="annual">
                    Tahunan
                    <span class="lp-save-badge lp-save-badge-hot">Hemat 17%</span>
                </button>
            </div>
        </div>

        <div class="row g-4 justify-content-center align-items-stretch lp-reveal">
            @foreach($plans as $plan)
                @php
                    $waPlanMsg = "Halo Tim Aplika, saya ingin coba gratis {$trialDays} hari & konsultasi Paket {$plan['name']} untuk sekolah kami.";
                    $waPlanUrl = 'https://wa.me/'.$whatsappNumber.'?text='.rawurlencode($waPlanMsg);
                    $accountLimitLabel = $plan['max_student_accounts'] > 0
                        ? 'Hingga '.number_format($plan['max_student_accounts'], 0, ',', '.').' akun siswa aktif'
                        : 'Tidak termasuk Portal Siswa';
                @endphp
                <div class="col-md-6 col-lg-4">
                    <article class="lp-price-card {{ $plan['is_popular'] ? 'is-popular' : '' }}"
                             data-plan-code="{{ $plan['code'] }}"
                             data-plan-name="{{ $plan['name'] }}"
                             data-monthly="{{ $plan['monthly_price'] }}"
                             data-semester="{{ $plan['semester_price'] }}"
                             data-annual="{{ $plan['annual_price'] }}"
                             data-saving-semester="{{ $plan['semester_saving_pct'] }}"
                             data-saving-annual="{{ $plan['annual_saving_pct'] }}">
                        @if($plan['is_popular'])
                            <div class="lp-popular-ribbon"><i class="bi bi-stars me-1"></i>Paling Populer</div>
                        @endif

                        <div class="lp-price-head">
                            <h3 class="lp-plan-name">{{ $plan['name'] }}</h3>
                            <p class="lp-plan-desc">{{ $plan['description'] }}</p>
                        </div>

                        <div class="lp-price-amount-wrap">
                            <div class="lp-price-value">
                                <span class="lp-price-rp">Rp</span>
                                <span class="js-price-number tabular-nums">{{ number_format($plan['monthly_price'], 0, ',', '.') }}</span>
                            </div>
                            <div class="lp-price-meta">
                                <span class="js-price-period">per bulan</span>
                                <span class="lp-price-saving d-none js-price-saving"></span>
                            </div>
                        </div>

                        <ul class="lp-plan-features">
                            <li><i class="bi bi-check-circle-fill text-teal"></i><span><strong>Full akses</strong> seluruh modul administrasi ERP</span></li>
                            <li><i class="bi bi-check-circle-fill text-teal"></i><span>Data siswa, guru, staf &amp; arsip alumni tanpa batas</span></li>
                            <li><i class="bi bi-check-circle-fill text-teal"></i><span>PPDB online, Absensi QR, E-Raport, SPP, Surat &amp; Aset</span></li>
                            <li><i class="bi bi-check-circle-fill text-teal"></i><span>Verifikasi keaslian dokumen PDF (QR / HMAC)</span></li>
                            <li class="{{ $plan['allows_student_portal'] ? '' : 'is-muted' }}">
                                <i class="bi {{ $plan['allows_student_portal'] ? 'bi-check-circle-fill text-teal' : 'bi-dash-circle text-muted' }}"></i>
                                <span>
                                    @if($plan['allows_student_portal'])
                                        <strong>Portal Siswa (PWA)</strong> &middot; {{ $accountLimitLabel }}
                                    @else
                                        {{ $accountLimitLabel }}
                                    @endif
                                </span>
                            </li>
                        </ul>

                        <a href="{{ $waPlanUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn {{ $plan['is_popular'] ? 'lp-btn-primary' : 'lp-btn-outline' }} w-100 py-2 js-wa-track js-plan-cta"
                           data-wa-source="pricing_{{ $plan['code'] }}">
                            <i class="bi bi-whatsapp me-1"></i> Pilih &amp; Coba Gratis
                        </a>
                    </article>
                </div>
            @endforeach
        </div>

        {{-- Collapsible Comparison Table --}}
        <div class="text-center mt-4 lp-reveal">
            <button class="btn lp-btn-ghost lp-compare-toggle"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#lpCompareTable"
                    aria-expanded="false"
                    aria-controls="lpCompareTable">
                <i class="bi bi-table me-1"></i> Lihat perbandingan lengkap fitur <i class="bi bi-chevron-down ms-1 lp-chevron"></i>
            </button>
        </div>

        <div class="collapse mt-3" id="lpCompareTable">
            <div class="lp-compare-wrap">
                <div class="table-responsive">
                    <table class="table lp-compare-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Modul / Fitur</th>
                                <th class="text-center">Basic</th>
                                <th class="text-center lp-col-popular">Pro</th>
                                <th class="text-center">Premium</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>PPDB Mandiri &amp; Multi-Gelombang + Verifikasi Berkas</td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center lp-col-popular"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                            </tr>
                            <tr>
                                <td>Data Induk, Impor/Ekspor Excel, Mutasi &amp; Arsip Alumni</td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center lp-col-popular"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                            </tr>
                            <tr>
                                <td>Absensi QR Kiosk, Perizinan Online &amp; Rekap Matriks Excel</td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center lp-col-popular"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                            </tr>
                            <tr>
                                <td>Jadwal, Nilai, E-Raport PDF, Ujian &amp; Kartu Ujian Bulk</td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center lp-col-popular"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                            </tr>
                            <tr>
                                <td>Keuangan SPP, Cicilan, Beasiswa, Invoice &amp; Kwitansi QR</td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center lp-col-popular"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                            </tr>
                            <tr>
                                <td>Surat-Menyurat Template Mandiri, Inventaris &amp; Multi-Unit</td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center lp-col-popular"><i class="bi bi-check-lg text-teal"></i></td>
                                <td class="text-center"><i class="bi bi-check-lg text-teal"></i></td>
                            </tr>
                            <tr>
                                <td><strong>Portal Siswa (PWA di HP)</strong></td>
                                <td class="text-center text-muted">&mdash;</td>
                                <td class="text-center lp-col-popular"><strong>s/d 1.000 siswa</strong></td>
                                <td class="text-center"><strong>s/d 5.000 siswa</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
