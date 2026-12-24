/*
 * Indonesian date picker for every <input type="date">.
 *
 * Native date inputs show the date in the browser's language (11/29/2026 on
 * an English browser). This turns them into a flatpickr calendar that always
 * shows the month name ("1 Des 2026"), like the rest of the application. A date
 * may be picked or typed, as "1 Des 2026" or 01/12/2026. The submitted value
 * stays Y-m-d, so controllers and validation are unchanged.
 * Month inputs (type="month") are left native: the bundled flatpickr has no
 * month picker.
 */
(function () {
    'use strict';

    var LOCALE = {
        weekdays: {
            shorthand: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
            longhand: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
        },
        months: {
            shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'],
            longhand: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus',
                'September', 'Oktober', 'November', 'Desember']
        },
        firstDayOfWeek: 1,
        rangeSeparator: ' sampai ',
        weekAbbreviation: 'Mg',
        scrollTitle: 'Gulir untuk mengubah',
        toggleTitle: 'Klik untuk mengganti',
        time_24hr: true
    };
    window.MINECT_LOCALE_ID = LOCALE;

    // Reads "1 Des 2026", "1 Desember 2026", 01/12/2026 (day first) and Y-m-d.
    function parseTanggal(text) {
        var s = String(text).trim();
        var m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
        if (m) return buat(+m[1], +m[2] - 1, +m[3]);
        m = s.match(/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/);
        if (m) return buat(+m[3], +m[2] - 1, +m[1]);
        m = s.match(/^(\d{1,2})\s+([a-z]{3,})\.?\s+(\d{4})$/i);
        if (!m) return undefined;
        var nama = m[2].toLowerCase();
        var bulan = LOCALE.months.longhand.findIndex(function (panjang, i) {
            return nama === LOCALE.months.shorthand[i].toLowerCase()
                || panjang.toLowerCase().indexOf(nama) === 0;
        });
        return bulan < 0 ? undefined : buat(+m[3], bulan, +m[1]);
    }

    // Rejects impossible dates such as 31 Feb instead of rolling them over.
    function buat(tahun, bulan, hari) {
        var d = new Date(tahun, bulan, hari);
        return d.getMonth() === bulan && d.getDate() === hari ? d : undefined;
    }

    // Keep the visible input in step when page scripts change the original
    // (for example a due date that becomes required for partial payments).
    function mirror(input, fp) {
        var alt = fp.altInput;
        var sync = function () {
            alt.required = input.hasAttribute('required');
            alt.disabled = input.disabled;
            if (input.getAttribute('min')) fp.set('minDate', input.getAttribute('min'));
            if (input.getAttribute('max')) fp.set('maxDate', input.getAttribute('max'));
        };
        sync();
        new MutationObserver(sync).observe(input, {
            attributes: true, attributeFilter: ['required', 'disabled', 'min', 'max']
        });
    }

    function enhance(input) {
        if (input._flatpickr || input.dataset.tanggalNative !== undefined || typeof window.flatpickr !== 'function') {
            return;
        }
        var fp = window.flatpickr(input, {
            locale: LOCALE,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'j M Y',
            allowInput: true,
            parseDate: parseTanggal,
            // An unreadable date is cleared, so "required" catches it on submit.
            errorHandler: function () {},
            disableMobile: true,
            minDate: input.getAttribute('min') || null,
            maxDate: input.getAttribute('max') || null,
            // Inside a modal <dialog> the calendar must live next to the input,
            // otherwise it is hidden behind the dialog's top layer.
            static: !!input.closest('dialog')
        });
        if (!fp || !fp.altInput) return;
        fp.altInput.placeholder = 'Pilih tanggal';
        fp.altInput.setAttribute('autocomplete', 'off');
        mirror(input, fp);
    }

    function enhanceAll(root) {
        (root || document).querySelectorAll('input[type="date"]').forEach(enhance);
    }

    // Static pickers (inside dialogs) must keep the field full width, and the
    // dialog must let the calendar overflow instead of clipping it.
    function addStyle() {
        var css = '.flatpickr-wrapper{display:block;width:100%}'
            + 'dialog[open]:has(.flatpickr-wrapper){overflow:visible}';
        var el = document.createElement('style');
        el.textContent = css;
        document.head.appendChild(el);
    }

    document.addEventListener('DOMContentLoaded', function () {
        addStyle();
        enhanceAll(document);
        // Rows added later (for example "+ Tambah baris") get the picker too.
        new MutationObserver(function (records) {
            records.forEach(function (r) {
                r.addedNodes.forEach(function (n) {
                    if (n.nodeType !== 1) return;
                    if (n.matches && n.matches('input[type="date"]')) enhance(n);
                    else if (n.querySelectorAll) enhanceAll(n);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    });
})();
