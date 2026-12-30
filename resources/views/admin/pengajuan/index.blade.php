@extends('layouts.admin')
@section('title', 'Pengajuan Pendaftaran')

@section('content')
<div class="container-fluid p-0">

  <div class="mb-3">
    <h1 class="h3 mb-0">Pengajuan <strong>Pendaftaran</strong></h1>
  </div>

  @include('admin.pengajuan._tab', ['jumlahMenunggu' => $pengajuan->count()])

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="tabel-aksi table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th class="kol-no">No.</th>
            <th>Tanggal</th>
            <th>Pemilik</th>
            <th>Usaha</th>
            <th>Rekomendasi</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pengajuan as $p)
            <tr>
              <td class="kol-no">{{ $loop->iteration }}</td>
              <td class="text-nowrap">{{ $p->tanggal_pengajuan?->translatedFormat('j M Y') }}</td>
              <td>{{ $p->nama_pemilik }}<div class="text-muted small">{{ $p->email }}</div></td>
              <td>
                {{ $p->nama_usaha }}
                <div class="text-muted small">{{ \App\Models\RumpunUsaha::namaDari($p->rumpun) }} · {{ $p->jenisUsaha?->nama }}</div>
                @if(($ditolakSebelumnya[$p->id] ?? 0) > 0)
                  <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Pernah ditolak {{ $ditolakSebelumnya[$p->id] }}&times;</span></div>
                @endif
              </td>
              <td>
                {{ $p->penilaian?->levelRekomendasi?->nama_level }}
                @if($p->perlu_keputusan_admin)
                  <span class="badge bg-warning text-dark ms-1">Perlu keputusan Admin</span>
                @endif
              </td>
              <td class="text-end">
                <a href="{{ route('admin.pengajuan.show', $p->id) }}" class="btn btn-sm btn-primary">Tinjau</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

</div>
@endsection
