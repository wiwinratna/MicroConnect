{{-- Purchase form behaviour: item picker (materials via search, bought-ready products from the
     page), live subtotals, and the same row checks as the server before submitting. --}}
@push('scripts')
<style>
/* Let the item dropdown hang below the table instead of being clipped by it */
@media (min-width: 768px) { .pembelian-detail.table-responsive { overflow: visible; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('form-pembelian');
    if (!form) return; // no material module and no bought-ready product: guide only

    const tableBody    = document.querySelector('#detail-table tbody');
    const btnAddRow    = document.getElementById('btn-add-row');
    const grandTotalEl = document.getElementById('grand-total');
    const galatEl      = document.getElementById('pembelian-galat');
    const bolehBahan   = @json($bolehBahan);
    const searchUrl    = '{{ $bolehBahan ? route("umkm.bahan.search") : "" }}';
    const tambahBahanUrl  = '{{ $bolehBahan ? route("umkm.bahan.create") : "" }}';
    const tambahProdukUrl = '{{ route("umkm.produk.create") }}';
    const produkDibeli = @json($produkDibeli);

    const formatNumber = num => new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
    const hargaDari = row => {
        const el = row.querySelector('.harga-input');
        return parseFloat((el?.dataset?.raw || el?.value || '').replace(/\D/g, '')) || 0;
    };

    function recalcTotal() {
        let total = 0;
        tableBody.querySelectorAll('.detail-row').forEach(row => {
            total += (parseFloat(row.querySelector('.qty-input')?.value) || 0) * hargaDari(row);
        });
        grandTotalEl.textContent = formatNumber(total);
    }

    function recalcRow(row) {
        const subtotal = (parseFloat(row.querySelector('.qty-input')?.value) || 0) * hargaDari(row);
        row.querySelector('.subtotal-text').textContent = subtotal > 0 ? formatNumber(subtotal) : '—';
        recalcTotal();
    }

    function judulGrup(panel, teks) {
        const h = document.createElement('div');
        h.className = 'list-group-item small fw-semibold text-muted bg-light py-1';
        h.textContent = teks;
        panel.appendChild(h);
    }

    // Nothing matched: point to the master data where the item can be added.
    function pesanTidakAda(panel, q) {
        const box = document.createElement('div');
        box.className = 'list-group-item small text-muted bg-light';
        const teks = document.createElement('div');
        teks.textContent = '"' + q + '" belum ada di master data.';
        box.appendChild(teks);
        [[tambahBahanUrl, '+ Tambah bahan'], [tambahProdukUrl, '+ Tambah produk (dibeli jadi)']].forEach(([url, label]) => {
            if (!url) return;
            const a = document.createElement('a');
            a.href = url; a.textContent = label; a.className = 'fw-semibold me-3';
            box.appendChild(a);
        });
        panel.appendChild(box);
        panel.style.display = 'block';
    }

    function setupPilihBarang(row) {
        const input   = row.querySelector('.bahan-search-input');
        const hBahan  = row.querySelector('.bahan-id-hidden');
        const hProduk = row.querySelector('.produk-id-hidden');
        const panel   = row.querySelector('.bahan-search-panel');
        let timer;

        function pilih(jenis, item) {
            input.value   = item.nama;
            hBahan.value  = jenis === 'bahan' ? item.id : '';
            hProduk.value = jenis === 'produk' ? item.id : '';
            input.classList.remove('is-invalid');
            panel.style.display = 'none';
            const info = row.querySelector('.harga-display-text');
            info.textContent = jenis === 'produk' ? 'Produk dibeli jadi' : '';
            const hEl = row.querySelector('.harga-input');
            if (jenis === 'bahan' && item.harga > 0 && hEl && !hEl.dataset.raw) {
                hEl.value = formatNumber(item.harga);
                hEl.dataset.raw = Math.round(item.harga);
                info.textContent = 'Saldo awal: Rp ' + formatNumber(item.harga);
            }
            recalcRow(row);
        }

        function tombol(jenis, item) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action border-0 py-2 px-3 d-flex align-items-center gap-2';
            const nama = document.createElement('strong'); nama.textContent = item.nama;
            const sat = document.createElement('small'); sat.className = 'text-muted'; sat.textContent = item.satuan || '';
            const tag = document.createElement('span');
            tag.className = 'badge pilih-jenis ms-auto ' + (jenis === 'produk' ? 'bg-primary' : 'bg-secondary');
            tag.textContent = jenis === 'produk' ? 'Produk' : 'Bahan';
            btn.append(nama, sat, tag);
            btn.addEventListener('click', () => pilih(jenis, item));
            return btn;
        }

        function tampilkan(q, bahan) {
            const kecil = q.toLowerCase();
            const produk = produkDibeli.filter(p => !kecil || p.nama.toLowerCase().includes(kecil));
            panel.innerHTML = '';
            if (!bahan.length && !produk.length) {
                if (q) pesanTidakAda(panel, q); else panel.style.display = 'none';
                return;
            }
            const duaJenis = bahan.length && produk.length;
            if (duaJenis) judulGrup(panel, 'Bahan baku');
            bahan.forEach(b => panel.appendChild(tombol('bahan', b)));
            if (duaJenis) judulGrup(panel, 'Produk dibeli jadi');
            produk.forEach(p => panel.appendChild(tombol('produk', p)));
            panel.style.display = 'block';
        }

        function cari(q) {
            if (!bolehBahan) { tampilkan(q, []); return; }
            fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then(r => (r.ok ? r.json() : []))
                .catch(() => [])
                .then(data => tampilkan(q, data));
        }

        // Show the item list as soon as the field is clicked, no typing needed.
        input.addEventListener('focus', function () { if (!this.value.trim()) cari(''); });
        input.addEventListener('input', function () {
            clearTimeout(timer);
            hBahan.value = ''; hProduk.value = '';
            const q = this.value.trim();
            timer = setTimeout(() => cari(q), 280);
        });
    }

    function attachEventsToRow(row) {
        setupPilihBarang(row);
        row.querySelector('.qty-input')?.addEventListener('input', () => recalcRow(row));
        row.querySelector('.harga-input')?.addEventListener('input', function () {
            this.dataset.raw = this.value.replace(/\D/g, '');
            row.querySelector('.harga-raw').value = this.dataset.raw || 0;
            recalcRow(row);
        });
        row.querySelector('.btn-remove-row')?.addEventListener('click', () => {
            if (tableBody.querySelectorAll('.detail-row').length > 1) { row.remove(); recalcTotal(); }
        });
    }

    document.addEventListener('click', e => {
        document.querySelectorAll('.bahan-search-panel').forEach(p => {
            if (!p.closest('.position-relative')?.contains(e.target)) p.style.display = 'none';
        });
    });

    form.addEventListener('submit', function (e) {
        const pesan = [];
        let lengkap = 0;
        tableBody.querySelectorAll('.detail-row').forEach((row, i) => {
            const rawHidden = row.querySelector('.harga-raw');
            rawHidden.value = hargaDari(row) || 0;
            const input = row.querySelector('.bahan-search-input');
            const dipilih = row.querySelector('.bahan-id-hidden').value || row.querySelector('.produk-id-hidden').value;
            const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
            const harga = parseFloat(rawHidden.value) || 0;
            const no = i + 1;
            input.classList.remove('is-invalid');
            if (!dipilih) {
                if (input.value.trim() || qty > 0 || harga > 0) {
                    input.classList.add('is-invalid');
                    pesan.push('Baris ' + no + ': pilih barang dari daftar master data.');
                }
                return;
            }
            if (qty <= 0) { pesan.push('Baris ' + no + ': jumlah harus lebih dari 0.'); return; }
            if (harga <= 0) { pesan.push('Baris ' + no + ': harga beli harus lebih dari 0.'); return; }
            lengkap++;
        });
        if (!pesan.length && !lengkap) {
            pesan.push('Isi minimal satu barang dari master data, lengkap dengan jumlah dan harga beli.');
        }
        if (pesan.length) {
            e.preventDefault();
            galatEl.textContent = '';
            pesan.forEach(t => { const d = document.createElement('div'); d.textContent = t; galatEl.appendChild(d); });
            galatEl.classList.remove('d-none');
            galatEl.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    });

    attachEventsToRow(tableBody.querySelector('.detail-row'));

    btnAddRow.addEventListener('click', () => {
        const newRow = tableBody.querySelector('.detail-row').cloneNode(true);
        newRow.querySelectorAll('input').forEach(el => { el.value = ''; el.classList.remove('is-invalid'); delete el.dataset.raw; });
        const panel = newRow.querySelector('.bahan-search-panel');
        panel.innerHTML = ''; panel.style.display = 'none';
        newRow.querySelector('.subtotal-text').textContent = '—';
        newRow.querySelector('.harga-display-text').textContent = '';
        tableBody.appendChild(newRow);
        attachEventsToRow(newRow);
    });
});
</script>
@endpush
