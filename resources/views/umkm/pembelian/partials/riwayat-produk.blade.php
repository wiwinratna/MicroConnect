{{-- Older ready-made product purchases recorded through Produk > Stok, before purchases of
     products moved to the purchase form (owner 2026-12-09). Same rows as the purchase report;
     view or cancel them on the product's stock page. --}}
<div id="riwayat-pembelian-produk" class="border-top">
    <div class="px-3 pt-3 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">Pembelian Produk Jadi (catatan lama)</h2>
            <p class="text-muted mb-0" style="font-size:.85rem;">
                Dicatat lewat <em>Tambah stok</em> sebelum pembelian produk disatukan ke form Pembelian.
            </p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 table-borderless table-premium" style="min-width: 720px;">
            <thead>
                <tr>
                    <th style="width:110px">Tanggal</th>
                    <th>Barang</th>
                    <th style="width:130px" class="text-end">Jumlah</th>
                    <th style="width:150px" class="text-end">Harga / Unit</th>
                    <th style="width:150px" class="text-end">Total Pembelian</th>
                    <th style="width:120px" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($produkBeli as $m)
                    <tr>
                        <td class="text-nowrap" style="font-weight: 500; font-size: 0.85rem; color: var(--mn-text-main);">
                            {{ \Carbon\Carbon::parse($m->tanggal)->format('d/m/Y') }}
                        </td>
                        <td>
                            <span style="font-size: 0.9rem; font-weight: 600; color: var(--mn-text-main);">{{ $m->produk->nama_produk ?? 'Produk dihapus' }}</span>
                        </td>
                        <td class="text-end text-nowrap">{{ jumlah_satuan($m->qty, $m->produk->satuan ?? null) }}</td>
                        <td class="text-end text-nowrap">{{ rupiah($m->harga_unit) }}</td>
                        <td class="text-end text-nowrap" style="font-weight: 700; color: var(--mn-text-main);">
                            {{ rupiah((float) $m->qty * (float) $m->harga_unit) }}
                        </td>
                        <td class="text-end">
                            @if($m->produk)
                                <a href="{{ route('umkm.produk.stok', $m->produk_id) }}" class="btn btn-sm btn-outline-primary text-nowrap"
                                   title="Lihat atau batalkan di halaman stok {{ $m->produk->nama_produk }}">Lihat stok</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($produkBeli->hasPages())
        <div class="px-3 py-2">{{ $produkBeli->links() }}</div>
    @endif
</div>
