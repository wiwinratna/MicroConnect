{{-- Greeting, date filter and the key figures: money in, money out, profit or loss and
     remaining cash, so owners see the essentials without opening the report menu. --}}
@php
    $tren = function (?float $persen, bool $naikBaik = true) {
        if ($persen === null) {
            return '<span class="kpi-tren is-netral">Belum ada pembanding</span>';
        }
        $naik = $persen >= 0;
        $baik = $naik === $naikBaik;
        return '<span class="kpi-tren ' . ($baik ? 'is-baik' : 'is-buruk') . '">' . ($naik ? '↑' : '↓') . ' '
            . e(number_format(abs($persen), 1, ',', '.')) . '% <span class="fw-normal">vs periode lalu</span></span>';
    };
    $namaSapa = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $untung = $ringkasan['laba'] >= 0;
    $kosong = $ringkasan['pemasukan'] == 0 && $ringkasan['pengeluaran'] == 0 && $ringkasan['laba'] == 0;
    $level = $umkm->level;
    // Each figure card opens its detail: the report month follows the end of the chosen range.
    $bulanLaporan = \Carbon\Carbon::parse(explode(' sampai ', $daterange)[1] ?? now())->format('Y-m');
    $keLaporan = fn (string $tab) => route('umkm.laporan.index', ['bulan' => $bulanLaporan]) . '#' . $tab;
    $tautanKpi = [
        'Pemasukan' => modul_boleh('penjualan') ? route('umkm.penjualan.index') : $keLaporan('tab-jual'),
        'Pengeluaran' => $keLaporan('tab-ringkasan'),
        'Laba' => $keLaporan('tab-labarugi'),
        'Sisa kas' => $keLaporan('tab-kas'),
    ];
@endphp

<section class="dash-hero mn-grain">
<div class="dash-head">
    <div>
        <h1>Selamat datang, {{ $namaSapa }}! <span aria-hidden="true">👋</span></h1>
        <p>
            Ringkasan usaha Anda untuk {{ $labelRentang }}.
            @if($level)
                <a href="{{ route('umkm.penilaian.index') }}" class="kpi-level-pill">⭐ Level {{ preg_replace('/\D/', '', $level->kode) }} · {{ preg_replace('/^Level\s*\d+\s*-\s*/', '', $level->nama_level) }}</a>
            @endif
        </p>
    </div>
    <form method="GET" action="{{ route('umkm.dashboard') }}" class="dash-filter kaca">
        <i data-lucide="calendar"></i>
        <input type="text" id="daterangePicker" name="daterange" class="form-control form-control-sm" placeholder="Pilih tanggal" aria-label="Rentang tanggal" value="{{ $daterange }}">
        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
    </form>
</div>

<div class="kpi-kesimpulan kaca {{ $kosong ? 'is-netral' : ($untung ? 'is-untung' : 'is-rugi') }}" role="status">
    <span class="kpi-kesimpulan-ikon" aria-hidden="true">{{ $kosong ? '📝' : ($untung ? '😊' : '🤔') }}</span>
    <div>
        @if($kosong)
            Belum ada transaksi pada periode ini.
        @elseif($untung)
            Pada periode ini usaha Anda <b>untung {{ rupiah($ringkasan['laba']) }}</b>.
        @else
            Pada periode ini usaha Anda <b>rugi {{ rupiah(abs($ringkasan['laba'])) }}</b>.
        @endif
        <a href="{{ route('umkm.laporan.index') }}" class="ms-1 fw-semibold">Lihat rincian &rarr;</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="card kpi-card kaca kartu-klik">
        <div class="kpi-kepala">
            <span class="stat-label">Pemasukan</span>
            <span class="stat-icon is-success"><i data-lucide="arrow-down-to-line"></i></span>
        </div>
        <div class="kpi-angka">{{ rupiah($ringkasan['pemasukan']) }}</div>
        {!! $tren($ringkasan['trenPemasukan']) !!}
        <div class="kpi-catatan">dari {{ format_angka($ringkasan['transaksi']) }} penjualan</div>
        <a href="{{ $tautanKpi['Pemasukan'] }}" class="stretched-link"><span class="visually-hidden">Lihat rincian Pemasukan</span></a>
    </div>
    <div class="card kpi-card kaca kartu-klik">
        <div class="kpi-kepala">
            <span class="stat-label">Pengeluaran</span>
            <span class="stat-icon is-danger"><i data-lucide="arrow-up-from-line"></i></span>
        </div>
        <div class="kpi-angka">{{ rupiah($ringkasan['pengeluaran']) }}</div>
        {!! $tren($ringkasan['trenPengeluaran'], false) !!}
        <div class="kpi-catatan">pembelian + beban dibayar</div>
        <a href="{{ $tautanKpi['Pengeluaran'] }}" class="stretched-link"><span class="visually-hidden">Lihat rincian Pengeluaran</span></a>
    </div>
    <div class="card kpi-card kaca kartu-klik {{ $untung ? 'kpi-untung' : 'kpi-rugi' }}">
        <div class="kpi-kepala">
            <span class="stat-label">{{ $untung ? 'Laba (untung)' : 'Rugi' }}</span>
            <span class="stat-icon {{ $untung ? 'is-success' : 'is-warning' }}"><i data-lucide="{{ $untung ? 'trending-up' : 'trending-down' }}"></i></span>
        </div>
        <div class="kpi-angka">{{ rupiah(abs($ringkasan['laba'])) }}</div>
        {!! $tren($ringkasan['trenLaba']) !!}
        <div class="kpi-catatan">pendapatan − semua biaya</div>
        <a href="{{ $tautanKpi['Laba'] }}" class="stretched-link"><span class="visually-hidden">Lihat rincian {{ $untung ? 'Laba' : 'Rugi' }}</span></a>
    </div>
    <div class="card kpi-card kaca kartu-klik">
        <div class="kpi-kepala">
            <span class="stat-label">Sisa kas</span>
            <span class="stat-icon"><i data-lucide="landmark"></i></span>
        </div>
        <div class="kpi-angka">{{ rupiah($ringkasan['sisaKas']) }}</div>
        <span class="kpi-tren is-netral">per {{ $tanggalAkhirLabel }}</span>
        <div class="kpi-catatan">uang tunai tercatat</div>
        <a href="{{ $tautanKpi['Sisa kas'] }}" class="stretched-link"><span class="visually-hidden">Lihat rincian Sisa kas</span></a>
    </div>
</div>
</section>
