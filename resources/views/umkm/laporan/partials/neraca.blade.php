            @if(feature_can('neraca') && $neraca)
            @php
                $tanggalNeraca = \Carbon\Carbon::parse($neraca['tanggal'])->translatedFormat('d F Y');
                $angka = fn ($n) => $n < 0 ? '(' . rupiah(abs($n)) . ')' : rupiah($n);
            @endphp
            <div class="tab-pane fade" id="tab-neraca">
                <div class="text-end mb-2">
                    <a href="{{ route('umkm.export.neraca', ['bulan' => $bulan, 'format' => 'pdf']) }}" class="btn btn-sm btn-action btn-action-pdf" title="Unduh PDF"><i data-feather="file"></i> PDF</a>
                </div>
                <div class="row justify-content-center"><div class="col-lg-9">
                    <h5 class="text-center fw-bold mb-1">Laporan Posisi Keuangan (Neraca)</h5>
                    <p class="text-center text-muted mb-4">Per {{ $tanggalNeraca }}</p>

                    @unless($neraca['seimbang'])
                        <div class="alert alert-warning" role="alert">
                            Neraca belum seimbang: selisih {{ $angka($neraca['selisih']) }}.
                            Periksa jurnal manual yang memakai akun persediaan, atau jurnal yang debit dan kreditnya tidak sama.
                        </div>
                    @endunless

                    <table class="table table-borderless table-sm align-middle mb-4">
                        <tbody>
                            <tr class="border-bottom"><th colspan="2" class="fs-6 text-primary">ASET</th></tr>
                            @include('umkm.laporan.partials.neraca-kelompok', ['judul' => 'Aset Lancar', 'akun' => $neraca['asetLancar']])
                            @include('umkm.laporan.partials.neraca-kelompok', ['judul' => 'Aset Tidak Lancar', 'akun' => $neraca['asetTidakLancar']])
                            <tr class="border-top border-2">
                                <td class="fw-bold">Total Aset</td>
                                <td class="text-end fw-bold">{{ $angka($neraca['totalAset']) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <table class="table table-borderless table-sm align-middle">
                        <tbody>
                            <tr class="border-bottom"><th colspan="2" class="fs-6 text-primary">UTANG DAN MODAL</th></tr>
                            @include('umkm.laporan.partials.neraca-kelompok', ['judul' => 'Utang Jangka Pendek', 'akun' => $neraca['utangPendek']])
                            @include('umkm.laporan.partials.neraca-kelompok', ['judul' => 'Utang Jangka Panjang', 'akun' => $neraca['utangPanjang']])
                            <tr>
                                <td class="fw-semibold">Total Utang</td>
                                <td class="text-end fw-semibold">{{ $angka($neraca['totalUtang']) }}</td>
                            </tr>
                            <tr><td colspan="2" class="fw-semibold pt-3">Modal</td></tr>
                            <tr><td class="ps-4">Modal pemilik (setoran dikurangi prive)</td><td class="text-end">{{ $angka($neraca['modalPemilik']) }}</td></tr>
                            <tr><td class="ps-4">{{ $neraca['labaDitahan'] >= 0 ? 'Laba ditahan' : 'Rugi ditahan' }}</td><td class="text-end">{{ $angka($neraca['labaDitahan']) }}</td></tr>
                            <tr>
                                <td class="fw-semibold">Total Modal</td>
                                <td class="text-end fw-semibold">{{ $angka($neraca['totalModal']) }}</td>
                            </tr>
                            <tr class="border-top border-2">
                                <td class="fw-bold">Total Utang dan Modal</td>
                                <td class="text-end fw-bold">{{ $angka($neraca['totalUtangModal']) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="small text-muted mb-0">
                        Total modal sama dengan modal akhir pada Laporan Perubahan Modal.
                        @if($neraca['isPeriodik'])
                            Nilai persediaan diambil dari kartu stok karena usaha ini memakai pencatatan periodik.
                        @endif
                    </p>
                </div></div>
            </div>
            @endif
