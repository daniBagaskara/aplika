window.aplikaToken = function (name, fallback) {
    const val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return val || fallback || '';
};

document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('aplikaSidebarToggle');
    const sidebar = document.getElementById('aplikaSidebar');
    const backdrop = document.getElementById('aplikaBackdrop');

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            if (backdrop) backdrop.classList.toggle('show');
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    if (window.jQuery) {
        const $ = window.jQuery;

        if ($.fn.select2) {
            $('.js-select2').each(function () {
                const $el = $(this);
                $el.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: $el.data('placeholder') || 'Pilih opsi...',
                    allowClear: Boolean($el.data('allow-clear')),
                });
            });

            $(document).on('select2:open', function () {
                const searchField = document.querySelector('.select2-container--open .select2-search__field');
                if (searchField) {
                    searchField.focus();
                }
            });
        }

        if ($.fn.DataTable) {
            $('.js-datatable').each(function () {
                const $table = $(this);
                if ($.fn.DataTable.isDataTable(this)) {
                    return;
                }
                $table.DataTable({
                    pageLength: Number($table.data('page-length')) || 15,
                    lengthMenu: [10, 15, 25, 50],
                    order: [],
                    columnDefs: [
                        { orderable: false, targets: 'no-sort' },
                    ],
                    language: {
                        search: 'Cari',
                        searchPlaceholder: 'Ketik kata kunci...',
                        lengthMenu: '_MENU_ baris',
                        info: '_START_–_END_ dari _TOTAL_ data',
                        infoEmpty: 'Tidak ada data',
                        infoFiltered: '(dari _MAX_)',
                        zeroRecords: 'Tidak ada data yang cocok',
                        paginate: {
                            first: 'Awal',
                            last: 'Akhir',
                            next: 'Berikutnya',
                            previous: 'Sebelumnya',
                        },
                    },
                });
            });
        }
    }

    // 24-hour Indonesian time inputs (HH:MM, zero AM/PM regardless of OS locale)
    document.querySelectorAll('.js-time-24h').forEach(function (input) {
        input.addEventListener('input', function () {
            const digits = input.value.replace(/\D+/g, '').slice(0, 4);
            input.value = digits.length > 2 ? digits.slice(0, 2) + ':' + digits.slice(2) : digits;
        });

        input.addEventListener('blur', function () {
            const raw = input.value.trim();
            if (!raw) return;
            const match = raw.match(/^(\d{1,2}):?(\d{2})$/);
            if (match) {
                const h = Math.min(23, Math.max(0, parseInt(match[1], 10)));
                const m = Math.min(59, Math.max(0, parseInt(match[2], 10)));
                input.value = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
            }
        });
    });

    // Real-time Indonesian clock widgets (.js-live-clock and .js-live-date)
    const clockNodes = document.querySelectorAll('.js-live-clock');
    const dateNodes = document.querySelectorAll('.js-live-date');
    if (clockNodes.length || dateNodes.length) {
        const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const tickClock = function () {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            const timeStr = hh + ':' + mm + ':' + ss;
            const dateStr = dayNames[now.getDay()] + ', ' + now.getDate() + ' ' + monthNames[now.getMonth()] + ' ' + now.getFullYear();
            clockNodes.forEach(function (el) { el.textContent = timeStr; });
            dateNodes.forEach(function (el) { el.textContent = dateStr; });
        };
        tickClock();
        setInterval(tickClock, 1000);
    }

    // PWA Service Worker registration & Install prompt
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }

    let deferredInstallPrompt = null;
    const installBtns = document.querySelectorAll('.js-pwa-install-btn');
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredInstallPrompt = event;
        installBtns.forEach(function (btn) { btn.classList.remove('d-none'); });
    });

    installBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!deferredInstallPrompt) return;
            deferredInstallPrompt.prompt();
            deferredInstallPrompt.userChoice.finally(function () {
                deferredInstallPrompt = null;
                installBtns.forEach(function (b) { b.classList.add('d-none'); });
            });
        });
    });

    window.addEventListener('appinstalled', function () {
        installBtns.forEach(function (btn) { btn.classList.add('d-none'); });
    });

    // Teacher account mode toggle on create/edit teacher form
    const teacherAccSelect = document.getElementById('teacherAccountMode');
    if (teacherAccSelect) {
        const existingWrap = document.getElementById('accountExistingWrap');
        const createWrap = document.getElementById('accountCreateWrap');
        const syncTeacherAccount = function () {
            const val = teacherAccSelect.value;
            if (existingWrap) existingWrap.classList.toggle('d-none', val !== 'existing');
            if (createWrap) createWrap.classList.toggle('d-none', val !== 'create');
        };
        syncTeacherAccount();
        teacherAccSelect.addEventListener('change', syncTeacherAccount);
    }

    // 1-click school GPS coordinate detection on Profil Sekolah
    const detectLocBtn = document.getElementById('btn-detect-school-loc');
    if (detectLocBtn) {
        detectLocBtn.addEventListener('click', function () {
            if (!('geolocation' in navigator)) {
                alert('Browser tidak mendukung deteksi lokasi GPS.');
                return;
            }
            const originalHtml = detectLocBtn.innerHTML;
            detectLocBtn.disabled = true;
            detectLocBtn.textContent = '...';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    const latInput = document.getElementById('school_lat_input');
                    const lngInput = document.getElementById('school_lng_input');
                    if (latInput) latInput.value = pos.coords.latitude.toFixed(7);
                    if (lngInput) lngInput.value = pos.coords.longitude.toFixed(7);
                    detectLocBtn.disabled = false;
                    detectLocBtn.innerHTML = originalHtml;
                },
                function () {
                    alert('Gagal membaca lokasi GPS. Pastikan izin lokasi browser aktif.');
                    detectLocBtn.disabled = false;
                    detectLocBtn.innerHTML = originalHtml;
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    }

    // Onboarding checklist card dismiss (persisted per school in localStorage)
    const onboardingCard = document.getElementById('onboardingChecklistCard');
    const dismissOnboardingBtn = document.getElementById('dismissOnboardingCard');
    if (onboardingCard) {
        const storageKey = 'aplika_hide_onboarding_' + (onboardingCard.dataset.schoolId || '0');
        if (localStorage.getItem(storageKey) === '1') {
            onboardingCard.classList.add('d-none');
        }
        if (dismissOnboardingBtn) {
            dismissOnboardingBtn.addEventListener('click', function () {
                localStorage.setItem(storageKey, '1');
                onboardingCard.classList.add('d-none');
            });
        }
    }

    // Quick Menu Search (Ctrl+K / Cmd+K) indexing visible sidebar links
    const qsBtn = document.getElementById('aplikaQuickSearchBtn');
    const qsModalEl = document.getElementById('aplikaQuickSearchModal');
    const qsInput = document.getElementById('aplikaQuickSearchInput');
    const qsResults = document.getElementById('aplikaQuickSearchResults');
    if (qsModalEl && qsInput && qsResults && window.bootstrap) {
        const qsModal = new window.bootstrap.Modal(qsModalEl);
        let menuItems = [];
        let activeIdx = 0;

        function collectMenuItems() {
            const links = document.querySelectorAll('#aplikaSidebar a.aplika-nav-link');
            menuItems = Array.from(links).map(function (a) {
                const labelEl = a.querySelector('.aplika-nav-label span');
                const iconEl = a.querySelector('.aplika-nav-label i');
                return {
                    title: (labelEl ? labelEl.textContent : a.textContent).trim(),
                    href: a.getAttribute('href'),
                    icon: iconEl ? iconEl.className : 'bi bi-arrow-right',
                    keywords: (a.getAttribute('data-keywords') || '').toLowerCase(),
                };
            }).filter(function (item) { return item.href && item.href !== '#'; });
        }

        function renderSearch(query) {
            const q = (query || '').trim().toLowerCase();
            const filtered = q === ''
                ? menuItems
                : menuItems.filter(function (item) {
                    return item.title.toLowerCase().includes(q) || item.keywords.includes(q);
                });

            activeIdx = 0;
            if (!filtered.length) {
                qsResults.innerHTML = '<div class="p-4 text-center text-muted small">Menu tidak ditemukan. Coba kata kunci lain.</div>';
                return;
            }

            qsResults.innerHTML = '';
            filtered.forEach(function (item, idx) {
                const a = document.createElement('a');
                a.href = item.href;
                a.className = 'list-group-item list-group-item-action d-flex align-items-center justify-content-between py-2 px-3' + (idx === 0 ? ' active' : '');
                const left = document.createElement('span');
                left.className = 'd-flex align-items-center gap-2';
                const ic = document.createElement('i');
                ic.className = item.icon;
                const txt = document.createElement('span');
                txt.textContent = item.title;
                left.appendChild(ic);
                left.appendChild(txt);
                a.appendChild(left);
                qsResults.appendChild(a);
            });
        }

        function openQuickSearch() {
            if (!menuItems.length) collectMenuItems();
            qsInput.value = '';
            renderSearch('');
            qsModal.show();
        }

        qsModalEl.addEventListener('shown.bs.modal', function () {
            qsInput.focus();
        });

        if (qsBtn) qsBtn.addEventListener('click', openQuickSearch);

        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                openQuickSearch();
            }
        });

        qsInput.addEventListener('input', function () {
            renderSearch(qsInput.value);
        });

        qsInput.addEventListener('keydown', function (e) {
            const rows = qsResults.querySelectorAll('a.list-group-item');
            if (!rows.length) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                rows[activeIdx]?.classList.remove('active');
                activeIdx = (activeIdx + 1) % rows.length;
                rows[activeIdx]?.classList.add('active');
                rows[activeIdx]?.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                rows[activeIdx]?.classList.remove('active');
                activeIdx = (activeIdx - 1 + rows.length) % rows.length;
                rows[activeIdx]?.classList.add('active');
                rows[activeIdx]?.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                rows[activeIdx]?.click();
            }
        });
    }

    // Native PDF download in PWA standalone & mobile browsers:
    // Appends ?download=1 so server returns Content-Disposition: attachment
    // and Android/iOS downloads cleanly instead of trapping the user in inline preview.
    const isStandalonePwa = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
        || window.navigator.standalone === true;
    const isMobileUa = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '');

    if (isStandalonePwa || isMobileUa) {
        document.addEventListener('click', function (event) {
            const link = event.target.closest('a[href]');
            if (!link) return;
            const rawHref = link.getAttribute('href');
            if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:')) return;

            let parsed;
            try {
                parsed = new URL(link.href, window.location.origin);
            } catch (e) {
                return;
            }

            if (parsed.origin !== window.location.origin) return;

            const path = parsed.pathname.toLowerCase();
            const isPdfRoute = path.endsWith('/pdf')
                || path.endsWith('-pdf')
                || path.includes('/invoice-pdf')
                || path.includes('/receipt-pdf')
                || path.includes('/bukti/');

            if (!isPdfRoute) return;

            event.preventDefault();
            parsed.searchParams.set('download', '1');

            const tmp = document.createElement('a');
            tmp.href = parsed.toString();
            tmp.setAttribute('download', '');
            tmp.style.display = 'none';
            document.body.appendChild(tmp);
            tmp.click();
            setTimeout(function () { tmp.remove(); }, 1000);
        });
    }
});
