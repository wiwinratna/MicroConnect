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
            . e(number_format(abs($persen), 1, ',', '.')) . '% <small>vs periode lalu</small></span>';
    };
    $namaSapa = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $untung = $ringkasan['laba'] >= 0;
    $kosong = $ringkasan['pemasukan'] == 0 && $ringkasan['pengeluaran'] == 0 && $ringkasan['laba'] == 0;
    $level = $umkm->level;
@endphp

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
    <form method="GET" action="{{ route('umkm.dashboard') }}" class="dash-filter">
        <i data-lucide="calendar"></i>
        <input type="text" id="daterangePicker" name="daterange" class="form-control form-control-sm" placeholder="Pilih tanggal" aria-label="Rentang tanggal" value="{{ $daterange }}" style="width: 210px;">
        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
    </form>
</div>

<div class="kpi-kesimpulan {{ $kosong ? 'is-netral' : ($untung ? 'is-untung' : 'is-rugi') }}" role="status">
    <span class="kpi-kesimpulan-ikon" aria-hidden="true">{{ $kosong ? '📝' : ($untung ? '😊' : '🤔') }}</span>
    <div>
        @if($kosong)
            Belum ada transaksi pada periode ini. Catat penjualan, pembelian, atau beban agar ringkasan terisi.
        @elseif($untung)
            Pada periode ini usaha Anda <b>untung {{ rupiah($ringkasan['laba']) }}</b>.
        @else
            Pada periode ini usaha Anda <b>rugi {{ rupiah(abs($ringkasan['laba'])) }}</b>. Periksa pengeluaran terbesar Anda.
        @endif
        <a href="{{ route('umkm.laporan.index') }}" class="ms-1 fw-semibold">Lihat rincian &rarr;</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="card kpi-card">
        <span class="stat-icon is-success"><i data-lucide="arrow-down-to-line"></i></span>
        <div class="kpi-isi">
            <div class="stat-label">Pemasukan</div>
            <div class="kpi-angka">{{ rupiah($ringkasan['pemasukan']) }}</div>
            {!! $tren($ringkasan['trenPemasukan']) !!}
            <div class="kpi-catatan">dari {{ format_angka($ringkasan['transaksi']) }} penjualan</div>
        </div>
    </div>
    <div class="card kpi-card">
        <span class="stat-icon is-danger"><i data-lucide="arrow-up-from-line"></i></span>
        <div class="kpi-isi">
            <div class="stat-label">Pengeluaran</div>
            <div class="kpi-angka">{{ rupiah($ringkasan['pengeluaran']) }}</div>
            {!! $tren($ringkasan['trenPengeluaran'], false) !!}
            <div class="kpi-catatan">pembelian dan beban yang dibayar</div>
        </div>
    </div>
    <div class="card kpi-card {{ $untung ? 'kpi-untung' : 'kpi-rugi' }}">
        <span class="stat-icon {{ $untung ? 'is-success' : 'is-warning' }}"><i data-lucide="{{ $untung ? 'trending-up' : 'trending-down' }}"></i></span>
        <div class="kpi-isi">
            <div class="stat-label">{{ $untung ? 'Laba (untung)' : 'Rugi' }}</div>
            <div class="kpi-angka">{{ rupiah(abs($ringkasan['laba'])) }}</div>
            {!! $tren($ringkasan['trenLaba']) !!}
            <div class="kpi-catatan">pendapatan dikurangi semua biaya</div>
        </div>
    </div>
    <div class="card kpi-card">
        <span class="stat-icon"><i data-lucide="landmark"></i></span>
        <div class="kpi-isi">
            <div class="stat-label">Sisa kas</div>
            <div class="kpi-angka">{{ rupiah($ringkasan['sisaKas']) }}</div>
            <span class="kpi-tren is-netral">per {{ $tanggalAkhirLabel }}</span>
            <div class="kpi-catatan">uang tunai yang tercatat</div>
        </div>
    </div>
</div>
