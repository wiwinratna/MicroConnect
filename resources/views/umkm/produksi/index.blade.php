@extends('layouts.umkm')

@section('title', 'Produksi')

@section('content')
<div class="kepala-tabel mb-3">
    <div>
        <h1 class="h3 mb-1">Produksi</h1>
        <p class="text-muted mb-0">Bahan berkurang sesuai resep, stok produk bertambah.</p>
    </div>
    <a href="{{ route('umkm.produksi.create') }}" class="btn btn-primary"><i data-lucide="plus" style="width:16px;height:16px"></i> Catat Produksi</a>
</div>

<p class="small text-muted">Catat produksi di sini, lalu jual lewat Kasir atau Penjualan.</p>

<div class="card">
    <div class="table-responsive">
        <table class="tabel-aksi table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="kol-no">No.</th>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Hasil Produksi</th>
                    <th class="text-end">Nilai Bahan</th>
                    <th class="text-end">Biaya Lain</th>
                    <th class="text-end">Harga Pokok Total</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($daftar as $p)
                    <tr>
                        <td class="kol-no">{{ $daftar->firstItem() + $loop->index }}</td>
                        <td class="money">{{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('j M Y') }}</td>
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
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada produksi.</td></tr>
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
            text: 'Stok bahan kembali, stok produk berkurang. Tidak bisa bila hasilnya sudah terjual.',
            showCancelButton: true,
            confirmButtonText: 'Ya, batalkan',
            cancelButtonText: 'Tidak',
            reverseButtons: true
        }).then(function (r) { if (r.isConfirmed) form.submit(); });
    });
});
</script>
@endpush
