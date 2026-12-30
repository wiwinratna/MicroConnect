{{-- Stock card heading and filter (2026-12-09): materials or products, one card per item. --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1"><strong>Kartu Stok</strong> {{ $jenis === 'produk' ? 'Produk' : 'Bahan Baku' }}</h1>
        <p class="text-muted mb-0">Masuk, keluar, dan sisa stok tiap barang.</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                @if($adaBahan && $produkList->isNotEmpty())
                    <div class="btn-group mb-3" role="group" aria-label="Jenis barang">
                        @foreach(\App\Services\KartuStokService::JENIS as $kode => $label)
                            <a href="{{ route('umkm.laporan.kartu_stok', ['jenis' => $kode, 'bulan' => $bulan]) }}"
                               class="btn btn-sm {{ $jenis === $kode ? 'btn-primary' : 'btn-outline-primary' }}"
                               @if($jenis === $kode) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
                <form method="GET" action="{{ route('umkm.laporan.kartu_stok') }}" class="saring">
                    <input type="hidden" name="jenis" value="{{ $jenis }}">
                    <div class="saring-barang">
                        @if($jenis === 'produk')
                            <select name="produk_id" id="ks_produk_id" class="form-select w-100" aria-label="Produk" required>
                                <option value="">Pilih produk...</option>
                                @foreach($produkList as $p)
                                    <option value="{{ $p->id }}" @selected($item && $item->id === $p->id)>{{ $p->nama_produk }} ({{ $p->satuan }})</option>
                                @endforeach
                            </select>
                            @if($produkList->isEmpty())
                                <div class="form-text">Belum ada produk yang memakai stok.</div>
                            @endif
                        @else
                            <input type="hidden" name="bahan_id" id="ks_bahan_id" value="{{ $item->id ?? '' }}">
                            <div class="position-relative">
                                <input type="text" id="ks_bahan_input" class="form-control w-100" aria-label="Bahan baku"
                                       placeholder="Ketik nama atau kode bahan..."
                                       value="{{ $item ? $item->nama . ' (' . $item->satuan . ')' : '' }}"
                                       autocomplete="off" required>
                                <div id="ks_bahan_panel" class="list-group shadow-sm"
                                     style="position:absolute;z-index:50;top:100%;left:0;right:0;max-height:240px;overflow:auto;display:none;">
                                </div>
                            </div>
                        @endif
                    </div>
                    <input type="month" name="bulan" id="ks_bulan" class="form-control" value="{{ $bulan }}" aria-label="Bulan" required>
                    @include('partials.aksi-saring', ['url' => route('umkm.laporan.kartu_stok', ['jenis' => $jenis])])
                </form>
            </div>
        </div>
    </div>
</div>
