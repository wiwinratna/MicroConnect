@extends('layouts.admin')
@section('title', 'Pendampingan')

@section('content')
<div class="container-fluid p-0">

  <div class="mb-4">
    <h1 class="h3 mb-0"><strong>Pendampingan</strong> UMKM @include('partials.info', ['teks' => 'Konsultasi lanjutan lewat Ticketing UMKM; WhatsApp hanya untuk pemberitahuan.'])</h1>
  </div>

  @include('admin.pendampingan._tab', ['aktif' => $tab, 'jumlahTab' => $jumlahTab])

  <form method="GET" action="{{ route('admin.pendampingan.index') }}" class="mb-3" style="max-width: 320px;">
    <input type="hidden" name="status" value="{{ $tab }}">
    <select name="opsi" class="form-select" aria-label="Saring per pendampingan" onchange="this.form.submit()">
      <option value="">Semua pendampingan</option>
      @foreach($opsi as $o)
        @php $jumlah = (int) ($ringkasan[$o->id] ?? 0); @endphp
        @if($o->aktif || $jumlah > 0)
          <option value="{{ $o->id }}" @selected($opsiId === $o->id)>{{ $o->nama }}{{ $jumlah > 0 ? " ({$jumlah})" : '' }}</option>
        @endif
      @endforeach
    </select>
    <noscript><button type="submit" class="btn btn-primary mt-2">Tampilkan</button></noscript>
  </form>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="tabel-aksi table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>UMKM</th>
            <th>Level</th>
            <th>Kebutuhan</th>
            <th>Selesai</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($daftar as $n)
            <tr>
              <td>
                <div class="fw-semibold">{{ $n->umkm?->nama_usaha ?? '-' }}</div>
                <div class="text-muted small">
                  {{ $n->periode?->nama ?? '-' }}
                </div>
              </td>
              <td>{{ $n->umkm?->level?->nama_level ?? '-' }}</td>
              <td>{{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$n->tingkat_pendampingan] ?? '-' }}</td>
              <td>{{ $n->jumlah_selesai }} dari {{ $n->jumlah_selesai + $n->jumlah_diminta }}</td>
              <td class="text-end text-nowrap">
                <a href="{{ route('admin.pendampingan.show', $n->id) }}" class="btn btn-sm btn-primary">Detail</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada UMKM pada daftar ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-3">{{ $daftar->links() }}</div>

</div>
@endsection
