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
      Pilih cara tiap laporan muncul untuk tiap level. Berlaku langsung.
      @include('partials.info', ['teks' => 'Tampil = muncul di daftar laporan. Di Laporan lainnya = tetap bisa dibuka, tapi disimpan di bagian Laporan lainnya. Tidak tersedia = tidak bisa dibuka.'])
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
        <table class="table align-middle mb-0 tabel-laporan-level">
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
                <td class="fw-semibold">{{ $nama }}</td>
                @foreach($levels as $level)
                  @php $fiturLevel = (array) ($level->fitur ?? []); @endphp
                  @php
                    $nilai = !KatalogLaporan::aktifDi($kode, $fiturLevel) ? 'tidak'
                        : (KatalogLaporan::diLainnya($kode, $fiturLevel) ? 'lainnya' : 'tampil');
                  @endphp
                  <td class="text-center">
                    <select name="status[{{ $level->id }}][{{ $kode }}]" class="form-select form-select-sm pilihan-laporan"
                            aria-label="{{ $nama }} untuk {{ $level->nama_level }}">
                      <option value="tampil" @selected($nilai === 'tampil')>Tampil</option>
                      <option value="lainnya" @selected($nilai === 'lainnya')>Di Laporan lainnya</option>
                      <option value="tidak" @selected($nilai === 'tidak')>Tidak tersedia</option>
                    </select>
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
