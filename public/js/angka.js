/*
 * Money inputs (owner decision 2026-12-09): thousands shown with dots while typing
 * (400.000), whole rupiah only (no ,00), right-aligned via the .input-nominal class.
 *
 * - <input data-rupiah name="harga"> : a plain number field. It becomes a formatted text
 *   box; a hidden input takes over its name and holds the plain digits for the server.
 * - <input class="input-nominal">    : a page's own formatted box (it keeps its own hidden
 *   value). It gets the same live format; the page still reads it by removing the dots.
 *
 * window.angkaDari(text) turns "400.000" into 400000 for page scripts.
 */
(function () {
    'use strict';

    var format = function (n) { return new Intl.NumberFormat('id-ID').format(n); };
    var digit = function (text) { return parseInt(String(text == null ? '' : text).replace(/\D/g, ''), 10) || 0; };

    window.angkaDari = digit;

    // Same rule as forms.css, so alignment works even while an old stylesheet is cached.
    var gaya = document.createElement('style');
    gaya.textContent = '.input-nominal{text-align:right;font-variant-numeric:tabular-nums}';
    document.head.appendChild(gaya);

    /** Re-format a box in place, keeping the caret at the same distance from the end. */
    function rapikan(el) {
        var kanan = el.value.length - (el.selectionStart == null ? el.value.length : el.selectionStart);
        var ada = /\d/.test(el.value);
        var n = digit(el.value);
        el.value = ada ? format(n) : '';
        if (document.activeElement === el && el.setSelectionRange) {
            var pos = Math.max(0, el.value.length - kanan);
            el.setSelectionRange(pos, pos);
        }
        if (el._rupiahAsli) el._rupiahAsli.value = ada ? String(n) : '';
        return n;
    }

    /** Turn a plain number field into a formatted box with a hidden raw value. */
    function pasang(el) {
        if (el._rupiahAsli || !el.name) return;
        var asli = document.createElement('input');
        asli.type = 'hidden';
        asli.name = el.name;
        el.removeAttribute('name');
        el.parentNode.insertBefore(asli, el.nextSibling);
        el._rupiahAsli = asli;

        // The server sends machine numbers ("400000.00"): round to whole rupiah.
        var ada = el.value !== '' && !isNaN(parseFloat(el.value));
        var awal = ada ? Math.round(parseFloat(el.value)) : 0;
        el.type = 'text';
        el.setAttribute('inputmode', 'numeric');
        el.setAttribute('autocomplete', 'off');
        el.removeAttribute('step');
        el.removeAttribute('min');
        el.classList.add('input-nominal');
        el.value = ada ? format(awal) : '';
        asli.value = ada ? String(awal) : '';
    }

    function siapkan(akar) {
        (akar || document).querySelectorAll('input[data-rupiah]').forEach(pasang);
    }

    window.pasangRupiah = siapkan;

    // Capture phase: the box is re-formatted before the page's own input handlers read it.
    document.addEventListener('input', function (e) {
        var el = e.target;
        if (el && el.matches && el.matches('input.input-nominal')) rapikan(el);
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { siapkan(); });
    } else {
        siapkan();
    }
})();
