            @if(feature_can('kartu_stok') && modul_boleh('kartu_stok'))
            <div class="tab-pane fade" id="tab-stok">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Mutasi Stok Persediaan</h5>
                    <div class="gap-2 d-flex">
                        <a href="{{ route('umkm.export.rekap_stok', ['bulan' => $bulan, 'format' => 'excel']) }}" class="btn btn-sm btn-action btn-action-excel" title="Unduh Excel"><i data-feather="file-text"></i> Excel</a>
                        <a href="{{ route('umkm.export.rekap_stok', ['bulan' => $bulan, 'format' => 'pdf']) }}" class="btn btn-sm btn-action btn-action-pdf" title="Unduh PDF"><i data-feather="file"></i> PDF</a>
                        <a href="{{ route('umkm.laporan.kartu_stok', ['bulan' => $bulan]) }}" class="btn btn-sm btn-outline-primary ms-2">
                            <i class="align-middle" data-feather="list"></i> Lihat Detail Kartu Stok
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle table-hover table-borderless">
                        <thead class="table-light">
                            <tr>
                                <th class="kol-no">No.</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th class="text-end">Masuk</th>
                                <th class="text-end">Nilai Masuk (Rp)</th>
                                <th class="text-end">Keluar (Pakai/Jual)</th>
                                <th class="text-end">Mutasi Bersih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stokPerBahan as $stok)
                            <tr>
                                <td class="kol-no">{{ $loop->iteration }}</td>
                                <td class="fw-semibold">{{ $stok['nama'] }}</td>
                                <td class="text-muted">{{ $stok['jenis'] }}</td>
                                <td class="text-end text-success">+ {{ $stok['masuk'] }} {{ $stok['satuan'] }}</td>
                                <td  class="text-end fw-medium">{{ rupiah($stok['nilai_masuk']) }}</td>
                                <td class="text-end text-danger">- {{ $stok['keluar'] }} {{ $stok['satuan'] }}</td>
                                <td class="text-end fw-bold {{ $stok['saldo']>= 0 ? 'text-success' : 'text-warning' }}">{{ $stok['saldo'] }} {{ $stok['satuan'] }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pergerakan stok bulan ini.</td></tr>
                            @endforelse
                        </tbody>
                        @if(count($stokPerBahan) > 0)
                        {{-- Only the rupiah column is totalled: quantities use different units --}}
                        <tfoot>
                            <tr class="border-top fw-bold">
                                <td colspan="4" class="text-end">Total Nilai Persediaan Masuk</td>
                                <td class="text-end">{{ rupiah(collect($stokPerBahan)->sum('nilai_masuk')) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            @endif
