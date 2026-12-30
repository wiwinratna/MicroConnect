@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/minect-theme/dashboard.css') }}">
@endpush

@section('content')
<div class="container-fluid p-0">
  @include('admin.partials.dashboard-hero')

  @include('partials.admin.pengingat-periode')

  <div class="row g-3 mb-3">
    <div class="col-12 col-xl-6 d-flex">
      <div class="card dash-panel flex-fill mb-0" id="perlu-pemantauan">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
          <h2 class="panel-title">Perlu pemantauan</h2>
          @if($jumlahPantau > count($warningUmkm))
            <a href="#daftar-pertumbuhan" class="dash-lihat">Lihat semua ({{ format_angka($jumlahPantau) }})</a>
          @endif
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th class="kol-no">No.</th><th>UMKM</th><th>Masalah</th><th class="text-end">Omzet</th></tr></thead>
            <tbody>
              @forelse($warningUmkm as $u)
                <tr class="baris-klik">
                  <td class="kol-no">{{ $loop->iteration }}</td>
                  <td><a href="{{ route('admin.umkm.show', $u->id) }}" class="stretched-link fw-semibold">{{ $u->nama_usaha }}</a></td>
                  <td>{{ $u->alasan_prioritas }}</td>
                  <td class="text-end money">{{ rupiah($u->omzet) }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada UMKM yang perlu dipantau.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-6 d-flex">
      <div class="card dash-panel flex-fill mb-0">
        <div class="card-header"><h2 class="panel-title">UMKM terbaik periode ini</h2></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th class="kol-no">No.</th><th>UMKM</th><th class="text-end">Omzet</th><th class="text-end">Laba</th></tr></thead>
            <tbody>
              @forelse($topUmkm as $u)
                <tr class="baris-klik">
                  <td class="kol-no">{{ $loop->iteration }}</td>
                  <td><a href="{{ route('admin.umkm.show', $u->id) }}" class="stretched-link fw-semibold">{{ $u->nama_usaha }}</a></td>
                  <td class="text-end money">{{ rupiah($u->omzet) }}</td>
                  <td class="text-end money">{{ rupiah($u->laba_bersih) }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada UMKM berstatus sehat.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  {{-- Tabel All UMKM --}}
  <div class="card" id="daftar-pertumbuhan">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <h2 class="panel-title">Daftar pertumbuhan seluruh UMKM</h2>
      <a href="{{ route('admin.umkm.index') }}" class="dash-lihat">Lihat data UMKM</a>
    </div>

    <div class="table-responsive">
      <table class="tabel-aksi table table-hover my-0 align-middle tabel-pertumbuhan">
        <thead>
          <tr>
            <th class="kol-no">No.</th>
            <th>Usaha</th>
            <th>Level</th>
            <th class="text-end">Transaksi</th>
            <th class="text-end">Omzet</th>
            <th class="text-end">Laba</th>
            <th class="text-end">Margin</th>
            <th class="text-center">Status</th>
            <th class="text-end"><span class="visually-hidden">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @forelse($allUmkm as $u)
            <tr>
              <td class="kol-no">{{ $allUmkm->firstItem() + $loop->index }}</td>
              <td>
                <a href="{{ route('admin.umkm.show', $u->id) }}" class="fw-semibold tautan-nama">{{ $u->nama_usaha }}</a>
                <div class="stat-note">Bergabung {{ \Carbon\Carbon::parse($u->created_at)->isoFormat('D MMM Y') }}</div>
              </td>
              <td>{{ label_level($u->kode_level) }}</td>
              <td class="text-end money">{{ format_angka($u->trx) }}</td>
              <td class="text-end money">{{ rupiah($u->omzet) }}</td>
              <td class="text-end money {{ $u->laba_bersih < 0 ? 'text-danger' : 'text-success' }}">{{ rupiah($u->laba_bersih) }}</td>
              <td class="text-end money {{ $u->margin !== null ? ($u->margin < 10 ? 'text-warning' : 'text-success') : 'text-muted' }}">
                {{ is_null($u->margin) ? '—' : number_format($u->margin, 1, ',', '.').'%' }}
              </td>
              <td class="text-center"><span class="badge bg-{{ $u->badge_color }}-subtle">{{ $u->status_kesehatan }}</span></td>
              <td class="text-end">
                <a href="{{ route('admin.umkm.show', $u->id) }}" class="btn btn-sm btn-outline-primary" title="Detail {{ $u->nama_usaha }}">Detail</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="dash-empty">
              <i data-lucide="database"></i><br>
              Belum ada data UMKM.
            </td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($allUmkm->hasPages())
    <div class="card-footer">
      <div class="d-flex justify-content-center">
        {{ $allUmkm->links() }}
      </div>
    </div>
    @endif
  </div>
</div>
@endsection
