@extends('layouts.admin')
@section('title', 'Jenis Produk')

@section('content')
<div class="container-fluid p-0">

  @include('admin.manajemen-modul._tab', ['aktif' => 'jenis'])

  <div class="mb-4">
    <h1 class="h3 mb-1">Jenis <strong>Usaha</strong></h1>
    <p class="text-muted small mb-0">
      Jenis produk menentukan pertanyaan lanjutan di formulir pendaftaran dan modul yang tampil untuk UMKM.
      Jenis baru menyalin aturan modul dari jenis yang dipilih, lalu bisa diatur di tab <b>Aturan Modul</b>.
      Jenis produk tidak bisa dihapus, hanya dinonaktifkan.
    </p>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card border-0 shadow-sm mb-3">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="min-width:240px">Jenis produk</th>
            <th style="min-width:170px">Data persediaan</th>
            <th style="min-width:170px">Data produksi</th>
            <th class="text-center">UMKM</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach($rumpun as $r)
            <tr>
              <td>
                <form method="POST" action="{{ route('admin.jenis-usaha.update', $r->id) }}" id="ubahJenis{{ $r->id }}">
                  @csrf @method('PUT')
                </form>
                <input type="text" name="nama" form="ubahJenis{{ $r->id }}" class="form-control form-control-sm fw-semibold mb-1"
                       value="{{ $r->nama }}" maxlength="100" required aria-label="Nama jenis produk">
                <input type="text" name="deskripsi" form="ubahJenis{{ $r->id }}" class="form-control form-control-sm"
                       value="{{ $r->deskripsi }}" maxlength="255" placeholder="Keterangan singkat" aria-label="Keterangan">
              </td>
              @foreach(['persediaan', 'produksi'] as $kolom)
                <td>
                  <select name="{{ $kolom }}" form="ubahJenis{{ $r->id }}" class="form-select form-select-sm" aria-label="Data {{ $kolom }}">
                    @foreach($caraIsi as $nilai => $label)
                      <option value="{{ $nilai }}" @selected($r->$kolom === $nilai)>{{ $label }}</option>
                    @endforeach
                  </select>
                </td>
              @endforeach
              <td class="text-center">{{ $jumlah[$r->kode] ?? 0 }}</td>
              <td>
                <span class="badge {{ $r->aktif ? 'bg-success' : 'bg-secondary' }}">{{ $r->aktif ? 'Aktif' : 'Nonaktif' }}</span>
              </td>
              <td class="text-end text-nowrap">
                <button type="submit" form="ubahJenis{{ $r->id }}" class="btn btn-sm btn-primary">Simpan</button>
                <form method="POST" action="{{ route('admin.jenis-usaha.status', $r->id) }}" class="d-inline">
                  @csrf @method('PATCH')
                  <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $r->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="alert alert-light border small mb-3">
    <b>Cara membaca pengaturan:</b>
    <i>Selalu ya</i> = otomatis dianggap punya (mis. usaha barang pasti punya persediaan);
    <i>Ditanyakan ke UMKM</i> = muncul pertanyaan Ya/Tidak di formulir pendaftaran;
    <i>Selalu tidak</i> = otomatis dianggap tidak punya.
    Mengubah pengaturan ini hanya berlaku untuk pendaftaran baru; data UMKM lama diubah lewat halaman Detail UMKM.
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h5 class="card-title mb-3">Tambah jenis produk</h5>
      <form method="POST" action="{{ route('admin.jenis-usaha.store') }}" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-4">
          <label class="form-label" for="nama">Nama jenis produk <span class="text-danger">*</span></label>
          <input type="text" name="nama" id="nama" class="form-control" maxlength="100" value="{{ old('nama') }}"
                 placeholder="Contoh: Manufaktur" required>
        </div>
        <div class="col-md-8">
          <label class="form-label" for="deskripsi">Keterangan</label>
          <input type="text" name="deskripsi" id="deskripsi" class="form-control" maxlength="255" value="{{ old('deskripsi') }}"
                 placeholder="Contoh: Mengolah bahan menjadi barang jadi dalam jumlah banyak">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="persediaan">Data persediaan <span class="text-danger">*</span></label>
          <select name="persediaan" id="persediaan" class="form-select" required>
            @foreach($caraIsi as $nilai => $label)
              <option value="{{ $nilai }}" @selected(old('persediaan', 'tanya') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="produksi">Data produksi <span class="text-danger">*</span></label>
          <select name="produksi" id="produksi" class="form-select" required>
            @foreach($caraIsi as $nilai => $label)
              <option value="{{ $nilai }}" @selected(old('produksi', 'tanya') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="salin_dari">Salin aturan modul dari <span class="text-danger">*</span></label>
          <select name="salin_dari" id="salin_dari" class="form-select" required>
            @foreach($rumpun as $r)
              <option value="{{ $r->kode }}" @selected(old('salin_dari') === $r->kode)>{{ $r->nama }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-primary">Tambah jenis produk</button>
        </div>
      </form>
    </div>
  </div>

</div>
@endsection
