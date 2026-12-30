            @if(feature_can('calk') && $calk)
            @php
                $angkaCalk = fn ($n) => $n < 0 ? '(' . rupiah(abs($n)) . ')' : rupiah($n);
            @endphp
            <div class="tab-pane fade" id="tab-calk">
                <div class="text-end mb-2">
                    <a href="{{ route('umkm.export.calk', ['bulan' => $bulan, 'format' => 'pdf']) }}" class="btn btn-sm btn-action btn-action-pdf" title="Unduh PDF"><i data-feather="file"></i> PDF</a>
                </div>
                <div class="row justify-content-center"><div class="col-lg-9">
                    <h5 class="text-center fw-bold mb-1">Catatan atas Laporan Keuangan (CaLK)</h5>
                    <p class="text-center text-muted mb-4">{{ $namaBulan }}</p>

                    @unless($calk['seimbang'])
                        <div class="alert alert-warning" role="alert">Neraca bulan ini belum seimbang. Periksa jurnal manual.</div>
                    @endunless

                    @foreach(['1. Umum' => $calk['umum'], '2. Ikhtisar Kebijakan Akuntansi' => $calk['kebijakan']] as $judul => $isi)
                        <h6 class="fw-bold text-primary border-bottom pb-2 mt-4">{{ $judul }}</h6>
                        @if($loop->last)<p class="mb-2">{{ $calk['pernyataan'] }}</p>@endif
                        <table class="table table-borderless table-sm mb-4 calk-uraian">
                            <tbody>
                                @foreach($isi as $label => $nilai)
                                    <tr><td class="text-muted">{{ $label }}</td><td>{{ $nilai }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endforeach

                    @foreach($calk['pos'] as $p)
                        <h6 class="fw-bold text-primary border-bottom pb-2 mt-4">{{ $p['nomor'] }}. {{ $p['judul'] }}</h6>
                        <p class="mb-2">{{ $p['penjelasan'] }}</p>
                        @if($p['baris'] || $p['total'] != 0)
                            <table class="table table-borderless table-sm align-middle mb-4">
                                <tbody>
                                    @foreach($p['baris'] as $b)
                                        <tr><td>{{ $b['nama'] }}</td><td class="text-end text-nowrap">{{ $angkaCalk($b['saldo']) }}</td></tr>
                                    @endforeach
                                    <tr class="border-top"><td class="fw-semibold">Total {{ $p['judul'] }}</td><td class="text-end text-nowrap fw-semibold">{{ $angkaCalk($p['total']) }}</td></tr>
                                </tbody>
                            </table>
                        @endif
                    @endforeach

                    <h6 class="fw-bold text-primary border-bottom pb-2 mt-4" id="judul-catatan">{{ $calk['nomorCatatan'] }}. Catatan Tambahan</h6>
                    @if(auth()->user()->user_group === 'admin')
                        <p class="mb-0" style="white-space: pre-line">{{ $calk['catatan'] ?: 'Tidak ada catatan tambahan.' }}</p>
                    @else
                        <form method="POST" action="{{ route('umkm.laporan.calk') }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="bulan" value="{{ $bulan }}">
                            <textarea name="isi" rows="4" maxlength="2000" class="form-control @error('isi') is-invalid @enderror" aria-labelledby="judul-catatan" placeholder="Contoh: usaha memiliki 1 oven yang belum dicatat.">{{ old('isi', $calk['catatan']) }}</textarea>
                            @error('isi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="text-end mt-3"><button type="submit" class="btn btn-primary">Simpan Catatan</button></div>
                        </form>
                    @endif
                </div></div>
            </div>
            @endif
