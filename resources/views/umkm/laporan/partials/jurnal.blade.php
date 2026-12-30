            @if(feature_can('jurnal_umum'))
            <div class="tab-pane fade" id="tab-jurnal">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Rincian Jurnal Umum</h5>
                    <div class="gap-2 d-flex">
                        <a href="{{ route('umkm.export.jurnal_umum', ['bulan' => $bulan, 'format' => 'excel']) }}" class="btn btn-sm btn-action btn-action-excel" title="Unduh Excel"><i data-feather="file-text"></i> Excel</a>
                        <a href="{{ route('umkm.export.jurnal_umum', ['bulan' => $bulan, 'format' => 'pdf']) }}" class="btn btn-sm btn-action btn-action-pdf" title="Unduh PDF"><i data-feather="file"></i> PDF</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-borderless">
                        <thead class="table-light">
                            <tr>
                                <th class="kol-no">No.</th>
                                <th>Tanggal</th>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th>Keterangan</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Kredit</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Debit lines first, credit lines indented, date once per entry --}}
                            @forelse(\App\Helpers\JurnalTampilan::baris($jurnal) as $i => $b)
                            @php $j = $b['j']; @endphp
                            <tr @if($b['awal'] && $i > 0) style="border-top: 1px solid var(--bs-border-color);" @endif>
                                <td class="kol-no">{{ $b['awal'] ? $b['no'] : '' }}</td>
                                <td>{{ $b['awal'] ? \Carbon\Carbon::parse($j->tanggal)->translatedFormat('j M Y') : '' }}</td>
                                <td>{{ $j->kode_akun }}</td>
                                <td><span class="d-inline-block" @if($b['kredit']) style="margin-left: 2rem;" @endif>{{ $j->nama_akun }}</span></td>
                                <td class="small text-muted">{{ $b['awal'] ? $j->keterangan : '' }}</td>
                                <td class="text-end text-success">{{ $j->debit > 0 ? format_angka($j->debit) : '-' }}</td>
                                <td class="text-end text-danger">{{ $j->kredit > 0 ? format_angka($j->kredit) : '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada jurnal bulan ini.</td></tr>
                            @endforelse
                        </tbody>
                        @if(count($jurnal) > 0)
                        <tfoot>
                            <tr class="border-top fw-bold">
                                <td colspan="5" class="text-end">Total</td>
                                <td class="text-end text-success">{{ format_angka(collect($jurnal)->sum('debit')) }}</td>
                                <td class="text-end text-danger">{{ format_angka(collect($jurnal)->sum('kredit')) }}</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            @endif
