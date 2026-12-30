@extends('layouts.umkm')
@section('title','Edit COA')

@section('content')
<div class="halaman-form">
<h1 class="h3 mb-3">Edit akun COA</h1>

@if($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
  </div>
@endif

<div class="card">
  <div class="card-body">
    <form method="POST" action="{{ route('umkm.coa.update', $coa->id) }}">
      @csrf
      @method('PUT')

      <div class="isian">
        <div>
          <label class="form-label" for="header_akun">Header akun</label>
          <select name="header_akun" id="header_akun" class="form-select" required>
            @foreach([1=>'Aset', 2=>'Kewajiban', 3=>'Modal', 4=>'Pendapatan', 5=>'Beban'] as $v => $l)
              <option value="{{ $v }}" @selected((string) old('header_akun', $coa->header_akun) === (string) $v)>{{ $l }}</option>
            @endforeach
          </select>
          <div class="form-text">Posisi normal mengikuti header akun.</div>
        </div>

        <div>
          <label class="form-label" for="kode_akun">Kode akun</label>
          <input id="kode_akun" class="form-control" value="{{ $coa->kode_akun }}" readonly>
          <div class="form-text">Kode akun tidak dapat diubah.</div>
        </div>

        <div>
          <label class="form-label" for="nama_akun">Nama akun</label>
          <input name="nama_akun" id="nama_akun" class="form-control" maxlength="100" required
                 value="{{ old('nama_akun', $coa->nama_akun) }}">
        </div>

        <div>
          <label class="form-label" for="posisi">Posisi (auto)</label>
          <input id="posisi" class="form-control" value="{{ $coa->posisi_dr_cr }}" readonly>
        </div>
      </div>

      <div class="isian-aksi">
        <a href="{{ route('umkm.coa.index') }}" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-primary">Simpan perubahan</button>
      </div>
    </form>
  </div>
</div>
</div>
@endsection

@push('scripts')
<script>
// Sama dengan aturan di server: Aset dan Beban bersaldo normal Debit.
document.getElementById('header_akun').addEventListener('change', function () {
  document.getElementById('posisi').value = ['1', '5'].includes(this.value) ? 'Debit' : 'Kredit';
});
</script>
@endpush
