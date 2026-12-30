{{-- Older ready-made product purchases recorded through Produk > Stok, before purchases of
     products moved to the purchase form (owner 2026-12-09). Same rows as the purchase report;
     view or cancel them on the product's stock page. --}}
<h2 class="h6 fw-bold mt-4 mb-1">Pembelian Produk Jadi (Catatan Lama)</h2>
<p class="text-muted small mb-2">Dicatat lewat halaman stok produk sebelum 9 Desember 2026.</p>
<div id="riwayat-pembelian-produk" class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="tabel-aksi table align-middle mb-0 table-borderless table-premium" style="min-width: 720px;">
            <thead>
                <tr>
                    <th class="kol-no">No.</th>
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
                        <td class="kol-no">{{ $produkBeli->firstItem() + $loop->index }}</td>
                        <td class="text-nowrap" style="font-weight: 500; font-size: 0.85rem; color: var(--mn-text-main);">
                            {{ \Carbon\Carbon::parse($m->tanggal)->translatedFormat('j M Y') }}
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
                                   title="Lihat atau batalkan di halaman stok {{ $m->produk->nama_produk }}">Lihat Stok</a>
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
