(() => {
    'use strict';

    const body = document.body;
    const waNumber = body.dataset.waNumber || '6288980043860';
    const trialDays = parseInt(body.dataset.trialDays || '14', 10);

    const formatIdr = (num) => {
        return new Intl.NumberFormat('id-ID').format(Math.round(num));
    };

    const buildWaUrl = (message) => {
        return `https://wa.me/${waNumber}?text=${encodeURIComponent(message)}`;
    };

    // 1. Sticky navbar state
    const navbar = document.getElementById('lpNavbar');
    if (navbar) {
        const updateNavbar = () => {
            navbar.classList.toggle('is-scrolled', window.scrollY > 18);
        };
        updateNavbar();
        window.addEventListener('scroll', updateNavbar, { passive: true });
    }

    // 2. Scroll reveal (IntersectionObserver)
    const revealEls = document.querySelectorAll('.lp-reveal');
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
        );
        revealEls.forEach((el) => observer.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // 3. Hero interactive role preview switcher
    const roleTabs = document.querySelectorAll('.lp-role-tab');
    const rolePanels = document.querySelectorAll('.lp-preview-panel');
    roleTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.roleTarget;
            roleTabs.forEach((t) => {
                const isActive = t === tab;
                t.classList.toggle('active', isActive);
                t.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            rolePanels.forEach((panel) => {
                panel.classList.toggle('active', panel.dataset.rolePanel === target);
            });
        });
    });

    // 4. Interactive 6-module showcase tabs
    const moduleTabs = document.querySelectorAll('.lp-module-tab');
    const modulePanels = document.querySelectorAll('.lp-module-panel');
    moduleTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.moduleTarget;
            moduleTabs.forEach((t) => {
                const isActive = t === tab;
                t.classList.toggle('active', isActive);
                t.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            modulePanels.forEach((panel) => {
                panel.classList.toggle('active', panel.dataset.modulePanel === target);
            });
        });
    });

    // 5. Pricing billing cycle toggle
    const billingBtns = document.querySelectorAll('.lp-billing-btn');
    const planCards = document.querySelectorAll('.lp-price-card');
    const periodLabels = {
        monthly: 'per bulan',
        semester: 'per semester (6 bulan)',
        annual: 'per tahun (12 bulan)',
    };
    const cycleNames = {
        monthly: 'Bulanan',
        semester: 'Semester',
        annual: 'Tahunan',
    };

    const getPlanData = (code) => {
        const card = document.querySelector(`.lp-price-card[data-plan-code="${code}"]`);
        if (!card) return null;
        return {
            name: card.dataset.planName,
            monthly: Number(card.dataset.monthly || 0),
            semester: Number(card.dataset.semester || 0),
            annual: Number(card.dataset.annual || 0),
        };
    };

    billingBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const cycle = btn.dataset.cycle || 'monthly';
            billingBtns.forEach((b) => {
                const isActive = b === btn;
                b.classList.toggle('active', isActive);
                b.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            planCards.forEach((card) => {
                const price = Number(card.dataset[cycle] || 0);
                const priceEl = card.querySelector('.js-price-number');
                const periodEl = card.querySelector('.js-price-period');
                const savingEl = card.querySelector('.js-price-saving');
                const ctaEl = card.querySelector('.js-plan-cta');
                const planName = card.dataset.planName || '';

                if (priceEl) {
                    priceEl.textContent = formatIdr(price);
                }
                if (periodEl) {
                    periodEl.textContent = periodLabels[cycle] || 'per bulan';
                }
                if (savingEl) {
                    const saveKey = cycle === 'semester' ? 'savingSemester' : cycle === 'annual' ? 'savingAnnual' : '';
                    const pct = saveKey ? Number(card.dataset[saveKey] || 0) : 0;
                    if (pct > 0) {
                        savingEl.textContent = `Hemat ${pct}%`;
                        savingEl.classList.remove('d-none');
                    } else {
                        savingEl.classList.add('d-none');
                    }
                }
                if (ctaEl) {
                    const msg = `Halo Tim Aplika, saya ingin coba gratis ${trialDays} hari & konsultasi Paket ${planName} (${cycleNames[cycle] || 'Bulanan'} - Rp${formatIdr(price)}) untuk sekolah kami.`;
                    ctaEl.setAttribute('href', buildWaUrl(msg));
                }
            });
        });
    });

    // 6. Interactive plan recommender & time-saving calculator
    const studentRange = document.getElementById('lpStudentRange');
    const studentLabel = document.getElementById('lpStudentCountLabel');
    const needPortal = document.getElementById('lpNeedPortal');
    const calcPlanName = document.getElementById('lpCalcPlanName');
    const calcPlanPrice = document.getElementById('lpCalcPlanPrice');
    const calcReason = document.getElementById('lpCalcReason');
    const calcHours = document.getElementById('lpCalcHours');
    const calcWaBtn = document.getElementById('lpCalcWaBtn');

    const updateCalculator = () => {
        if (!studentRange || !needPortal) return;
        const students = Number(studentRange.value || 350);
        const portal = needPortal.checked;

        if (studentLabel) {
            studentLabel.textContent = `${formatIdr(students)} siswa`;
        }

        let code = 'basic';
        let reason = 'Seluruh modul administrasi ERP terbuka penuh tanpa batas data siswa maupun arsip alumni.';
        if (portal) {
            if (students <= 1000) {
                code = 'pro';
                reason = 'Seluruh fitur ERP terbuka + Portal Siswa aktif untuk hingga 1.000 akun siswa.';
            } else {
                code = 'premium';
                reason = 'Seluruh fitur ERP terbuka + Portal Siswa aktif untuk skala besar hingga 5.000 akun siswa.';
            }
        }

        const plan = getPlanData(code) || {
            name: code === 'premium' ? 'Premium' : code === 'pro' ? 'Pro' : 'Basic',
            monthly: code === 'premium' ? 799000 : code === 'pro' ? 399000 : 199000,
        };

        // Estimasi konservatif jam kerja administrasi yang dihemat (rekap absensi, surat, tagihan SPP, raport)
        const baseHours = portal ? 18 : 12;
        const variableHours = Math.round(students / (portal ? 14 : 20));
        const savedHours = Math.min(180, baseHours + variableHours);

        if (calcPlanName) calcPlanName.textContent = plan.name;
        if (calcPlanPrice) calcPlanPrice.innerHTML = `Rp${formatIdr(plan.monthly)}<small>/bln</small>`;
        if (calcReason) calcReason.textContent = reason;
        if (calcHours) calcHours.textContent = `± ${savedHours} jam / bulan`;

        if (calcWaBtn) {
            const portalText = portal ? 'dengan Portal Siswa' : 'tanpa Portal Siswa';
            const msg = `Halo Tim Aplika, sekolah kami memiliki sekitar ${formatIdr(students)} siswa (${portalText}). Dari simulasi website direkomendasikan Paket ${plan.name}. Mohon info aktivasi coba gratis ${trialDays} hari.`;
            calcWaBtn.setAttribute('href', buildWaUrl(msg));
        }
    };

    if (studentRange && needPortal) {
        studentRange.addEventListener('input', updateCalculator);
        needPortal.addEventListener('change', updateCalculator);
        updateCalculator();
    }

    // 7. Optional GA4 event tracking for WhatsApp CTAs
    document.querySelectorAll('.js-wa-track').forEach((link) => {
        link.addEventListener('click', () => {
            if (typeof window.gtag === 'function') {
                window.gtag('event', 'click_whatsapp_cta', {
                    cta_source: link.dataset.waSource || 'unknown',
                });
            }
        });
    });
})();
