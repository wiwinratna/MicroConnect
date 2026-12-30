/*
 * Even column spacing for every table in a .table-responsive box.
 *
 * A full-width table normally hands all its spare width to the column with
 * the longest text, so one column (e.g. "Nama akun") becomes very wide. This
 * measures each column at its natural width and shares the spare width
 * equally between the data columns. The action column of a .tabel-aksi
 * table keeps only the room its buttons need, and so does a leading No. column. A table wider than its box
 * (horizontal scroll) is left as it is.
 */
(function () {
    'use strict';

    function headerRow(table) {
        var head = table.tHead;
        if (!head || head.rows.length !== 1) return null;
        var row = head.rows[0];
        for (var i = 0; i < row.cells.length; i++) {
            if (row.cells[i].colSpan > 1) return null;
        }
        return row.cells.length > 1 ? row : null;
    }

    function rapikan(table) {
        var old = table.querySelector(':scope > colgroup[data-rapi]');
        if (old) old.remove();
        if (!table.offsetParent) return;

        var row = headerRow(table);
        var box = table.parentElement;
        if (!row || !box) return;

        // Natural width: let the table shrink to its content for a moment
        // (stylesheets set width: 100% !important), then put the style back.
        var gaya = table.getAttribute('style');
        table.style.setProperty('width', 'max-content', 'important');
        table.style.setProperty('min-width', '0', 'important');
        var natural = table.offsetWidth;
        var lebar = Array.prototype.map.call(row.cells, function (c) { return c.offsetWidth; });
        if (gaya === null) table.removeAttribute('style'); else table.setAttribute('style', gaya);

        var ruang = box.clientWidth;
        var sisa = ruang - natural;
        if (sisa <= 0) return;

        var aksi = table.classList.contains('tabel-aksi') ? lebar.length - 1 : -1;
        var no = row.cells[0].classList.contains('kol-no') ? 0 : -1; // the number column stays narrow
        var jumlahIsi = lebar.length - (aksi >= 0 ? 1 : 0) - (no >= 0 ? 1 : 0);
        var tambahan = sisa / jumlahIsi;

        var cg = document.createElement('colgroup');
        cg.setAttribute('data-rapi', '');
        lebar.forEach(function (w, i) {
            var col = document.createElement('col');
            col.style.width = (i === aksi || i === no ? w : w + tambahan) + 'px';
            cg.appendChild(col);
        });
        table.insertBefore(cg, table.firstChild);
    }

    function semua() {
        document.querySelectorAll('.table-responsive > .table').forEach(rapikan);
    }

    var tunda;
    function nanti() {
        clearTimeout(tunda);
        tunda = setTimeout(semua, 120);
    }

    document.addEventListener('DOMContentLoaded', semua);
    window.addEventListener('load', semua);
    window.addEventListener('resize', nanti);
    // Tables inside tabs, collapsible blocks or a modal get their size later.
    ['shown.bs.tab', 'shown.bs.collapse', 'shown.bs.modal', 'toggle'].forEach(function (ev) {
        document.addEventListener(ev, nanti, true);
    });
    // The "Aa" button switches the text size with a class on <html>.
    new MutationObserver(nanti).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    // Opening or closing the sidebar changes the room for the content.
    document.addEventListener('transitionend', function (e) {
        if (e.target.classList && e.target.classList.contains('sidebar')) nanti();
    }, true);
})();
