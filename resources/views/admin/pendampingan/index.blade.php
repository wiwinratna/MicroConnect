@extends('layouts.admin')
@section('title', 'Pendampingan')

@section('content')
<div class="container-fluid p-0">

  <div class="mb-4">
    <h1 class="h3 mb-1"><strong>Pendampingan</strong> UMKM</h1>
    <p class="text-muted small mb-0">
      Pendampingan yang dipilih UMKM setelah penilaian ulang. Saring per opsi untuk mengelompokkan UMKM dengan kebutuhan yang sama.
      @include('partials.info', ['teks' => 'Konsultasi lanjutan lewat Ticketing UMKM; WhatsApp hanya untuk pemberitahuan.'])
    </p>
  </div>

  @include('admin.pendampingan._tab', ['aktif' => $status])

  <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Saring per opsi">
    <a href="{{ route('admin.pendampingan.index', ['status' => $status]) }}"
       class="btn btn-sm {{ $opsiId ? 'btn-outline-secondary' : 'btn-secondary' }}">Semua opsi</a>
    @foreach($opsi as $o)
      @php $jumlah = (int) ($ringkasan[$o->id] ?? 0); @endphp
      @if($o->aktif || $jumlah > 0)
        <a href="{{ route('admin.pendampingan.index', ['status' => $status, 'opsi' => $o->id]) }}"
           class="btn btn-sm {{ $opsiId === $o->id ? 'btn-primary' : 'btn-outline-primary' }}">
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
            <th>{{ $status === 'selesai' ? 'Selesai' : 'Diminta' }}</th>
            <th>UMKM</th>
            <th>Pendampingan</th>
            <th>Level</th>
            <th>Tingkat</th>
            <th>Periode</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($daftar as $d)
            @php $n = $d->penilaian; @endphp
            <tr>
              <td class="text-nowrap">{{ ($status === 'selesai' ? $d->selesai_pada : $d->dipilih_pada)?->format('d/m/Y') }}</td>
              <td>{{ $n?->umkm?->nama_usaha ?? '-' }}</td>
              <td>
                {{ $d->opsi?->nama }}
                @if($d->opsi?->kelompok === 'opsional')<span class="badge bg-light text-muted border ms-1">opsional</span>@endif
              </td>
              <td>{{ $n?->umkm?->level?->nama_level ?? '-' }}</td>
              <td>{{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$n?->tingkat_pendampingan] ?? '-' }}</td>
              <td>{{ $n?->periode?->nama ?? '-' }}</td>
              <td class="text-end text-nowrap">
                @if($n)
                  <a href="{{ route('admin.penilaian-ulang.show', $n->id) }}" class="btn btn-sm btn-outline-secondary">Lihat penilaian</a>
                @endif
                @if($d->status === 'dipilih')
                  <form method="POST" action="{{ route('admin.pendampingan.selesai', $d->id) }}" class="d-inline">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-success">Tandai selesai</button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pendampingan pada daftar ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $daftar->links() }}</div>

</div>
@endsection
