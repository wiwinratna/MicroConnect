@extends('layouts.admin')
@section('title', 'Riwayat Pengajuan')

@php
  $total = ($jumlah['disetujui'] ?? 0) + ($jumlah['ditolak'] ?? 0);
@endphp

@section('content')
<div class="container-fluid p-0">

  <div class="mb-3">
    <h1 class="h3 mb-0">Pengajuan <strong>Pendaftaran</strong></h1>
  </div>

  @include('admin.pengajuan._tab', ['jumlahMenunggu' => $jumlah['menunggu'] ?? 0])

  <form method="GET" action="{{ route('admin.pengajuan.riwayat') }}" class="card border-0 shadow-sm mb-3">
    <div class="card-body row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label small" for="status">Status</label>
        <select name="status" id="status" class="form-select form-select-sm">
          <option value="">Semua ({{ $total }})</option>
          <option value="disetujui" @selected(($filter['status'] ?? '') === 'disetujui')>Disetujui ({{ $jumlah['disetujui'] ?? 0 }})</option>
          <option value="ditolak" @selected(($filter['status'] ?? '') === 'ditolak')>Ditolak ({{ $jumlah['ditolak'] ?? 0 }})</option>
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
      <table class="tabel-aksi table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Diputuskan</th>
            <th>Usaha</th>
            <th>Pemilik</th>
            <th>Status</th>
            <th>Level akhir / alasan</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pengajuan as $p)
            <tr>
              <td class="text-nowrap">{{ $p->tanggal_verifikasi?->translatedFormat('j M Y') }}<div class="text-muted small">{{ $p->verifikator?->name ?? '-' }}</div></td>
              <td>{{ $p->nama_usaha }}</td>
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
              <td class="text-end">
                <a href="{{ route('admin.pengajuan.show', $p->id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan yang cocok.</td>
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
