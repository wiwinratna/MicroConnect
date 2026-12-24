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
                <p class="text-muted mb-3">{{ $namaBulan }}</p>

                <div class="alert {{ $untung ? 'alert-success' : 'alert-warning' }} mb-3" role="status">
                    @if($kasIn == 0 && $kasOut == 0 && $totalPendapatan == 0)
                        Belum ada transaksi di bulan ini.
                    @else
                        {{ $untung ? 'Untung' : 'Rugi' }} bulan ini
                        @include('partials.info', ['teks' => 'Pendapatan ' . rupiah($totalPendapatan) . ' dikurangi biaya ' . rupiah($totalHpp + $totalBeban) . '. Bisa beda dengan sisa uang kalau ada transaksi yang belum dibayar tunai.'])
                        <div class="pn-level">{{ rupiah(abs($labaBersih)) }}</div>
                    @endif
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="ringkasan-kartu border-success">
                            <div class="ringkasan-label">Uang masuk</div>
                            <div class="ringkasan-angka text-success">{{ rupiah($kasIn) }}</div>
                            <div class="ringkasan-bar"><span class="bg-success" style="width: {{ round($kasIn / $skala * 100) }}%"></span></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ringkasan-kartu border-danger">
                            <div class="ringkasan-label">Uang keluar</div>
                            <div class="ringkasan-angka text-danger">{{ rupiah($kasOut) }}</div>
                            <div class="ringkasan-bar"><span class="bg-danger" style="width: {{ round($kasOut / $skala * 100) }}%"></span></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ringkasan-kartu border-primary">
                            <div class="ringkasan-label">Sisa uang</div>
                            <div class="ringkasan-angka">{{ rupiah($kasAkhirPeriode) }}</div>
                            <div class="small text-muted">Awal bulan {{ rupiah($kasAwalPeriode) }}</div>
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
            </div>
            @endif
