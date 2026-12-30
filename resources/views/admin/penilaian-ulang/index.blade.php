@extends('layouts.admin')
@section('title', 'Tinjau Penilaian Ulang')

@section('content')
<div class="container-fluid p-0">

  <div class="mb-4">
    <h1 class="h3 mb-0">Tinjau <strong>Penilaian Ulang</strong></h1>
  </div>

  <ul class="nav nav-tabs mb-3">
    <li class="nav-item">
      <a class="nav-link {{ $status === 'menunggu' ? 'active' : '' }}" href="{{ route('admin.penilaian-ulang.index', ['status' => 'menunggu']) }}">Menunggu</a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ $status === 'selesai' ? 'active' : '' }}" href="{{ route('admin.penilaian-ulang.index', ['status' => 'selesai']) }}">Selesai</a>
    </li>
  </ul>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="tabel-aksi table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th class="kol-no">No.</th>
            <th>Tanggal</th>
            <th>UMKM</th>
            <th>Periode</th>
            <th class="text-center">Skor</th>
            <th>Rekomendasi</th>
            @if($status === 'selesai') <th>Level akhir</th> @endif
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($penilaian as $n)
            <tr>
              <td class="kol-no">{{ $penilaian->firstItem() + $loop->index }}</td>
              <td class="text-nowrap">{{ $n->tanggal_penilaian?->translatedFormat('j M Y') }}</td>
              <td>{{ $n->umkm?->nama_usaha ?? '-' }}</td>
              <td>{{ ucfirst($n->periode?->nama ?? '') }}</td>
              <td class="text-center">{{ $n->total_skor }}</td>
              <td>
                {{ $n->levelRekomendasi?->nama_level }}
                ({{ ucfirst($n->arah_rekomendasi) }})
              </td>
              @if($status === 'selesai') <td>{{ $n->levelAkhir?->nama_level }}</td> @endif
              <td class="text-end">
                <a href="{{ route('admin.penilaian-ulang.show', $n->id) }}" class="btn btn-sm btn-primary">
                  {{ $status === 'menunggu' ? 'Tinjau' : 'Lihat' }}
                </a>
              </td>
            </tr>
          @empty
            <tr><td colspan="{{ $status === 'selesai' ? 7 : 6 }}" class="text-center text-muted py-4">Tidak ada penilaian ulang pada daftar ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $penilaian->links() }}</div>

</div>
@endsection
