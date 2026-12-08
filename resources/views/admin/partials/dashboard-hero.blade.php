{{-- Admin dashboard header in the same style as the UMKM dashboard: coloured glass band with
     greeting, month filter, one-line conclusion and four clickable figure cards. --}}
@php
    $namaSapa = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $jumlahPantau = count($warningUmkm);
@endphp
<section class="dash-hero mn-grain">
  <div class="dash-head">
    <div>
      <h1>Selamat datang, {{ $namaSapa }}! <span aria-hidden="true">👋</span></h1>
      <p>
        Pantauan UMKM binaan KADIN untuk {{ $periodeString }}.
        <a href="{{ route('admin.umkm.index', ['status' => 'aktif']) }}" class="kpi-level-pill">🏪 {{ format_angka($totalUmkmAktif) }} UMKM aktif</a>
      </p>
    </div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="dash-filter kaca">
      <i data-lucide="calendar"></i>
      <input type="month" name="start_month" class="form-control form-control-sm" aria-label="Bulan awal" value="{{ $startMonth }}" required>
      <i data-lucide="arrow-right"></i>
      <input type="month" name="end_month" class="form-control form-control-sm" aria-label="Bulan akhir" value="{{ $endMonth }}" required>
      <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
      <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-light" title="Kembali ke periode bawaan" aria-label="Kembali ke periode bawaan"><i data-lucide="rotate-ccw" style="width: 15px; height: 15px;"></i></a>
    </form>
  </div>

  <div class="kpi-kesimpulan kaca {{ $jumlahPantau ? 'is-rugi' : 'is-untung' }}" role="status">
    <span class="kpi-kesimpulan-ikon" aria-hidden="true">{{ $jumlahPantau ? '🔎' : '🎉' }}</span>
    <div>
      @if($jumlahPantau)
        <b>{{ format_angka($jumlahPantau) }} UMKM</b> perlu dipantau pada periode ini.
        <a href="#perlu-pemantauan" class="ms-1 fw-semibold">Lihat daftar &rarr;</a>
      @else
        Semua UMKM dalam kondisi <b>sehat</b> pada periode ini.
      @endif
    </div>
  </div>

  <div class="kpi-grid">
    <div class="card kpi-card kaca kartu-klik">
      <div class="kpi-kepala">
        <span class="stat-label">Total omzet UMKM</span>
        <span class="stat-icon is-success"><i data-lucide="wallet"></i></span>
      </div>
      <div class="kpi-angka">{{ rupiah($totalOmzet) }}</div>
      <span class="kpi-tren is-netral">{{ $periodeString }}</span>
      <div class="kpi-catatan">semua UMKM binaan</div>
      <a href="#daftar-pertumbuhan" class="stretched-link"><span class="visually-hidden">Lihat omzet per UMKM</span></a>
    </div>
    <div class="card kpi-card kaca kartu-klik">
      <div class="kpi-kepala">
        <span class="stat-label">UMKM aktif</span>
        <span class="stat-icon"><i data-lucide="users"></i></span>
      </div>
      <div class="kpi-angka">{{ format_angka($totalUmkmAktif) }}</div>
      <span class="kpi-tren is-netral">
        @forelse($levelCounts as $kode => $total)
          @if($kode)<span class="badge bg-primary-subtle me-1">{{ $kode }}: {{ $total }}</span>@endif
        @empty — @endforelse
      </span>
      <div class="kpi-catatan">per level usaha</div>
      <a href="{{ route('admin.umkm.index', ['status' => 'aktif']) }}" class="stretched-link"><span class="visually-hidden">Lihat daftar UMKM aktif</span></a>
    </div>
    <div class="card kpi-card kaca kartu-klik">
      <div class="kpi-kepala">
        <span class="stat-label">Tanpa transaksi</span>
        <span class="stat-icon is-warning"><i data-lucide="activity"></i></span>
      </div>
      <div class="kpi-angka">{{ format_angka($umkmNolTrx) }} <small>UMKM</small></div>
      <span class="kpi-tren is-netral">belum mencatat</span>
      <div class="kpi-catatan">pada periode terpilih</div>
      <a href="#perlu-pemantauan" class="stretched-link"><span class="visually-hidden">Lihat UMKM yang perlu dipantau</span></a>
    </div>
    <div class="card kpi-card kaca kartu-klik">
      <div class="kpi-kepala">
        <span class="stat-label">Tiket terbuka</span>
        <span class="stat-icon is-danger"><i data-lucide="message-circle"></i></span>
      </div>
      <div class="kpi-angka">{{ format_angka($openTickets) }}</div>
      <span class="kpi-tren is-netral">pengaduan &amp; konsultasi</span>
      <div class="kpi-catatan">menunggu tindak lanjut</div>
      <a href="{{ route('admin.tickets.index', ['status' => 'Open']) }}" class="stretched-link"><span class="visually-hidden">Lihat tiket pengaduan terbuka</span></a>
    </div>
  </div>
</section>
