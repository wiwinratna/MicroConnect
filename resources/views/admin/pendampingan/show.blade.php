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
      <h1 class="h3 mb-0">Pendampingan <strong>{{ $umkm?->nama_usaha }}</strong></h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('admin.penilaian-ulang.show', $penilaian->id) }}" class="btn btn-outline-secondary">Lihat Penilaian</a>
      <a href="{{ route('admin.pendampingan.index') }}" class="btn btn-outline-secondary">Kembali ke Daftar</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <h2 class="h5 mb-3">Hasil Penilaian Ulang</h2>
          <dl class="pn-tumpuk mb-0">
            <dt>Periode</dt>
            <dd>{{ ucfirst($penilaian->periode?->nama ?? 'Tanpa Periode') }}</dd>
            @if($penilaian->periode)
              <dt>Tanggal</dt>
              <dd>{{ $penilaian->periode->tanggal_mulai->translatedFormat('j M Y') }} sampai {{ $penilaian->periode->tanggal_selesai->translatedFormat('j M Y') }}</dd>
            @endif
            <dt>Level Akhir</dt>
            <dd>{{ $penilaian->levelAkhir?->nama_level ?? '-' }}</dd>
            <dt>Tingkat Kebutuhan Pendampingan</dt>
            <dd>{{ \App\Models\PenilaianLevel::TINGKAT_PENDAMPINGAN[$rek['tingkat']] ?? '-' }}</dd>
            @if(count($rek['faktor']))
              <dt>Alasan</dt>
              @foreach($rek['faktor'] as $f)<dd>{{ $f['label'] }}@if($f['poin'] > 0) (+{{ $f['poin'] }})@endif</dd>@endforeach
            @endif
            @if($penilaian->tindak_lanjut_pembinaan)
              <dt>Pesan Pembinaan</dt>
              <dd>{{ $penilaian->tindak_lanjut_pembinaan }}</dd>
            @endif
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Pendampingan yang Ditawarkan</h2>
            <span class="small text-muted">
              {{ $penilaian->respon_pendampingan_pada ? 'Dijawab UMKM ' . $penilaian->respon_pendampingan_pada->translatedFormat('j M Y, H.i') : 'UMKM belum menjawab' }}
            </span>
          </div>
          <div class="table-responsive">
            <table class="table align-middle mb-0" id="opsi-pendampingan">
              <thead class="table-light">
                <tr><th class="kol-no">No.</th><th>Pendampingan</th><th>Status</th><th>Tanggal</th><th class="text-end">Aksi</th></tr>
              </thead>
              <tbody>
                @foreach($penilaian->pendampingan as $t)
                  <tr>
                    <td class="kol-no">{{ $loop->iteration }}</td>
                    <td>
                      {{ $t->opsi?->nama }}
                      @if($t->opsi?->kelompok === 'opsional')<span class="text-muted">(opsional)</span>@endif
                    </td>
                    <td><span class="badge bg-{{ $warnaStatus[$t->status] ?? 'secondary' }}">{{ \App\Models\PenilaianPendampingan::STATUS[$t->status] ?? $t->status }}</span></td>
                    <td class="small text-muted text-nowrap">
                      {{ ($t->selesai_pada ?? $t->dipilih_pada)?->translatedFormat('j M Y') ?? '-' }}
                    </td>
                    <td class="text-end text-nowrap">
                      @if($t->status === 'dipilih')
                        <form method="POST" action="{{ route('admin.pendampingan.selesai', $t->id) }}" class="d-inline">
                          @csrf @method('PATCH')
                          <button type="submit" class="btn btn-sm btn-success">Tandai Selesai</button>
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
