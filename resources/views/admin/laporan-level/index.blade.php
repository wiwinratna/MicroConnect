@extends('layouts.admin')
@section('title', 'Laporan per Level')

@php
  use App\Helpers\KatalogLaporan;
@endphp

@section('content')
<div class="container-fluid p-0">

  @include('admin.manajemen-modul._tab', ['aktif' => 'laporan'])

  <div class="mb-4">
    <h1 class="h3 mb-1">Laporan per <strong>Level</strong></h1>
    <p class="text-muted small mb-0">
      Centang <b>Tersedia</b> untuk laporan yang boleh dibuka tiap level. Centang juga <b>Simpan di "Laporan lainnya"</b>
      bila laporan itu tidak perlu langsung ditampilkan: UMKM baru melihatnya setelah membuka bagian Laporan lainnya.
      Perubahan langsung memengaruhi halaman laporan dan ekspor UMKM.
    </p>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="POST" action="{{ route('admin.laporan-level.update') }}">
    @csrf
    @method('PUT')

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Laporan</th>
              @foreach($levels as $level)
                <th class="text-center">{{ $level->nama_level }}</th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach($laporan as $kode => [$nama, $kunci])
              <tr>
                <td>{{ $nama }}</td>
                @foreach($levels as $level)
                  @php $fiturLevel = (array) ($level->fitur ?? []); @endphp
                  <td class="text-center">
                    <div class="form-check d-inline-block text-start mb-0">
                      <input type="checkbox" class="form-check-input" id="m{{ $level->id }}{{ $kode }}"
                             name="matriks[{{ $level->id }}][]" value="{{ $kode }}"
                             @checked(KatalogLaporan::aktifDi($kode, $fiturLevel))>
                      <label class="form-check-label small" for="m{{ $level->id }}{{ $kode }}">Tersedia</label>
                    </div>
                    <div class="form-check d-inline-block text-start mb-0 ms-2">
                      <input type="checkbox" class="form-check-input" id="l{{ $level->id }}{{ $kode }}"
                             name="lainnya[{{ $level->id }}][]" value="{{ $kode }}"
                             @checked(KatalogLaporan::diLainnya($kode, $fiturLevel))>
                      <label class="form-check-label small text-muted" for="l{{ $level->id }}{{ $kode }}">Simpan di "Laporan lainnya"</label>
                    </div>
                  </td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-3">
      <button type="submit" class="btn btn-primary">Simpan pengaturan</button>
    </div>
  </form>

</div>
@endsection
