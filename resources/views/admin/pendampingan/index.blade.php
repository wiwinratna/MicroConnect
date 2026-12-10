@extends('layouts.admin')
@section('title', 'Pendampingan')

@section('content')
<div class="container-fluid p-0">

  <div class="mb-4">
    <h1 class="h3 mb-1"><strong>Pendampingan</strong> UMKM</h1>
    <p class="text-muted small mb-0">
      Satu baris untuk tiap UMKM pada satu periode penilaian ulang. Buka <strong>Detail</strong> untuk melihat opsi dan menandai yang sudah selesai.
      @include('partials.info', ['teks' => 'Konsultasi lanjutan lewat Ticketing UMKM; WhatsApp hanya untuk pemberitahuan.'])
    </p>
  </div>

  @include('admin.pendampingan._tab', ['aktif' => $tab, 'jumlahTab' => $jumlahTab])

  <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Saring per opsi">
    <a href="{{ route('admin.pendampingan.index', ['status' => $tab]) }}"
       class="btn btn-sm {{ $opsiId ? 'btn-outline-secondary' : 'btn-secondary' }}">Semua opsi</a>
    @foreach($opsi as $o)
      @php $jumlah = (int) ($ringkasan[$o->id] ?? 0); @endphp
      @if($o->aktif || $jumlah > 0)
        <a href="{{ route('admin.pendampingan.index', ['status' => $tab, 'opsi' => $o->id]) }}"
           class="btn btn-sm {{ $opsiId === $o->id ? 'btn-primary' : 'btn-outline-primary' }}"
           title="{{ $jumlah }} UMKM masih meminta opsi ini">
          {{ $o->nama }}
          @if($jumlah > 0)<span class="badge bg-light text-primary ms-1">{{ $jumlah }}</span>@endif
        </a>
      @endif
    @endforeach
  </div>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="tabel-aksi table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>UMKM</th>
            <th>Periode</th>
            <th>Level</th>
            <th>Tingkat</th>
            <th class="text-center">Diminta</th>
            <th class="text-center">Selesai</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($daftar as $n)
            <tr>
              <td>
                <div class="fw-semibold">{{ $n->umkm?->nama_usaha ?? '-' }}</div>
                <div class="text-muted small">
                  {{ $n->respon_pendampingan_pada ? 'Dijawab ' . $n->respon_pendampingan_pada->format('d/m/Y') : 'Belum dijawab' }}
                </div>
              </td>
              <td>{{ $n->periode?->nama ?? '-' }}</td>
              <td>{{ $n->umkm?->level?->nama_level ?? '-' }}</td>
              <td>{{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$n->tingkat_pendampingan] ?? '-' }}</td>
              <td class="text-center">{{ $n->jumlah_diminta }}</td>
              <td class="text-center">{{ $n->jumlah_selesai }}</td>
              <td class="text-end text-nowrap">
                <a href="{{ route('admin.pendampingan.show', $n->id) }}" class="btn btn-sm btn-primary">Detail</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada UMKM pada daftar ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $daftar->links() }}</div>

</div>
@endsection
