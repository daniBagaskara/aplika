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
});
