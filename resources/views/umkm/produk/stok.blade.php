@extends('layouts.umkm')

@section('title', 'Stok ' . $produk->nama_produk)

@php
    $namaJenis = [
        'stok_awal' => 'Stok awal (sudah ada sebelum memakai MINNECT)',
    ];
    $sumber = [
        'pembelian'        => 'Pembelian',
        'pembelian_produk' => 'Beli produk jadi',
        'stok_awal_produk' => 'Stok awal',
        'produksi'         => 'Produksi',
        'penjualan'        => 'Penjualan',
    ];
@endphp

@section('content')
<div class="kepala-tabel mb-3">
    <div>
        <h1 class="h3 mb-1">Stok {{ $produk->nama_produk }}</h1>
        <p class="text-muted mb-0">{{ \App\Models\Produk::ASAL[$produk->asal] ?? '' }} · stok sekarang <b>{{ format_angka($stok) }} {{ $produk->satuan }}</b></p>
    </div>
    <a href="{{ route('umkm.produk.index') }}" class="btn btn-light">&larr; Daftar Produk</a>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="panel-title mb-3">Tambah Stok Awal</h2>
                @if($produk->asal === 'dibeli')
                    <div class="alert alert-info py-2 small" id="arah-pembelian">
                        Beli barang ini lewat
                        <a href="{{ route('umkm.pembelian.create') }}" class="fw-semibold">Pembelian</a>.
                    </div>
                @endif
                <form method="POST" action="{{ route('umkm.produk.stok.store', $produk->id) }}">
                    @csrf
                    <div class="mb-3">
                        @if(count($boleh) === 1)
                            <input type="hidden" name="jenis" value="{{ $boleh[0] }}">
                            <p class="text-muted mb-0">{{ $namaJenis[$boleh[0]] }}</p>
                        @else
                            @foreach($boleh as $jenis)
                                <label class="d-flex gap-2 align-items-start mb-2">
                                    <input type="radio" name="jenis" value="{{ $jenis }}" class="form-check-input mt-1"
                                           @checked(old('jenis', $boleh[0]) === $jenis)>
                                    <span>{{ $namaJenis[$jenis] }}</span>
                                </label>
                            @endforeach
                        @endif
                        @if($produk->asal === 'dibuat')
                            <div class="form-text">Stok berikutnya bertambah lewat menu Produksi.</div>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="tanggal">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control" required max="{{ now()->toDateString() }}"
                               value="{{ old('tanggal', now()->toDateString()) }}">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label" for="qty">Jumlah <span class="text-danger">*</span></label>
                            <input type="number" name="qty" id="qty" class="form-control" min="0.001" step="any" required value="{{ old('qty') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="harga_unit">Nilai / Unit <span class="text-danger">*</span></label>
                            <input type="number" name="harga_unit" id="harga_unit" class="form-control" data-rupiah min="0" step="any" required value="{{ old('harga_unit') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="catatan">Catatan</label>
                        <input type="text" name="catatan" id="catatan" class="form-control" maxlength="255" value="{{ old('catatan') }}">
                    </div>
                    <div class="small text-muted mb-3" id="totalTambah"></div>
                    <div class="text-end"><button type="submit" class="btn btn-primary px-4">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h2 class="panel-title">Riwayat Stok</h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th class="kol-no">No.</th><th>Tanggal</th><th>Keterangan</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Harga / Unit</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($riwayat as $m)
                            <tr>
                                <td class="kol-no">{{ $riwayat->firstItem() + $loop->index }}</td>
                                <td class="money">{{ \Carbon\Carbon::parse($m->tanggal)->translatedFormat('j M Y') }}</td>
                                <td>{{ $sumber[$m->ref_tipe] ?? ucfirst(str_replace('_', ' ', (string) $m->ref_tipe)) }}</td>
                                <td class="text-end text-success fw-semibold">{{ $m->jenis === 'MASUK' ? format_angka($m->qty) : '' }}</td>
                                <td class="text-end text-danger fw-semibold">{{ $m->jenis === 'KELUAR' ? format_angka($m->qty) : '' }}</td>
                                <td class="text-end money">{{ rupiah($m->harga_unit) }}</td>
                                <td class="text-end">
                                    @if(in_array($m->ref_tipe, ['pembelian_produk', 'stok_awal_produk'], true))
                                        <form method="POST" action="{{ route('umkm.produk.stok.destroy', [$produk->id, $m->id]) }}" class="js-batal-stok">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Batalkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pergerakan stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        {{ $riwayat->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const qty = document.getElementById('qty'), harga = document.getElementById('harga_unit'), out = document.getElementById('totalTambah');
    function hitung() {
        const total = (parseFloat(qty.value) || 0) * window.angkaDari(harga.value);
        out.textContent = total > 0 ? 'Total nilai: Rp ' + Math.round(total).toLocaleString('id-ID') : '';
    }
    qty.addEventListener('input', hitung);
    harga.addEventListener('input', hitung);
    hitung();

    document.querySelectorAll('.js-batal-stok').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'Batalkan penambahan stok ini?', text: 'Stok dan jurnalnya ikut dibatalkan.',
                showCancelButton: true, confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak', reverseButtons: true })
                .then(function (r) { if (r.isConfirmed) form.submit(); });
        });
    });
})();
</script>
@endpush
