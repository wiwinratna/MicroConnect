{{-- Shown when the business has no material module and no bought-ready product yet:
     purchases are recorded on the purchase form once such a product exists
     (owner decision 2026-12-09). --}}
<div class="card shadow-sm border-0" id="panduan-pembelian-dagang">
    <div class="card-body">
        <h5 class="fw-bold mb-2">Pembelian barang yang dijual lagi</h5>
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-0">
            <div>
                <strong>Belum ada produk yang dibeli jadi.</strong>
                Daftarkan dulu di Master Data &rarr; Produk dengan asal <strong>"Dibeli jadi, lalu dijual lagi"</strong>,
                lalu catat pembeliannya di halaman ini.
            </div>
            <a href="{{ route('umkm.produk.create') }}" class="btn btn-sm btn-warning">+ Tambah Produk</a>
        </div>
    </div>
</div>
