@extends('layouts.umkm')

@section('title', 'Produksi')

@section('content')
<div class="dash-head">
    <div>
        <h1>Produksi</h1>
        <p>Catat hasil produksi: bahan baku berkurang sesuai resep dan stok produk jadi bertambah.</p>
    </div>
    <a href="{{ route('umkm.produksi.create') }}" class="btn btn-primary"><i data-lucide="plus" style="width:16px;height:16px"></i> Catat Produksi</a>
</div>

<div class="alert alert-info small">
    <b>Cara kerja:</b> produk dibuat dulu di sini, lalu dijual lewat menu Penjualan/Kasir.
    Penjualan mengurangi stok produk jadi. Harga pokok produk = nilai bahan yang terpakai + biaya lain (upah, gas, listrik) yang Anda isi.
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Hasil produksi</th>
                    <th class="text-end">Nilai bahan</th>
                    <th class="text-end">Biaya lain</th>
                    <th class="text-end">Harga pokok total</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftar as $p)
                    <tr>
                        <td class="money">{{ \Carbon\Carbon::parse($p->tanggal)->format('d/m/Y') }}</td>
                        <td class="fw-semibold text-primary">{{ $p->kode_produksi }}</td>
                        <td>
                            @foreach($p->details as $d)
                                <div>{{ $produk[$d->produk_id] ?? 'Produk terhapus' }}: <b>{{ format_angka($d->qty_hasil) }}</b>
                                    <span class="text-muted small">(@ {{ rupiah($d->hpp_per_unit) }})</span></div>
                            @endforeach
                            @if($p->catatan)<div class="small text-muted">{{ $p->catatan }}</div>@endif
                        </td>
                        <td class="text-end money">{{ rupiah($p->nilai_bahan) }}</td>
                        <td class="text-end money">{{ rupiah($p->biaya_lain) }}</td>
                        <td class="text-end money fw-bold">{{ rupiah($p->details->sum('hpp_total')) }}</td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('umkm.produksi.destroy', $p->id) }}" class="js-batal-produksi">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-secondary">Batalkan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada produksi. Klik <b>Catat Produksi</b> untuk mulai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $daftar->links() }}
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-batal-produksi').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Batalkan produksi ini?',
            text: 'Stok bahan dikembalikan dan stok produk dikurangi. Tidak bisa jika hasilnya sudah terjual.',
            showCancelButton: true,
            confirmButtonText: 'Ya, batalkan',
            cancelButtonText: 'Tidak',
            reverseButtons: true
        }).then(function (r) { if (r.isConfirmed) form.submit(); });
    });
});
</script>
@endpush
