@extends('layouts.umkm')

@section('title', 'Dashboard UMKM')

@push('styles')
{{-- Flatpickr CSS --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="{{ asset('css/minect-theme/dashboard.css') }}">
@endpush

@section('content')
@include('umkm.dashboard.partials.sambutan-kpi')

@include('partials.umkm.pengingat-profil')

@if(isset($iuranBelumLunas))
<div class="alert alert-warning dash-dues mb-3">
    <div>
        <strong class="d-block mb-1">⚠️ Iuran Aplikasi Menunggu Pembayaran</strong>
        <span>{{ \Carbon\Carbon::createFromFormat('Y-m', $iuranBelumLunas->periode)->isoFormat('MMMM Y') }} · <strong>{{ rupiah($iuranBelumLunas->nominal) }}</strong>@if($iuranBelumLunas->jatuh_tempo) · tenggat {{ $iuranBelumLunas->jatuh_tempo->isoFormat('D MMMM Y') }}@endif</span>
    </div>
    <div>
        <a href="{{ route('umkm.iuran.index') }}" class="btn btn-warning">Bayar Sekarang &rarr;</a>
    </div>
</div>
@endif

@include('umkm.dashboard.partials.aktivitas-info')

{{-- STOK MENIPIS + TRANSAKSI TERAKHIR --}}
@if(modul_boleh('bahan_baku') || modul_boleh('penjualan'))
<div class="row g-3 mb-3">
    @if(modul_boleh('bahan_baku'))
    <div class="col-xl-5">
        <div class="card h-100 mb-0">
            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                <h2 class="panel-title">
                    <span class="stat-icon is-warning"><i data-lucide="package"></i></span>
                    Stok Bahan Menipis
                </h2>
                <a href="{{ route('umkm.bahan.index') }}" class="dash-lihat">Lihat bahan &rarr;</a>
            </div>
            @if($bahanMenipis->count())
                <ul class="dash-list">
                    @foreach($bahanMenipis as $b)
                        <li>
                            <span class="fw-semibold">{{ $b->nama_bahan }}</span>
                            <span class="badge bg-danger-subtle">Sisa: {{ format_angka($b->current_stok) }} {{ $b->satuan }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="card-body">
                    <div class="dash-calm">
                        <span aria-hidden="true">✅</span> Stok bahan baku terpantau aman.
                    </div>
                </div>
            @endif
        </div>
    </div>
    @endif

    @if(modul_boleh('penjualan'))
    <div class="{{ modul_boleh('bahan_baku') ? 'col-xl-7' : 'col-12' }}">
        <div class="card h-100 mb-0">
            <div class="card-header d-flex justify-content-between align-items-center gap-2">
                <h2 class="panel-title">
                    <span class="stat-icon"><i data-lucide="receipt-text"></i></span>
                    Penjualan Terakhir
                </h2>
                <a href="{{ route('umkm.penjualan.index') }}" class="dash-lihat">Lihat semua &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode</th>
                            <th>Pembeli</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($penjualanTerakhir as $pj)
                            <tr class="baris-klik">
                                <td class="money">{{ \Carbon\Carbon::parse($pj->tanggal)->format('d/m/Y') }}</td>
                                <td class="money fw-semibold">
                                    {{-- Opens the sales list filtered to this sale, with its receipt shown --}}
                                    <a href="{{ route('umkm.penjualan.index', ['search' => $pj->kode_penjualan, 'lihat' => $pj->kode_penjualan]) }}" class="stretched-link text-primary" title="Lihat detail penjualan">{{ $pj->kode_penjualan }}</a>
                                </td>
                                <td>{{ $pj->pembeli ?? '-' }}</td>
                                <td class="text-end fw-bold money">{{ rupiah($pj->total) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-muted text-center py-3">Belum ada penjualan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endif

{{-- PRODUK TERLARIS --}}
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 class="panel-title mb-0">Top 5 Produk ({{ $labelRentang }})</h2>
            <a href="{{ route('umkm.produk.index') }}" class="dash-lihat">Lihat produk &rarr;</a>
        </div>
        <div class="dash-chart">
            <canvas id="chartTopProduk" role="img" aria-label="Grafik lima produk terlaris"></canvas>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Chart.js & Flatpickr CDN --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        flatpickr("#daterangePicker", {
            mode: "range",
            maxDate: "today",
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            locale: window.MINECT_LOCALE_ID || "default",
            defaultDate: @json(explode(' sampai ', $daterange ?? '')),
            // The visible field sizes itself to the dates it shows (field-sizing in dashboard.css).
        });
    });

    const labelsGrafik = @json($labelsGrafik);
    const dataGrafik   = @json($dataGrafik);

    const topLabels = @json($topLabels);
    const topData   = @json($topData);

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#5C6A80';
    Chart.defaults.scale.grid.color = '#E1E8F1';

    const tooltip = { backgroundColor: '#26364D', padding: 10, cornerRadius: 8, titleFont: { size: 13 }, bodyFont: { size: 13 } };
    const angka = new Intl.NumberFormat('id-ID', { notation: 'compact' });

    // Activity: money in vs money out per day (cash account)
    const harian = @json($harian);
    const kanvasAktivitas = document.getElementById('chartAktivitas');
    const isiGradasi = kanvasAktivitas.getContext('2d').createLinearGradient(0, 0, 0, 250);
    isiGradasi.addColorStop(0, 'rgba(58, 107, 196, 0.28)');
    isiGradasi.addColorStop(1, 'rgba(58, 107, 196, 0)');
    new Chart(kanvasAktivitas, {
        type: 'line',
        data: {
            labels: labelsGrafik,
            datasets: [{
                label: 'Pemasukan',
                data: harian.masuk,
                tension: 0.4,
                borderColor: '#3A6BC4',
                backgroundColor: isiGradasi,
                borderWidth: 2.5,
                fill: true,
                pointRadius: 0,
                pointHoverRadius: 5
            }, {
                label: 'Pengeluaran',
                data: harian.keluar,
                tension: 0.4,
                borderColor: '#E8875F',
                borderWidth: 2.5,
                borderDash: [6, 4],
                fill: false,
                pointRadius: 0,
                pointHoverRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: Object.assign({
                    callbacks: { label: (c) => c.dataset.label + ': Rp ' + c.parsed.y.toLocaleString('id-ID') }
                }, tooltip)
            },
            scales: {
                y: { beginAtZero: true, border: { display: false }, ticks: { callback: (v) => angka.format(v) } },
                x: { border: { display: false }, grid: { display: false } }
            }
        }
    });

    // Top produk
    new Chart(document.getElementById('chartTopProduk'), {
        type: 'bar',
        data: {
            labels: topLabels,
            datasets: [{
                label: 'Qty Terjual',
                data: topData,
                backgroundColor: '#5B91E2',
                borderRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: tooltip },
            scales: {
                y: { beginAtZero: true, border: { display: false } },
                x: { border: { display: false }, grid: { display: false } }
            }
        }
    });
</script>
@endpush
