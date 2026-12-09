@extends('layouts.umkm')

@section('title', 'Catat Produksi')

@section('content')
<div class="dash-head">
    <div>
        <h1>Catat Produksi</h1>
        <p>Pilih produk yang dibuat dan jumlah hasilnya. Bahan dihitung otomatis dari resep produk.</p>
    </div>
    <a href="{{ route('umkm.produksi.index') }}" class="btn btn-light">&larr; Kembali</a>
</div>

@if($produk->isEmpty())
    <div class="alert alert-warning">
        Belum ada produk yang punya resep bahan. Atur resep di menu <a href="{{ route('umkm.produk.index') }}">Produk</a> lebih dulu.
    </div>
@else
<form method="POST" action="{{ route('umkm.produksi.store') }}" id="formProduksi">
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3 mb-2">
                        <div class="col-md-5">
                            <label class="form-label" for="tanggal">Tanggal produksi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" id="tanggal" class="form-control" required max="{{ now()->toDateString() }}"
                                   value="{{ old('tanggal', now()->toDateString()) }}">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="biaya_lain">Biaya lain (upah, gas, listrik)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="biaya_lain" id="biaya_lain" class="form-control" data-rupiah min="0" step="100"
                                       value="{{ old('biaya_lain', 0) }}">
                            </div>
                            <div class="form-text">Dibayar tunai; ikut menjadi harga pokok produk.</div>
                        </div>
                    </div>

                    <h6 class="fw-bold mt-3 mb-2">Hasil produksi</h6>
                    <div id="barisProduksi">
                        @foreach(old('produk_id', ['']) as $i => $lama)
                            <div class="row g-2 align-items-end mb-2 baris">
                                <div class="col-md-7">
                                    <label class="form-label small">Produk</label>
                                    <select name="produk_id[]" class="form-select pilih-produk" required>
                                        <option value="">-- Pilih produk --</option>
                                        @foreach($produk as $p)
                                            <option value="{{ $p->id }}" @selected((string) $lama === (string) $p->id)>{{ $p->nama_produk }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">Jumlah hasil</label>
                                    <input type="number" name="qty_hasil[]" class="form-control jumlah" min="0.001" step="any" required
                                           value="{{ old('qty_hasil.' . $i) }}">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-secondary hapus-baris" aria-label="Hapus baris">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="tambahBaris">+ Tambah produk</button>

                    <div class="mt-3">
                        <label class="form-label" for="catatan">Catatan</label>
                        <input type="text" name="catatan" id="catatan" class="form-control" maxlength="500" value="{{ old('catatan') }}"
                               placeholder="Contoh: produksi pagi">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h6 class="fw-bold mb-2">Bahan yang akan terpakai</h6>
                    <ul class="list-unstyled small mb-3" id="ringkasanBahan"><li class="text-muted">Pilih produk dan isi jumlahnya.</li></ul>
                    <p class="small text-muted mb-3">Stok bahan dicek lagi saat disimpan. Nilai bahan dihitung dengan metode persediaan Anda.</p>
                    <div class="text-end"><button type="submit" class="btn btn-primary px-4">Simpan Produksi</button></div>
                </div>
            </div>
        </div>
    </div>
</form>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('formProduksi');
    if (!form) return;

    // Recipe per product: [{nama, qty, satuan}] for the live material estimate.
    const resep = @json($resep);
    const wadah = document.getElementById('barisProduksi');
    const contoh = wadah.querySelector('.baris').cloneNode(true);

    function hitung() {
        const total = {};
        wadah.querySelectorAll('.baris').forEach(function (b) {
            const id = b.querySelector('.pilih-produk').value;
            const jumlah = parseFloat(b.querySelector('.jumlah').value) || 0;
            (resep[id] || []).forEach(function (r) {
                const kunci = r.nama + '|' + r.satuan;
                total[kunci] = (total[kunci] || 0) + r.qty * jumlah;
            });
        });
        const ul = document.getElementById('ringkasanBahan');
        ul.innerHTML = '';
        const isi = Object.keys(total);
        if (isi.length === 0) {
            ul.innerHTML = '<li class="text-muted">Pilih produk dan isi jumlahnya.</li>';
            return;
        }
        isi.forEach(function (k) {
            const [nama, satuan] = k.split('|');
            const li = document.createElement('li');
            li.className = 'd-flex justify-content-between border-bottom py-1';
            li.innerHTML = '<span></span><b></b>';
            li.firstChild.textContent = nama;
            li.lastChild.textContent = total[k].toLocaleString('id-ID', { maximumFractionDigits: 3 }) + ' ' + satuan;
            ul.appendChild(li);
        });
    }

    document.getElementById('tambahBaris').addEventListener('click', function () {
        const baru = contoh.cloneNode(true);
        baru.querySelectorAll('input, select').forEach(function (el) { el.value = ''; });
        wadah.appendChild(baru);
    });
    wadah.addEventListener('click', function (e) {
        if (e.target.classList.contains('hapus-baris') && wadah.querySelectorAll('.baris').length > 1) {
            e.target.closest('.baris').remove();
            hitung();
        }
    });
    wadah.addEventListener('input', hitung);
    wadah.addEventListener('change', hitung);
    hitung();
})();
</script>
@endpush
