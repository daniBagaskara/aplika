<section class="lp-section" id="faq">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4 lp-reveal">
                <span class="lp-eyebrow">Pertanyaan Umum</span>
                <h2 class="lp-section-title">Hal yang Sering Ditanyakan Sekolah</h2>
                <p class="text-muted mb-4">
                    Masih punya pertanyaan soal implementasi, impor data Excel, atau keamanan data multi-tenant Aplika?
                </p>
                <a href="{{ $whatsappUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn lp-btn-outline js-wa-track"
                   data-wa-source="faq_cta">
                    <i class="bi bi-whatsapp me-1"></i> Tanya Langsung via WA
                </a>
            </div>

            <div class="col-lg-8 lp-reveal">
                <div class="accordion lp-accordion" id="lpFaqAccordion">
                    @foreach($faqs as $idx => $item)
                        <div class="accordion-item">
                            <h3 class="accordion-header" id="faqHeading{{ $idx }}">
                                <button class="accordion-button {{ $idx === 0 ? '' : 'collapsed' }}"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#faqCollapse{{ $idx }}"
                                        aria-expanded="{{ $idx === 0 ? 'true' : 'false' }}"
                                        aria-controls="faqCollapse{{ $idx }}">
                                    {{ $item['q'] }}
                                </button>
                            </h3>
                            <div id="faqCollapse{{ $idx }}"
                                 class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}"
                                 aria-labelledby="faqHeading{{ $idx }}"
                                 data-bs-parent="#lpFaqAccordion">
                                <div class="accordion-body">
                                    {{ $item['a'] }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
