@extends('layouts.admin')
@section('title', 'Detail Pendampingan')

@php
  $warnaStatus = ['ditawarkan' => 'secondary', 'dipilih' => 'primary', 'tidak_dipilih' => 'light text-muted border', 'selesai' => 'success'];
  $umkm = $penilaian->umkm;
@endphp

@section('content')
<div class="container-fluid p-0">

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h1 class="h3 mb-1">Pendampingan <strong>{{ $umkm?->nama_usaha }}</strong></h1>
      <p class="text-muted small mb-0">
        {{ $penilaian->periode?->nama ?? 'Tanpa periode' }}
        @if($penilaian->periode)
          ({{ $penilaian->periode->tanggal_mulai->format('d/m/Y') }} - {{ $penilaian->periode->tanggal_selesai->format('d/m/Y') }})
        @endif
        &middot; Level akhir: {{ $penilaian->levelAkhir?->nama_level ?? '-' }}
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('admin.penilaian-ulang.show', $penilaian->id) }}" class="btn btn-outline-secondary">Lihat penilaian</a>
      <a href="{{ route('admin.tickets.index') }}" class="btn btn-outline-secondary">Ticketing UMKM</a>
      <a href="{{ route('admin.pendampingan.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <h2 class="h5 mb-2">Tingkat kebutuhan</h2>
          <p class="mb-2">
            <strong>{{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$rek['tingkat']] ?? '-' }}</strong>
            <span class="text-muted small">({{ $rek['poin'] }} poin)</span>
          </p>
          @if(count($rek['faktor']))
            <ul class="small ps-3 mb-2">
              @foreach($rek['faktor'] as $f)
                <li>{{ $f['label'] }}@if($f['poin'] > 0) <span class="text-muted">(+{{ $f['poin'] }})</span>@endif</li>
              @endforeach
            </ul>
          @endif
          @if($penilaian->tindak_lanjut_pembinaan)
            <p class="small mb-0"><strong>Tindak lanjut pembinaan:</strong> {{ $penilaian->tindak_lanjut_pembinaan }}</p>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Opsi yang ditawarkan</h2>
            <span class="small text-muted">
              {{ $penilaian->respon_pendampingan_pada ? 'Dijawab UMKM ' . $penilaian->respon_pendampingan_pada->format('d/m/Y H:i') : 'UMKM belum menjawab' }}
            </span>
          </div>
          <div class="table-responsive">
            <table class="table align-middle mb-0" id="opsi-pendampingan">
              <thead class="table-light">
                <tr><th>Pendampingan</th><th>Status</th><th>Tanggal</th><th class="text-end">Aksi</th></tr>
              </thead>
              <tbody>
                @foreach($penilaian->pendampingan as $t)
                  <tr>
                    <td>
                      {{ $t->opsi?->nama }}
                      @if($t->opsi?->kelompok === 'opsional')<span class="badge bg-light text-muted border ms-1">opsional</span>@endif
                    </td>
                    <td><span class="badge bg-{{ $warnaStatus[$t->status] ?? 'secondary' }}">{{ \App\Models\PenilaianPendampingan::STATUS[$t->status] ?? $t->status }}</span></td>
                    <td class="small text-muted text-nowrap">
                      {{ ($t->selesai_pada ?? $t->dipilih_pada)?->format('d/m/Y') ?? '-' }}
                    </td>
                    <td class="text-end text-nowrap">
                      @if($t->status === 'dipilih')
                        <form method="POST" action="{{ route('admin.pendampingan.selesai', $t->id) }}" class="d-inline">
                          @csrf @method('PATCH')
                          <button type="submit" class="btn btn-sm btn-success">Tandai selesai</button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>
@endsection
