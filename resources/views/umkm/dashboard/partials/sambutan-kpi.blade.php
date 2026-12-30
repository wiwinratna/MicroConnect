{{-- Greeting, date filter, one sentence with the result, and the four key figures. --}}
@php
    $namaSapa = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $laba = $ringkasan['laba'];
    $kosong = $ringkasan['pemasukan'] == 0 && $ringkasan['pengeluaran'] == 0 && $laba == 0;
    // Change against the earlier period in words; without an earlier period the fallback is shown.
    $banding = fn (?float $persen, string $cadangan) => $persen === null ? $cadangan
        : ($persen >= 0 ? 'Naik ' : 'Turun ') . number_format(abs($persen), 1, ',', '.') . '% dari periode lalu';
    // Each figure opens its detail: the report month follows the end of the chosen range.
    $bulanLaporan = \Carbon\Carbon::parse(explode(' sampai ', $daterange)[1] ?? now())->format('Y-m');
    $keLaporan = fn (string $tab) => route('umkm.laporan.index', ['bulan' => $bulanLaporan]) . '#' . $tab;
    $angka = [
        ['label' => 'Pemasukan', 'nilai' => rupiah($ringkasan['pemasukan']),
         'ket' => $banding($ringkasan['trenPemasukan'], format_angka($ringkasan['transaksi']) . ' penjualan'),
         'url' => modul_boleh('penjualan') ? route('umkm.penjualan.index') : $keLaporan('tab-jual')],
        ['label' => 'Pengeluaran', 'nilai' => rupiah($ringkasan['pengeluaran']),
         'ket' => $banding($ringkasan['trenPengeluaran'], 'Pembelian dan beban'), 'url' => $keLaporan('tab-ringkasan')],
        ['label' => $laba >= 0 ? 'Laba (Untung)' : 'Rugi', 'nilai' => rupiah(abs($laba)),
         'ket' => $banding($ringkasan['trenLaba'], 'Pendapatan dikurangi biaya'), 'url' => $keLaporan('tab-labarugi'),
         'kelas' => $kosong ? '' : ($laba >= 0 ? 'is-untung' : 'is-rugi')],
        ['label' => 'Sisa Kas', 'nilai' => rupiah($ringkasan['sisaKas']),
         'ket' => 'Per ' . $tanggalAkhirLabel, 'url' => $keLaporan('tab-kas')],
    ];
@endphp

<section class="dash-atas">
    <div class="dash-head">
        <div>
            <h1 class="h3">Selamat Datang, {{ $namaSapa }}!<span class="visually-hidden mn-peran-umkm">Akun UMKM</span></h1>
            <p>
                @if($umkm->level)
                    Level Usaha: <a href="{{ route('umkm.penilaian.index') }}">{{ $umkm->level->nama_level }}</a>
                @endif
                @if($kosong)
                    <span class="d-block mt-1">Belum ada transaksi pada periode ini.</span>
                @endif
            </p>
        </div>
        <form method="GET" action="{{ route('umkm.dashboard') }}" class="saring">
            <div class="rentang">
            <i data-lucide="calendar-days"></i>
            <input type="date" name="tanggal_mulai" class="form-control" aria-label="Tanggal awal" value="{{ $tanggalMulai }}" max="{{ now()->toDateString() }}" required>
            <span>Sampai</span>
            <input type="date" name="tanggal_akhir" class="form-control" aria-label="Tanggal akhir" value="{{ $tanggalAkhir }}" max="{{ now()->toDateString() }}" required>
            </div>
            @include('partials.aksi-saring', ['url' => route('umkm.dashboard')])
        </form>
    </div>

    @include('partials.angka-dashboard')
</section>
