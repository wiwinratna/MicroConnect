@extends('layouts.admin')
@section('title', 'Riwayat Pengajuan')

@php
  $total = ($jumlah['disetujui'] ?? 0) + ($jumlah['ditolak'] ?? 0);
@endphp

@section('content')
<div class="container-fluid p-0">

  <div class="mb-3">
    <h1 class="h3 mb-1">Pengajuan <strong>Pendaftaran</strong></h1>
    <p class="text-muted small mb-0">Semua pengajuan yang sudah disetujui atau ditolak, beserta alasan dan admin yang memutuskan.</p>
  </div>

  @include('admin.pengajuan._tab', ['jumlahMenunggu' => $jumlah['menunggu'] ?? 0])

  <div class="row g-3 mb-3">
    <div class="col-sm-4">
      <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
        <div class="text-muted small">Sudah diputuskan</div>
        <div class="h4 mb-0">{{ $total }}</div>
      </div></div>
    </div>
    <div class="col-sm-4">
      <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
        <div class="text-muted small">Disetujui</div>
        <div class="h4 mb-0 text-success">{{ $jumlah['disetujui'] ?? 0 }}</div>
      </div></div>
    </div>
    <div class="col-sm-4">
      <div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
        <div class="text-muted small">Ditolak</div>
        <div class="h4 mb-0 text-danger">{{ $jumlah['ditolak'] ?? 0 }}</div>
      </div></div>
    </div>
  </div>

  <form method="GET" action="{{ route('admin.pengajuan.riwayat') }}" class="card border-0 shadow-sm mb-3">
    <div class="card-body row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label small" for="status">Status</label>
        <select name="status" id="status" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="disetujui" @selected(($filter['status'] ?? '') === 'disetujui')>Disetujui</option>
          <option value="ditolak" @selected(($filter['status'] ?? '') === 'ditolak')>Ditolak</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small" for="cari">Cari</label>
        <input type="search" name="cari" id="cari" class="form-control form-control-sm" maxlength="100"
               value="{{ $filter['cari'] ?? '' }}" placeholder="Nama usaha, pemilik, email, atau NIB">
      </div>
      <div class="col-md-2">
        <label class="form-label small" for="dari">Diputuskan dari</label>
        <input type="date" name="dari" id="dari" class="form-control form-control-sm" value="{{ $filter['dari'] ?? '' }}">
      </div>
      <div class="col-md-2">
        <label class="form-label small" for="sampai">Sampai</label>
        <input type="date" name="sampai" id="sampai" class="form-control form-control-sm" value="{{ $filter['sampai'] ?? '' }}">
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary flex-fill">Tampilkan</button>
        <a href="{{ route('admin.pengajuan.riwayat') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
      </div>
      @error('sampai')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
    </div>
  </form>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Diputuskan</th>
            <th>Usaha</th>
            <th>Pemilik</th>
            <th>Status</th>
            <th>Level akhir / alasan</th>
            <th>Oleh</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pengajuan as $p)
            <tr>
              <td class="text-nowrap">{{ $p->tanggal_verifikasi?->format('d/m/Y H:i') }}</td>
              <td>{{ $p->nama_usaha }}<div class="text-muted small">NIB: {{ $p->nib ?: '-' }}</div></td>
              <td>{{ $p->nama_pemilik }}<div class="text-muted small">{{ $p->email }}</div></td>
              <td>
                <span class="badge bg-{{ $p->status === 'disetujui' ? 'success' : 'danger' }}">{{ ucfirst($p->status) }}</span>
              </td>
              <td class="small" style="max-width: 320px;">
                @if($p->status === 'disetujui')
                  {{ $p->penilaian?->levelAkhir?->nama_level ?? '-' }}
                @else
                  {{ \Illuminate\Support\Str::limit($p->alasan_penolakan, 120) }}
                @endif
              </td>
              <td class="small">{{ $p->verifikator?->name ?? '-' }}</td>
              <td class="text-end">
                <a href="{{ route('admin.pengajuan.show', $p->id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan yang cocok.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($pengajuan->hasPages())
      <div class="card-body border-top py-2">{{ $pengajuan->links() }}</div>
    @endif
  </div>

</div>
@endsection
