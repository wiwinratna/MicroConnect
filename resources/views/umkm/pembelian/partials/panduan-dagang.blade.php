{{-- Purchase guide for trading businesses that do not process materials (no material
     module): ready-made goods are bought through Produk > Stok, which posts
     Persediaan Produk Jadi / Kas and also shows in the purchase report. --}}
<div class="card shadow-sm border-0" id="panduan-pembelian-dagang">
    <div class="card-body">
        <h5 class="fw-bold mb-2">Pembelian barang yang dijual lagi</h5>
        <p class="text-muted mb-3">
            Pilih barangnya, lalu catat pembelian di halaman stok.
            @include('partials.info', ['teks' => 'Usaha Anda tidak mengolah bahan, jadi pembelian dicatat lewat stok produk. Otomatis masuk Laporan Pembelian, menambah stok, dan membentuk jurnal Persediaan Produk Jadi / Kas.'])
        </p>

        @if($produkDibeli->isNotEmpty())
            <div class="list-group mb-3">
                @foreach($produkDibeli as $p)
                    <a href="{{ $p['url'] }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">{{ $p['nama'] }}</span>
                        <span class="btn btn-sm btn-primary">Catat pembelian &rarr;</span>
                    </a>
                @endforeach
            </div>
            <p class="small text-muted mb-0">
                Barang baru? Tambahkan dulu di
                <a href="{{ route('umkm.produk.create') }}">Master Data &rarr; Produk</a>
                dengan asal <strong>"Dibeli jadi, lalu dijual lagi"</strong>.
            </p>
        @else
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2 mb-0">
                <div>
                    <strong>Belum ada produk yang dibeli jadi.</strong>
                    @include('partials.info', ['teks' => 'Tambahkan produk dengan asal "Dibeli jadi, lalu dijual lagi", lalu catat pembeliannya lewat tombol Stok.'])
                </div>
                <a href="{{ route('umkm.produk.create') }}" class="btn btn-sm btn-warning">+ Tambah Produk</a>
            </div>
        @endif
    </div>
</div>
