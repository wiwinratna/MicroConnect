            @if(feature_can('ringkasan_kas'))
            @php
                // Flatten cash flow groups into "money in / money out" per source.
                $masukPerSumber = [];
                $keluarPerSumber = [];
                foreach ($arusKasGrup as $grup) {
                    foreach ($grup['masuk'] as $sumber => $nilai) { $masukPerSumber[$sumber] = ($masukPerSumber[$sumber] ?? 0) + $nilai; }
                    foreach ($grup['keluar'] as $sumber => $nilai) { $keluarPerSumber[$sumber] = ($keluarPerSumber[$sumber] ?? 0) + $nilai; }
                }
                arsort($masukPerSumber);
                arsort($keluarPerSumber);
                $untung = $labaBersih >= 0;
                $skala = max($kasIn, $kasOut, 1);
            @endphp
            <div class="tab-pane fade" id="tab-ringkasan">
                <h5 class="fw-bold mb-1">Ringkasan Uang Masuk &amp; Keluar</h5>
                <p class="text-muted mb-3">Gambaran singkat usaha Anda pada {{ $namaBulan }}. Angka dihitung otomatis dari transaksi yang sudah dicatat.</p>

                <div class="alert {{ $untung ? 'alert-success' : 'alert-warning' }} d-flex align-items-start gap-2 mb-4" role="status">
                    <span style="font-size:1.6rem; line-height:1">{{ $untung ? '😊' : '🤔' }}</span>
                    <div class="fs-6">
                        @if($kasIn == 0 && $kasOut == 0 && $totalPendapatan == 0)
                            Belum ada transaksi di bulan ini. Catat penjualan, pembelian, atau beban agar ringkasan terisi.
                        @elseif($untung)
                            Bulan ini usaha Anda <b>untung {{ rupiah($labaBersih) }}</b>.
                        @else
                            Bulan ini usaha Anda <b>rugi {{ rupiah(abs($labaBersih)) }}</b>. Coba periksa pengeluaran terbesar di bawah.
                        @endif
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="ringkasan-kartu border-success">
                            <div class="ringkasan-label">Uang masuk</div>
                            <div class="ringkasan-angka text-success">{{ rupiah($kasIn) }}</div>
                            <div class="ringkasan-bar"><span class="bg-success" style="width: {{ round($kasIn / $skala * 100) }}%"></span></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="ringkasan-kartu border-danger">
                            <div class="ringkasan-label">Uang keluar</div>
                            <div class="ringkasan-angka text-danger">{{ rupiah($kasOut) }}</div>
                            <div class="ringkasan-bar"><span class="bg-danger" style="width: {{ round($kasOut / $skala * 100) }}%"></span></div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="ringkasan-kartu border-primary">
                            <div class="ringkasan-label">Sisa uang (kas) akhir bulan</div>
                            <div class="ringkasan-angka">{{ rupiah($kasAkhirPeriode) }}</div>
                            <div class="small text-muted">Awal bulan {{ rupiah($kasAwalPeriode) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="ringkasan-kartu {{ $untung ? 'border-success' : 'border-warning' }}">
                            <div class="ringkasan-label">{{ $untung ? 'Laba (untung)' : 'Rugi' }}</div>
                            <div class="ringkasan-angka {{ $untung ? 'text-success' : 'text-warning' }}">{{ rupiah(abs($labaBersih)) }}</div>
                            <div class="small text-muted">Pendapatan {{ rupiah($totalPendapatan) }} dikurangi biaya {{ rupiah($totalHpp + $totalBeban) }}</div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    @foreach([['Dari mana uang masuk?', $masukPerSumber, 'text-success'], ['Untuk apa uang keluar?', $keluarPerSumber, 'text-danger']] as [$judul, $daftar, $warna])
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <h6 class="fw-bold mb-3">{{ $judul }}</h6>
                            @forelse($daftar as $sumber => $nilai)
                                <div class="d-flex justify-content-between py-1 border-bottom">
                                    <span>{{ $sumber }}</span>
                                    <span class="fw-semibold {{ $warna }}">{{ rupiah($nilai) }}</span>
                                </div>
                            @empty
                                <p class="text-muted mb-0">Belum ada.</p>
                            @endforelse
                        </div>
                    </div>
                    @endforeach
                </div>

                <p class="small text-muted mt-3 mb-0">
                    Uang masuk dan keluar dihitung dari akun Kas. Laba atau rugi dihitung dari pendapatan dikurangi harga pokok dan beban,
                    jadi angkanya bisa berbeda dengan sisa uang bila ada penjualan atau pembelian yang belum dibayar tunai.
                </p>
            </div>
            @endif
