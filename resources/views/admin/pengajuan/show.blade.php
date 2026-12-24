@extends('layouts.admin')
@section('title', 'Tinjau Pengajuan')

@php
  $penilaian  = $pengajuan->penilaian;
  $rekomendasi = $penilaian?->levelRekomendasi;
  $menunggu   = $pengajuan->status === 'menunggu';
  $ya = fn ($v) => $v ? 'Ya' : 'Tidak';
@endphp

@section('content')
<div class="container-fluid p-0">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="h3 mb-1">Tinjau <strong>Pengajuan</strong></h1>
      <p class="text-muted small mb-0">
        Status:
        <span class="badge bg-{{ $menunggu ? 'secondary' : ($pengajuan->status === 'disetujui' ? 'success' : 'danger') }}">
          {{ ucfirst($pengajuan->status) }}
        </span>
      </p>
    </div>
    <a href="{{ route($menunggu ? 'admin.pengajuan.index' : 'admin.pengajuan.riwayat') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
  </div>

  @include('admin.pengajuan._kirim-whatsapp')
  @include('admin.pengajuan._riwayat-data-sama')

  @if($pengajuan->perlu_keputusan_admin)
    <div class="alert alert-warning">
      Ada jawaban di luar batas usaha mikro. Periksa dulu sebelum memutuskan.
    </div>
  @endif

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-3">Data pemilik dan usaha</h2>
          <dl class="mb-0">
            <div class="pn-baris"><dt>Nama pemilik</dt><dd>: {{ $pengajuan->nama_pemilik }}</dd></div>
            <div class="pn-baris"><dt>Email</dt><dd>: {{ $pengajuan->email }}</dd></div>
            <div class="pn-baris"><dt>WhatsApp</dt><dd>: {{ $pengajuan->no_wa }}</dd></div>
            <div class="pn-baris"><dt>Nama usaha</dt><dd>: {{ $pengajuan->nama_usaha }}</dd></div>
            <div class="pn-baris"><dt>NIB</dt><dd>: {{ $pengajuan->nib ?: '-' }}</dd></div>
            <div class="pn-baris"><dt>Alamat</dt><dd>: {{ $pengajuan->alamat }}</dd></div>
            <div class="pn-baris"><dt>Kategori usaha</dt><dd>: {{ $pengajuan->jenisUsaha?->nama }}</dd></div>
            <div class="pn-baris"><dt>Jenis usaha</dt><dd>: {{ \App\Models\RumpunUsaha::namaDari($pengajuan->rumpun) }}</dd></div>
            <div class="pn-baris"><dt>Memiliki persediaan</dt><dd>: {{ $ya($pengajuan->memiliki_persediaan) }}</dd></div>
            <div class="pn-baris"><dt>Melakukan produksi</dt><dd>: {{ $ya($pengajuan->melakukan_produksi) }}</dd></div>
            <div class="pn-baris"><dt>Setuju data pribadi</dt><dd>: {{ $ya($pengajuan->persetujuan_data_pribadi) }}</dd></div>
            <div class="pn-baris"><dt>Tanggal pengajuan</dt><dd>: {{ $pengajuan->tanggal_pengajuan?->translatedFormat('j M Y, H.i') }}</dd></div>
          </dl>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-3">Jawaban kuesioner</h2>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead class="table-light">
                <tr><th>Pertanyaan</th><th>Jawaban</th><th class="text-end">Skor</th></tr>
              </thead>
              <tbody>
                @foreach($penilaian?->detail ?? [] as $d)
                  <tr>
                    <td>{{ $d->indikator?->nama }}</td>
                    <td>{{ $d->teks_pilihan }}</td>
                    <td class="text-end">{{ $d->skor }}</td>
                  </tr>
                @endforeach
              </tbody>
              <tfoot>
                <tr class="fw-bold">
                  <td colspan="2">Total skor</td>
                  <td class="text-end">{{ $penilaian?->total_skor }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <p class="pn-sub">Rekomendasi sistem</p>
          <p class="pn-level{{ $menunggu ? ' mb-3' : '' }}">{{ $rekomendasi?->nama_level }}</p>

          @if($menunggu)
            <form method="POST" action="{{ route('admin.pengajuan.setujui', $pengajuan->id) }}" class="form-keputusan">
              @csrf
              <div class="mb-3">
                <label class="form-label" for="level_akhir_id">Level akhir</label>
                <select name="level_akhir_id" id="level_akhir_id" class="form-select" required>
                  @foreach($levels as $l)
                    <option value="{{ $l->id }}" @selected((int) old('level_akhir_id', $rekomendasi?->id) === $l->id)>
                      {{ $l->nama_level }}{{ $l->id === $rekomendasi?->id ? ' (rekomendasi)' : '' }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label" for="alasan">Alasan <span class="text-muted small">(wajib jika berbeda dari rekomendasi)</span></label>
                <textarea name="alasan" id="alasan" rows="3" class="form-control" maxlength="1000">{{ old('alasan') }}</textarea>
                @error('alasan')<div class="text-danger small">{{ $message }}</div>@enderror
              </div>
              <button type="submit" class="btn btn-success">Setujui dan buat akun</button>
            </form>

            {{-- Rejecting is the less common choice, so its form stays closed until needed. --}}
            <details class="pn-rinci" @error('alasan_penolakan') open @enderror>
              <summary>Tolak pengajuan</summary>
              <form method="POST" action="{{ route('admin.pengajuan.tolak', $pengajuan->id) }}" class="form-keputusan"
                    onsubmit="return confirm('Tolak pengajuan ini?');">
                @csrf
                <div class="mb-3">
                  <label class="form-label" for="alasan_penolakan">Alasan penolakan <span class="text-muted small">(wajib)</span></label>
                  <textarea name="alasan_penolakan" id="alasan_penolakan" rows="3" class="form-control" maxlength="1000" required>{{ old('alasan_penolakan') }}</textarea>
                  @error('alasan_penolakan')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-outline-danger">Tolak pengajuan</button>
              </form>
            </details>
          @endif
        </div>
      </div>

      @unless($menunggu)
        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <h2 class="h5 mb-2">Keputusan</h2>
            <p class="mb-1">
              Diputuskan pada {{ $pengajuan->tanggal_verifikasi?->translatedFormat('j M Y, H.i') }}
              oleh {{ $pengajuan->verifikator?->name ?? 'admin yang sudah tidak terdaftar' }}.
            </p>
            @if($pengajuan->status === 'disetujui')
              <p class="mb-0">Level akhir: {{ $penilaian?->levelAkhir?->nama_level ?? '-' }}</p>
            @endif
            @if($pengajuan->status === 'ditolak')
              <p class="mb-0">Alasan penolakan: {{ $pengajuan->alasan_penolakan }}</p>
            @endif
          </div>
        </div>
      @endunless
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
  // Cegah klik ganda pada tombol keputusan.
  document.querySelectorAll('.form-keputusan').forEach(function (f) {
    f.addEventListener('submit', function () {
      f.querySelectorAll('button[type="submit"]').forEach(function (b) { b.disabled = true; });
    });
  });
</script>
@endpush
