@extends('layouts.admin')
@section('title', 'Opsi Pendampingan')

@section('content')
<div class="container-fluid p-0">

  <div class="mb-4">
    <h1 class="h3 mb-1"><strong>Pendampingan</strong> UMKM</h1>
    <p class="text-muted small mb-0">
      Daftar pendampingan yang bisa ditawarkan setelah penilaian ulang.
      @include('partials.info', ['teks' => 'Opsi utama disarankan sistem mulai dari tingkat minimalnya (Ringan, Sedang, Berat). Opsi tambahan selalu ditawarkan tanpa dihitung poin. Opsi nonaktif tidak ditawarkan lagi; riwayat tetap utuh.'])
    </p>
  </div>

  @include('admin.pendampingan._tab', ['aktif' => 'opsi'])

  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
      <h5 class="card-title mb-3">Tambah opsi</h5>
      <form method="POST" action="{{ route('admin.pendampingan.opsi.store') }}" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-3">
          <label class="form-label" for="nama">Nama</label>
          <input type="text" name="nama" id="nama" class="form-control" maxlength="100"
                 placeholder="Contoh: Foto produk" value="{{ old('nama') }}" required>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="deskripsi">Keterangan</label>
          <input type="text" name="deskripsi" id="deskripsi" class="form-control" maxlength="255" value="{{ old('deskripsi') }}">
        </div>
        <div class="col-md-2">
          <label class="form-label" for="kelompok">Kelompok</label>
          <select name="kelompok" id="kelompok" class="form-select" required>
            <option value="inti" @selected(old('kelompok', 'inti') === 'inti')>Utama</option>
            <option value="opsional" @selected(old('kelompok') === 'opsional')>Tambahan (opsional)</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="tingkat_minimal">Tingkat minimal</label>
          <select name="tingkat_minimal" id="tingkat_minimal" class="form-select">
            <option value="">-</option>
            @foreach(\App\Models\OpsiPendampingan::TINGKAT as $nilai => $label)
              <option value="{{ $nilai }}" @selected(old('tingkat_minimal') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-auto">
          <button type="submit" class="btn btn-primary">Tambah</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="tabel-aksi table align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="min-width:180px">Nama</th>
            <th style="min-width:220px">Keterangan</th>
            <th style="width:15%">Kelompok</th>
            <th style="width:13%">Tingkat minimal</th>
            <th style="width:8%">Status</th>
            <th class="text-end" style="width:18%">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach($opsi as $o)
            <tr>
              <td><input type="text" name="nama" form="ubah{{ $o->id }}" class="form-control form-control-sm" maxlength="100" value="{{ $o->nama }}" required aria-label="Nama opsi"></td>
              <td><input type="text" name="deskripsi" form="ubah{{ $o->id }}" class="form-control form-control-sm" maxlength="255" value="{{ $o->deskripsi }}" aria-label="Keterangan"></td>
              <td>
                <select name="kelompok" form="ubah{{ $o->id }}" class="form-select form-select-sm" aria-label="Kelompok">
                  <option value="inti" @selected($o->kelompok === 'inti')>Utama</option>
                  <option value="opsional" @selected($o->kelompok === 'opsional')>Tambahan</option>
                </select>
              </td>
              <td>
                <select name="tingkat_minimal" form="ubah{{ $o->id }}" class="form-select form-select-sm" aria-label="Tingkat minimal">
                  <option value="">-</option>
                  @foreach(\App\Models\OpsiPendampingan::TINGKAT as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($o->tingkat_minimal === $nilai)>{{ $label }}</option>
                  @endforeach
                </select>
              </td>
              <td><span class="badge {{ $o->aktif ? 'bg-success' : 'bg-secondary' }}">{{ $o->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
              <td class="text-end text-nowrap">
                <form method="POST" action="{{ route('admin.pendampingan.opsi.update', $o->id) }}" id="ubah{{ $o->id }}" class="d-inline">
                  @csrf @method('PUT')
                  <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                </form>
                <form method="POST" action="{{ route('admin.pendampingan.opsi.status', $o->id) }}" class="d-inline">
                  @csrf @method('PATCH')
                  <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $o->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

</div>
@endsection
