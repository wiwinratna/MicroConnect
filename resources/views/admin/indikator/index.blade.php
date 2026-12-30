@extends('layouts.admin')
@section('title', 'Indikator Penilaian')

@section('content')
<div class="container-fluid p-0">

  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
    <div>
      <h1 class="h3 mb-0">Indikator Penilaian</h1>
    </div>
    <a href="{{ route('admin.indikator.create') }}" class="btn btn-primary">Tambah pertanyaan</a>
  </div>

  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  {{-- BATAS SKOR LEVEL --}}
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
      <h2 class="h5 mb-3">Batas skor level</h2>
      <p class="text-muted mb-3">Isi berurutan dari {{ $rentang[0] }} sampai {{ $rentang[1] }}.</p>
      <form method="POST" action="{{ route('admin.indikator.batas') }}">
        @csrf @method('PUT')
        <div class="row g-3">
          @foreach($levels as $l)
            <fieldset class="col-md-4">
              <legend class="form-label">{{ $l->nama_level }}</legend>
              <div class="d-flex align-items-center gap-2">
                <input type="number" name="batas[{{ $l->id }}][min]" class="form-control" min="0" max="255" required
                       value="{{ old("batas.{$l->id}.min", $l->skor_min) }}" aria-label="Skor terendah {{ $l->nama_level }}">
                <span class="text-muted small">Sampai</span>
                <input type="number" name="batas[{{ $l->id }}][max]" class="form-control" min="0" max="255" required
                       value="{{ old("batas.{$l->id}.max", $l->skor_max) }}" aria-label="Skor tertinggi {{ $l->nama_level }}">
              </div>
            </fieldset>
          @endforeach
        </div>
        <div class="mt-3 text-end">
          <button type="submit" class="btn btn-primary">Simpan batas skor</button>
        </div>
      </form>
    </div>
  </div>

  {{-- DAFTAR PERTANYAAN beserta pilihan jawabannya --}}
  @forelse($indikator as $ind)
    <div class="card">
      <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
          <div style="flex: 1 1 300px;">
            <div class="fw-bold">
              {{ $ind->urutan }}. {{ $ind->pertanyaan }}
              @unless($ind->aktif)<span class="badge bg-secondary-subtle ms-1">Nonaktif</span>@endunless
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.indikator.edit', $ind->id) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
            <form method="POST" action="{{ route('admin.indikator.status', $ind->id) }}">
              @csrf @method('PATCH')
              <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $ind->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
            @if(!$dijawab->has($ind->id) && !\App\Services\IndikatorService::namaSistem($ind->nama))
              <form method="POST" action="{{ route('admin.indikator.destroy', $ind->id) }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger btn-delete">Hapus</button>
              </form>
            @endif
          </div>
        </div>

        <div class="table-responsive mt-3">
          <table class="tabel-aksi table table-sm mb-0">
            <thead><tr><th class="kol-no">No.</th><th>Pilihan jawaban</th><th>Skor</th></tr></thead>
            <tbody>
              @foreach($ind->pilihan as $p)
                <tr>
                  <td class="kol-no">{{ $loop->iteration }}</td>
                  <td>
                    {{ $p->teks }}
                    @if($p->di_luar_batas_mikro)<div class="text-danger small">Di luar batas usaha mikro</div>@endif
                    @if($p->contoh)<div class="text-muted small">{{ $p->contoh }}</div>@endif
                  </td>
                  <td class="fw-bold">{{ $p->skor }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @empty
    <div class="card"><div class="card-body text-center text-muted">Belum ada pertanyaan.</div></div>
  @endforelse

</div>
@endsection
