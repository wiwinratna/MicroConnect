@extends('layouts.admin')
@section('title', 'Tinjau Penilaian Ulang')

@php
  $menunggu = $penilaian->status_peninjauan === 'menunggu';
  $levelSaatIni = $penilaian->umkm?->level;
  $sebelumnyaPerIndikator = $sebelumnya ? $sebelumnya->detail->keyBy('indikator_id') : collect();
  $pembukuan = collect($perbandingan)->keyBy('indikator_id');
@endphp

@section('content')
<div class="container-fluid p-0">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="h3 mb-1">Tinjau <strong>Penilaian Ulang</strong></h1>
      <p class="text-muted small mb-0">
        {{ $penilaian->umkm?->nama_usaha }} &middot; {{ $penilaian->periode?->nama }} &middot; {{ $penilaian->tanggal_penilaian?->translatedFormat('j M Y') }}
        <span class="badge bg-{{ $menunggu ? 'secondary' : 'success' }} ms-1">{{ $menunggu ? 'Menunggu' : 'Selesai' }}</span>
      </p>
    </div>
    <a href="{{ route('admin.penilaian-ulang.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
  </div>

  @include('admin.penilaian-ulang.partials.ringkasan')

  @if($menunggu)
    <div class="card border-0 shadow-sm mt-3">
      <div class="card-body">
        <h2 class="h5 mb-3">Tetapkan level</h2>

        @if($errors->any())
          <div class="alert alert-danger small">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <form method="POST" action="{{ route('admin.penilaian-ulang.tetapkan', $penilaian->id) }}" id="formTetapkan">
          @csrf
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label" for="level_akhir_id">Level akhir</label>
              <select name="level_akhir_id" id="level_akhir_id" class="form-select" required>
                @foreach($levels as $l)
                  <option value="{{ $l->id }}" @selected((int) old('level_akhir_id', $penilaian->level_rekomendasi_id) === $l->id)>
                    {{ $l->nama_level }}{{ $l->id === $penilaian->level_rekomendasi_id ? ' (rekomendasi)' : '' }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-8">
              <label class="form-label" for="alasan">Alasan <span class="text-muted small">(wajib jika berbeda dari rekomendasi; dilihat UMKM)</span></label>
              <textarea name="alasan" id="alasan" rows="2" class="form-control" maxlength="1000">{{ old('alasan') }}</textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="catatan_peninjauan">Catatan peninjauan <span class="text-muted small">(hanya untuk Admin)</span></label>
              <textarea name="catatan_peninjauan" id="catatan_peninjauan" rows="2" class="form-control" maxlength="1000">{{ old('catatan_peninjauan') }}</textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="tindak_lanjut_pembinaan">Pesan pembinaan <span class="text-muted small">(dilihat UMKM)</span></label>
              <textarea name="tindak_lanjut_pembinaan" id="tindak_lanjut_pembinaan" rows="2" class="form-control" maxlength="1000">{{ old('tindak_lanjut_pembinaan') }}</textarea>
            </div>
          </div>
          @include('admin.penilaian-ulang.partials.dampak-level')
          @include('admin.penilaian-ulang.partials.pendampingan-form')
          <div class="mt-3">
            <button type="submit" class="btn btn-success">Simpan dan tetapkan level</button>
          </div>
        </form>
      </div>
    </div>
  @else
    <div class="card border-0 shadow-sm mt-3">
      <div class="card-body">
        <h2 class="h5 mb-2">Keputusan</h2>
        <div class="pn-baris"><span>Level akhir</span><b>: {{ $penilaian->levelAkhir?->nama_level }}</b></div>
        @if($penilaian->levelAkhir && $penilaian->umkm)
          @php
            $asal = \App\Helpers\PenjelasanLevel::asal($penilaian);
          @endphp
          @if($arah = \App\Helpers\PenjelasanLevel::arah($penilaian->levelAkhir, $asal))
            <div class="pn-baris"><span>Perubahan level</span><b>: {{ $arah }}</b></div>
          @endif
          <div class="pn-baris"><span>Gunanya</span><b>: {{ \App\Helpers\PenjelasanLevel::gunanya($penilaian->levelAkhir, $penilaian->umkm) }}</b></div>
          @foreach(\App\Helpers\PenjelasanLevel::perubahan($penilaian->levelAkhir, $asal, $penilaian->umkm) as $label => $isi)
            <div class="pn-baris"><span>{{ $label }}</span><b>: {{ $isi }}</b></div>
          @endforeach
          <div class="pn-baris"><span>Langkah UMKM</span><b>: {{ \App\Helpers\PenjelasanLevel::langkah($penilaian, $penilaian->levelAkhir)[0] }}</b></div>
        @endif
        @if($penilaian->alasan_penetapan)<div class="pn-baris"><span>Alasan</span><b>: {{ $penilaian->alasan_penetapan }}</b></div>@endif
        @if($penilaian->catatan_peninjauan)<div class="pn-baris"><span>Catatan</span><b>: {{ $penilaian->catatan_peninjauan }}</b></div>@endif
        @if($penilaian->tindak_lanjut_pembinaan)<div class="pn-baris"><span>Pesan pembinaan</span><b>: {{ $penilaian->tindak_lanjut_pembinaan }}</b></div>@endif
        @include('admin.penilaian-ulang.partials.pendampingan-hasil')
        <p class="text-muted small mb-0">Ditinjau {{ $penilaian->tanggal_peninjauan?->translatedFormat('j M Y, H.i') }}</p>
      </div>
    </div>
  @endif

  @unless($menunggu)
    @include('admin.penilaian-ulang.partials.kirim-whatsapp')
  @endunless

</div>
@endsection

@push('scripts')
<script>
  // Cegah klik ganda pada tombol simpan.
  var form = document.getElementById('formTetapkan');
  if (form) {
    form.addEventListener('submit', function () {
      form.querySelector('button[type="submit"]').disabled = true;
    });
    // Show what the UMKM will read for the level now chosen.
    document.getElementById('level_akhir_id').addEventListener('change', function () {
      var pilih = this.value;
      form.querySelectorAll('[data-dampak]').forEach(function (b) { b.hidden = b.dataset.dampak !== pilih; });
    });
  }
</script>
@endpush
