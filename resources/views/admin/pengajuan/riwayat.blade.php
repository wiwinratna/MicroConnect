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

  <div class="card border-0 shadow-sm">
    <div class="card-header">
      <form method="GET" action="{{ route('admin.pengajuan.riwayat') }}" class="saring">
        @include('partials.saring-cari', ['petunjuk' => 'Cari usaha, pemilik, email, atau NIB', 'cariNama' => 'cari'])
        <select name="status" class="form-select" aria-label="Status">
          <option value="">Semua Status ({{ $total }})</option>
          <option value="disetujui" @selected(($filter['status'] ?? '') === 'disetujui')>Disetujui ({{ $jumlah['disetujui'] ?? 0 }})</option>
          <option value="ditolak" @selected(($filter['status'] ?? '') === 'ditolak')>Ditolak ({{ $jumlah['ditolak'] ?? 0 }})</option>
        </select>
        <div class="rentang">
        <i data-lucide="calendar-days"></i>
        <input type="date" name="dari" class="form-control" aria-label="Diputuskan dari tanggal" value="{{ $filter['dari'] ?? '' }}">
        <span>Sampai</span>
        <input type="date" name="sampai" class="form-control" aria-label="Diputuskan sampai tanggal" value="{{ $filter['sampai'] ?? '' }}">
        </div>
        @include('partials.aksi-saring', ['url' => route('admin.pengajuan.riwayat')])
      </form>
      @error('sampai')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    </div>
    <div class="table-responsive">
      <table class="tabel-aksi table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th class="kol-no">No.</th>
            <th>Diputuskan</th>
            <th>Usaha</th>
            <th>Pemilik</th>
            <th>Status</th>
            <th>Level Akhir / Alasan</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pengajuan as $p)
            <tr>
              <td class="kol-no">{{ $pengajuan->firstItem() + $loop->index }}</td>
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
