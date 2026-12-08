@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/minect-theme/dashboard.css') }}">
@endpush

@section('content')
<div class="container-fluid p-0">
  @include('admin.partials.dashboard-hero')

  @include('partials.admin.pengingat-periode')

  <div class="row g-3 mb-3">
    {{-- Perlu Perhatian --}}
    <div class="col-12 col-xl-6 d-flex">
      <div class="card flex-fill mb-0" id="perlu-pemantauan">
        <div class="card-header">
          <h2 class="panel-title">
            <span class="stat-icon is-danger"><i data-lucide="triangle-alert"></i></span>
            Perlu Pemantauan
          </h2>
        </div>
        @if(count($warningUmkm))
          <ul class="dash-list">
            @foreach($warningUmkm as $u)
              <li class="baris-klik">
                <div>
                  <div class="name"><a href="{{ route('admin.umkm.show', $u->id) }}" class="stretched-link">{{ $u->nama_usaha }}</a> <span class="badge bg-secondary-subtle ms-1">{{ $u->kode_level }}</span></div>
                  <span class="badge bg-danger-subtle dash-reason"><i data-lucide="info"></i>{{ $u->alasan_prioritas }}</span>
                </div>
                <div class="text-end">
                  <div class="fw-bold small mb-1 money">{{ rupiah($u->omzet) }}</div>
                  <span class="badge bg-{{ $u->badge_color }}-subtle">{{ $u->status_kesehatan }}</span>
                </div>
              </li>
            @endforeach
          </ul>
        @else
          <div class="dash-empty">
            <i data-lucide="circle-check"></i>
            <div>Luar biasa! Tidak ada UMKM yang butuh perhatian serius.</div>
          </div>
        @endif
        <div class="card-footer text-center mt-auto">
          <a href="{{ route('admin.umkm.index') }}" class="btn btn-sm btn-ghost">Lihat semua analitik <i data-lucide="arrow-right" style="width: 14px; height: 14px;"></i></a>
        </div>
      </div>
    </div>

    {{-- Performa Terbaik --}}
    <div class="col-12 col-xl-6 d-flex">
      <div class="card flex-fill mb-0">
        <div class="card-header">
          <h2 class="panel-title">
            <span class="stat-icon is-success"><i data-lucide="award"></i></span>
            UMKM Terbaik Periode Ini
          </h2>
        </div>
        @if(count($topUmkm))
          <ul class="dash-list">
            @foreach($topUmkm as $u)
              <li class="baris-klik">
                <div class="d-flex align-items-center gap-3">
                  <span class="rank-number">#{{ $loop->iteration }}</span>
                  <div>
                    <div class="name"><a href="{{ route('admin.umkm.show', $u->id) }}" class="stretched-link">{{ $u->nama_usaha }}</a> <span class="badge bg-primary-subtle ms-1">{{ $u->kode_level }}</span></div>
                    <div class="stat-note">
                      <span class="me-2">Estimasi Laba: <span class="text-success fw-bold">{{ rupiah($u->laba_bersih) }}</span></span>
                      <span>Margin Profit: {{ is_null($u->margin) ? '—' : $u->margin.'%' }}</span>
                    </div>
                  </div>
                </div>
                <div class="text-end ms-auto">
                  <div class="stat-note">Omzet</div>
                  <div class="fw-bold text-primary money">{{ rupiah($u->omzet) }}</div>
                </div>
              </li>
            @endforeach
          </ul>
        @else
          <div class="dash-empty">
            <i data-lucide="chart-column"></i>
            <div>Belum ada UMKM dengan performa "Sehat" pada periode ini.</div>
          </div>
        @endif
      </div>
    </div>
  </div>

  {{-- Tabel All UMKM --}}
  <div class="card" id="daftar-pertumbuhan">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <h2 class="panel-title">Daftar Pertumbuhan Seluruh UMKM</h2>
      <a href="{{ route('admin.umkm.index') }}" class="btn btn-sm btn-outline-primary">Lihat Master Data</a>
    </div>

    <div class="table-responsive">
      <table class="table table-hover my-0 align-middle tabel-pertumbuhan">
        <thead>
          <tr>
            <th>Usaha</th>
            <th class="text-center">Level</th>
            <th class="text-end">Transaksi</th>
            <th class="text-end">Omzet</th>
            <th class="text-end">Estimasi Laba</th>
            <th class="text-end">Margin</th>
            <th class="text-center">Status</th>
            <th class="text-end"><span class="visually-hidden">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @forelse($allUmkm as $u)
            <tr>
              <td>
                <a href="{{ route('admin.umkm.show', $u->id) }}" class="fw-semibold tautan-nama">{{ $u->nama_usaha }}</a>
                <div class="stat-note">Bergabung {{ \Carbon\Carbon::parse($u->created_at)->isoFormat('D MMM Y') }}</div>
              </td>
              <td class="text-center"><span class="badge bg-secondary-subtle">{{ $u->kode_level }}</span></td>
              <td class="text-end money">{{ format_angka($u->trx) }}</td>
              <td class="text-end money">{{ rupiah($u->omzet) }}</td>
              <td class="text-end money {{ $u->laba_bersih < 0 ? 'text-danger' : 'text-success' }}">{{ rupiah($u->laba_bersih) }}</td>
              <td class="text-end money {{ $u->margin !== null ? ($u->margin < 10 ? 'text-warning' : 'text-success') : 'text-muted' }}">
                {{ is_null($u->margin) ? '—' : number_format($u->margin, 1, ',', '.').'%' }}
              </td>
              <td class="text-center"><span class="badge bg-{{ $u->badge_color }}-subtle">{{ $u->status_kesehatan }}</span></td>
              <td class="text-end">
                <a href="{{ route('admin.umkm.show', $u->id) }}" class="btn btn-sm btn-action btn-action-view" title="Telusuri {{ $u->nama_usaha }}"><i data-lucide="eye"></i> Telusuri</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="dash-empty">
              <i data-lucide="database"></i><br>
              Belum ada data rekaman UMKM yang valid.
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
