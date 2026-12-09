/*
 * Indonesian date picker for every <input type="date">.
 *
 * Native date inputs show the date in the browser's language (11/29/2026 on
 * an English browser). This turns them into a flatpickr calendar that always
 * shows dd/mm/yyyy with Indonesian month and day names. The submitted value
 * stays Y-m-d, so controllers and validation are unchanged.
 * A field may ask for another display with data-tanggal-format (flatpickr
 * tokens, e.g. "d M Y" gives "01 Des 2026"); such a field is picked, not typed.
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
            shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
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
        var format = input.dataset.tanggalFormat || '';
        var fp = window.flatpickr(input, {
            locale: LOCALE,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: format || 'd/m/Y',
            allowInput: !format,
            disableMobile: true,
            minDate: input.getAttribute('min') || null,
            maxDate: input.getAttribute('max') || null,
            // Inside a modal <dialog> the calendar must live next to the input,
            // otherwise it is hidden behind the dialog's top layer.
            static: !!input.closest('dialog')
        });
        if (!fp || !fp.altInput) return;
        fp.altInput.placeholder = format ? 'Pilih tanggal' : 'hh/bb/tttt';
        if (!format) fp.altInput.setAttribute('inputmode', 'numeric');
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
