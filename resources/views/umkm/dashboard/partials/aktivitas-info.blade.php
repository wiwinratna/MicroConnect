{{-- Activity chart (income vs money out) and the "important information" box. --}}
<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card h-100 mb-0">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="panel-title mb-0">Ringkasan Aktivitas <a href="{{ route('umkm.laporan.index') }}#tab-ringkasan" class="dash-lihat ms-2">Rincian &rarr;</a></h2>
                    <div class="d-flex gap-3 small text-muted">
                        <span><span class="titik-legenda" style="background:#3A6BC4"></span>Pemasukan</span>
                        <span><span class="titik-legenda" style="background:#E8875F"></span>Pengeluaran</span>
                    </div>
                </div>
                <div class="dash-chart" style="height: 250px;">
                    <canvas id="chartAktivitas" role="img" aria-label="Grafik pemasukan dan pengeluaran per hari"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100 mb-0 info-penting">
            <div class="card-body">
                <h2 class="panel-title mb-3">Informasi Penting</h2>
                <ul class="info-daftar">
                    @foreach($informasi as $i)
                        <li>
                            <span class="stat-icon {{ ['warning' => 'is-warning', 'danger' => 'is-danger', 'success' => 'is-success'][$i['warna']] ?? '' }}"><i data-lucide="{{ $i['ikon'] }}"></i></span>
                            <div>
                                <div class="fw-bold">{{ $i['judul'] }}</div>
                                <div class="small text-muted">{{ $i['teks'] }}</div>
                                @if($i['url'])
                                    <a href="{{ $i['url'] }}" class="small fw-semibold">{{ $i['tombol'] }} &rarr;</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
