{{-- Purchase lines: each row is a material or a bought-ready product from master data. --}}
<div class="card shadow-sm border-0">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Detail Barang yang Dibeli</span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-row">
            + Tambah Baris
        </button>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-2">
            Pilih {{ $bolehBahan ? 'bahan baku atau produk yang dibeli jadi' : 'produk yang dibeli jadi' }} dari master data.
            Barang baru? Tambahkan dulu di
            @if($bolehBahan)<a href="{{ route('umkm.bahan.create') }}">Master Data Bahan</a> atau @endif
            <a href="{{ route('umkm.produk.create') }}">Master Data Produk</a> (asal "dibeli jadi").
        </p>
        <div class="alert alert-danger py-2 d-none" id="pembelian-galat"></div>
        <div class="table-responsive pembelian-detail">
            <table class="table align-middle mb-0 table-hover table-borderless" id="detail-table">
                <thead class="table-light">
                <tr>
                    <th style="width: 35%">Barang</th>
                    <th style="width: 15%">Qty</th>
                    <th style="width: 22%">Harga Beli (Rp)</th>
                    <th style="width: 20%" class="text-end">Subtotal (Rp)</th>
                    <th style="width: 8%"></th>
                </tr>
                </thead>
                <tbody>
                <tr class="detail-row">
                    <td>
                        <input type="hidden" name="bahan_id[]" class="bahan-id-hidden">
                        <input type="hidden" name="produk_id[]" class="produk-id-hidden">
                        <div class="position-relative">
                            <input type="text"
                                   class="form-control bahan-search-input"
                                   placeholder="Ketik nama barang..."
                                   autocomplete="off">
                            <div class="bahan-search-panel list-group shadow-sm"
                                 style="position:absolute;z-index:50;top:100%;left:0;right:0;max-height:240px;overflow:auto;display:none;">
                            </div>
                        </div>
                    </td>
                    <td>
                        <input type="number" name="qty[]" step="0.001" min="0"
                               class="form-control qty-input" placeholder="0">
                    </td>
                    <td>
                        <div class="input-group">
                            <span class="input-group-text text-muted small">Rp</span>
                            <input type="text" name="harga_beli_display[]"
                                   class="form-control harga-input input-nominal"
                                   placeholder="0"
                                   inputmode="numeric">
                        </div>
                        <input type="hidden" name="harga_beli[]" class="harga-raw">
                        <small class="harga-display-text text-muted"></small>
                    </td>
                    <td class="text-end fw-semibold">
                        <span class="subtotal-text text-success">—</span>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row">&times;</button>
                    </td>
                </tr>
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Total Pembelian</th>
                    <th class="text-end fw-bold text-primary fs-6">
                        Rp <span id="grand-total">0</span>
                    </th>
                    <th></th>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
